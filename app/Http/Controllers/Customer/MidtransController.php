<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Notification;

class MidtransController extends Controller
{
    public function __construct()
    {
        MidtransConfig::$serverKey    = env('MIDTRANS_SERVER_KEY');
        MidtransConfig::$clientKey    = env('MIDTRANS_CLIENT_KEY');
        MidtransConfig::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);
        MidtransConfig::$isSanitized  = true;
        MidtransConfig::$is3ds        = true;
    }

    /**
     * Halaman pembayaran — langsung buka Snap popup setelah booking cashless.
     */
    public function showPay(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);
        // Hanya booking cashless yang bisa akses
        abort_unless($booking->status === 'confirmed', 403);

        $payment = $booking->payments()->where('payment_status', 'pending')->first();
        // Kalau sudah lunas, redirect ke history
        if (! $payment) {
            return redirect()->route('customer.history')->with('info', 'Booking ini sudah selesai dibayar.');
        }

        return view('customer.pay', compact('booking', 'payment'));
    }

    /**
     * Generate Snap token — dipanggil via AJAX dari halaman pay atau history.
     */
    public function getSnapToken(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);
        abort_unless(in_array($booking->status, ['confirmed']), 422, 'Booking belum dikonfirmasi.');

        // Reuse snap_token yang sudah ada jika masih valid
        $payment = Payment::where('booking_id', $booking->id)
            ->where('payment_status', 'pending')
            ->whereNotNull('snap_token')
            ->first();

        if ($payment) {
            return response()->json([
                'snap_token' => $payment->snap_token,
                'client_key' => env('MIDTRANS_CLIENT_KEY'),
            ]);
        }

        $orderId = 'WB-' . $booking->id . '-' . time();
        $amount  = (int) $booking->total;

        $params = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $booking->user->name,
                'email'      => $booking->user->email,
                'phone'      => $booking->user->phone ?? '',
            ],
            'item_details' => $booking->details->map(fn($d) => [
                'id'       => (string) $d->service_id,
                'price'    => (int) $d->price,
                'quantity' => $d->quantity,
                'name'     => substr($d->service->name ?? 'Service', 0, 50),
            ])->toArray(),
            'callbacks' => [
                'finish' => route('customer.history'),
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Exception $e) {
            Log::error('Midtrans Snap token error: ' . $e->getMessage());
            return response()->json(['error' => 'Gagal menghubungi payment gateway. Coba lagi.'], 500);
        }

        // Update payment record yang sudah ada
        Payment::updateOrCreate(
            ['booking_id' => $booking->id, 'payment_status' => 'pending'],
            [
                'amount'            => $amount,
                'payment_method'    => 'midtrans',
                'payment_status'    => 'pending',
                'midtrans_order_id' => $orderId,
                'snap_token'        => $snapToken,
            ]
        );

        return response()->json([
            'snap_token' => $snapToken,
            'client_key' => env('MIDTRANS_CLIENT_KEY'),
        ]);
    }

    /**
     * Callback dari Snap onSuccess/onPending di browser.
     * Karena localhost tidak bisa menerima webhook, kita proses status di sini
     * berdasarkan data yang dikirim Snap JS setelah pembayaran.
     */
    public function handleClientCallback(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);

        $orderId           = $request->input('order_id');
        $transactionStatus = $request->input('transaction_status');
        $paymentType       = $request->input('payment_type');
        $fraudStatus       = $request->input('fraud_status', 'accept');

        $payment = Payment::where('booking_id', $booking->id)
            ->where('midtrans_order_id', $orderId)
            ->first();

        if (! $payment) {
            // Fallback: cari payment pending manapun untuk booking ini
            $payment = Payment::where('booking_id', $booking->id)
                ->where('payment_status', 'pending')
                ->first();
        }

        if (! $payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $methodMap = [
            'credit_card'   => 'credit_card',
            'bank_transfer' => 'bank_transfer',
            'echannel'      => 'bank_transfer',
            'gopay'         => 'gopay',
            'shopeepay'     => 'shopeepay',
            'qris'          => 'qris',
            'dana'          => 'dana',
            'ovo'           => 'ovo',
            'indomaret'     => 'indomaret',
            'alfamart'      => 'alfamart',
        ];
        $method = $methodMap[$paymentType] ?? 'midtrans';

        if (($transactionStatus === 'capture' && $fraudStatus === 'accept') || $transactionStatus === 'settlement') {
            $this->markPaid($payment, $method);
            return response()->json(['message' => 'paid']);
        }

        if ($transactionStatus === 'pending') {
            // VA / transfer — masih menunggu transfer masuk, update method saja
            $payment->update(['payment_method' => $method]);
            return response()->json(['message' => 'pending']);
        }

        if (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $payment->update(['payment_status' => 'failed']);
            return response()->json(['message' => 'failed']);
        }

        return response()->json(['message' => 'no_action']);
    }

    /**
     * Webhook dari Midtrans server (berjalan saat APP_URL sudah publik/production).
     */
    public function handleWebhook(Request $request)
    {
        try {
            $notification = new Notification();
        } catch (\Exception $e) {
            Log::error('Midtrans webhook error: ' . $e->getMessage());
            return response()->json(['message' => 'Error'], 500);
        }

        $orderId           = $notification->order_id;
        $transactionStatus = $notification->transaction_status;
        $paymentType       = $notification->payment_type;
        $fraudStatus       = $notification->fraud_status ?? 'accept';

        $payment = Payment::where('midtrans_order_id', $orderId)->first();
        if (! $payment) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        // Mapping payment_type Midtrans → label asli
        $methodMap = [
            'credit_card'   => 'credit_card',
            'bank_transfer' => 'bank_transfer',
            'echannel'      => 'bank_transfer',
            'bca_klikbca'   => 'bank_transfer',
            'bca_klikpay'   => 'bank_transfer',
            'bri_epay'      => 'bank_transfer',
            'cimb_clicks'   => 'bank_transfer',
            'gopay'         => 'gopay',
            'shopeepay'     => 'shopeepay',
            'qris'          => 'qris',
            'dana'          => 'dana',
            'ovo'           => 'ovo',
            'indomaret'     => 'indomaret',
            'alfamart'      => 'alfamart',
        ];
        $method = $methodMap[$paymentType] ?? 'midtrans';

        if (($transactionStatus === 'capture' && $fraudStatus === 'accept') || $transactionStatus === 'settlement') {
            $this->markPaid($payment, $method);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $payment->update(['payment_status' => 'failed']);
        } elseif ($transactionStatus === 'refund') {
            $payment->update(['payment_status' => 'refunded']);
        }

        return response()->json(['message' => 'OK']);
    }

    private function markPaid(Payment $payment, string $method): void
    {
        $payment->update([
            'payment_status' => 'paid',
            'payment_method' => $method,
            'paid_at'        => now(),
        ]);
        $payment->booking->update(['status' => 'completed']);
    }
}

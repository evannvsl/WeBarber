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
     * Payment page — opens the Snap popup immediately after a cashless booking.
     */
    public function showPay(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);
        // Only cashless bookings can access this page
        abort_unless($booking->status === 'confirmed', 403);

        $payment = $booking->payments()->where('payment_status', 'pending')->first();
        // If already paid, redirect to history
        if (! $payment) {
            return redirect()->route('customer.history')->with('info', 'This booking has already been paid.');
        }

        return view('customer.pay', compact('booking', 'payment'));
    }

    /**
     * Generate Snap token — called via AJAX from the pay or history page.
     */
    public function getSnapToken(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);
        abort_unless(in_array($booking->status, ['confirmed']), 422, 'Booking has not been confirmed yet.');

        // Reuse existing snap_token if still valid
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
            return response()->json(['error' => 'Failed to reach payment gateway. Please try again.'], 500);
        }

        // Update existing payment record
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
     * Client-side callback from Snap onSuccess/onPending.
     * Karena localhost tidak bisa menerima webhook, kita proses status di sini
     * based on data sent by the Snap JS after payment.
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
            // VA / transfer — still waiting for transfer, just update the method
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
     * Server-side webhook from Midtrans (runs when APP_URL is public/production).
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

        // Map Midtrans payment_type → internal label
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
        // Keep booking at 'confirmed' — admin will manually set it to 'completed'
        // after the actual haircut is done.
        $payment->booking->update(['status' => 'confirmed']);
    }
}

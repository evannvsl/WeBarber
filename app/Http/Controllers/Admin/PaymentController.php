<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with('booking.user')
            ->latest()
            ->paginate(15);

        $stats = [
            'total'    => Payment::count(),
            'paid'     => Payment::where('payment_status', 'paid')->count(),
            'pending'  => Payment::where('payment_status', 'pending')->count(),
            'revenue'  => Payment::where('payment_status', 'paid')->sum('amount'),
        ];

        return view('admin.payments.index', compact('payments', 'stats'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'booking_id' => 'required|exists:bookings,id',
            'amount'     => 'required|numeric|min:0',
        ]);

        $booking = Booking::findOrFail($request->booking_id);

        // Update existing payment record (do not create a new one)
        $payment = Payment::where('booking_id', $booking->id)
            ->where('payment_method', 'cash')
            ->first();

        if ($payment) {
            $payment->update([
                'amount'         => $request->amount,
                'payment_status' => 'paid',
                'paid_at'        => now(),
            ]);
        } else {
            // Fallback: create if none exists
            Payment::create([
                'booking_id'     => $booking->id,
                'amount'         => $request->amount,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'paid_at'        => now(),
            ]);
        }

        // Cash booking stays confirmed until admin marks it completed after the haircut
        $booking->update(['status' => 'confirmed']);

        return back()->with('success', 'Cash payment confirmed. Booking marked as completed.');
    }

    public function update(Request $request, Payment $payment)
    {
        $data = $request->validate([
            'payment_status' => 'required|in:pending,paid,failed,refunded',
        ]);

        if ($data['payment_status'] === 'paid') {
            $data['paid_at'] = now();
        }

        $payment->update($data);

        return back()->with('success', 'Payment status updated successfully.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        $bookings = Booking::with('user', 'barber.user', 'details.service', 'payments')
            ->latest()
            ->paginate(15);

        return view('admin.bookings.index', compact('bookings'));
    }

    public function show(Booking $booking)
    {
        $booking->load('user', 'barber.user', 'details.service', 'payments');
        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => 'required|in:pending,confirmed,completed,cancelled',
        ]);

        $payment = $booking->payments()->first();
        $isCashless = $payment && $payment->payment_method !== 'cash';

        // For cashless bookings: only allow confirmed → completed (marking service done)
        // All other transitions are handled automatically by the payment system.
        if ($isCashless && !($booking->status === 'confirmed' && $data['status'] === 'completed')) {
            return back()->with('error', 'Cashless booking status is managed automatically. You can only mark a confirmed booking as completed once the haircut is done.');
        }

        $booking->update($data);

        return back()->with('success', 'Booking status updated successfully.');
    }
}

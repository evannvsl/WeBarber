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

        // Booking cashless (payment method bukan cash) tidak boleh diubah statusnya manual oleh admin
        // karena sudah otomatis dari Midtrans webhook
        $payment = $booking->payments()->first();
        if ($payment && $payment->payment_method !== 'cash') {
            return back()->with('error', 'Status booking cashless dikelola otomatis oleh sistem pembayaran.');
        }

        $booking->update($data);

        return back()->with('success', 'Status booking berhasil diperbarui.');
    }
}

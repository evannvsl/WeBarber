<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingDetail;
use App\Models\Payment;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function create()
    {
        return redirect()->to(route('barbers') . '#reservation');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'barber_id'      => 'required|exists:barbers,id',
            'service_ids'    => 'required|array|min:1',
            'service_ids.*'  => 'exists:services,id',
            'booking_date'   => 'required|date|after_or_equal:today',
            'start_time'     => 'required',
            'notes'          => 'nullable|string|max:500',
            'payment_method' => 'required|in:online,cash',
        ]);

        $services  = Service::whereIn('id', $data['service_ids'])->get();
        $totalMins = $services->sum('duration_minutes');
        $start     = \Carbon\Carbon::parse($data['booking_date'] . ' ' . $data['start_time']);
        $end       = $start->copy()->addMinutes($totalMins);

        // Cek konflik jadwal
        $conflict = Booking::where('barber_id', $data['barber_id'])
            ->where('booking_date', $data['booking_date'])
            ->whereNotIn('status', ['cancelled'])
            ->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_time', [$start->format('H:i'), $end->format('H:i')])
                  ->orWhereBetween('end_time', [$start->format('H:i'), $end->format('H:i')])
                  ->orWhere(function ($q2) use ($start, $end) {
                      $q2->where('start_time', '<=', $start->format('H:i'))
                         ->where('end_time', '>=', $end->format('H:i'));
                  });
            })->exists();

        if ($conflict) {
            return back()->withErrors(['start_time' => 'Barber sudah ada jadwal di waktu tersebut.'])->withInput();
        }

        $isCash  = $data['payment_method'] === 'cash';
        $booking = null;

        DB::transaction(function () use ($data, $services, $start, $end, $isCash, &$booking) {
            $booking = Booking::create([
                'user_id'      => Auth::id(),
                'barber_id'    => $data['barber_id'],
                'booking_date' => $data['booking_date'],
                'start_time'   => $start->format('H:i'),
                'end_time'     => $end->format('H:i'),
                // Cash → pending (tunggu admin konfirmasi), Cashless → langsung confirmed
                'status'       => $isCash ? 'pending' : 'confirmed',
                'notes'        => $data['notes'] ?? null,
            ]);

            foreach ($services as $service) {
                BookingDetail::create([
                    'booking_id' => $booking->id,
                    'service_id' => $service->id,
                    'quantity'   => 1,
                    'price'      => $service->price,
                ]);
            }

            // Buat payment record awal
            Payment::create([
                'booking_id'     => $booking->id,
                'amount'         => $services->sum('price'),
                'payment_method' => $isCash ? 'cash' : 'midtrans',
                'payment_status' => 'pending',
            ]);
        });

        // Cash → ke history dengan notif
        if ($isCash) {
            return redirect()->route('customer.history')
                ->with('success', 'Booking berhasil dibuat! Menunggu konfirmasi admin. Siapkan pembayaran tunai saat datang.');
        }

        // Cashless → langsung ke halaman pembayaran
        return redirect()->route('customer.pay', $booking)
            ->with('info', 'Booking dikonfirmasi! Selesaikan pembayaran sekarang.');
    }

    public function history()
    {
        $bookings = Booking::with('barber.user', 'details.service', 'payments')
            ->where('user_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('customer.history', compact('bookings'));
    }

    public function cancel(Booking $booking)
    {
        abort_unless($booking->user_id === Auth::id(), 403);
        abort_unless($booking->status === 'pending', 422, 'Hanya booking pending yang bisa dibatalkan.');

        $booking->update(['status' => 'cancelled']);

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }
}

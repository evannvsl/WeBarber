@extends('layouts.dashboard')
@section('title', 'Bookings')
@section('page-title', 'Manage Bookings')

@section('content')

@php
$methodLabels = [
  'cash'         => ['label' => 'Cash',          'color' => 'bg-slate-50 text-slate-600 border-slate-200'],
  'midtrans'     => ['label' => 'Online',         'color' => 'bg-teal-50 text-teal-700 border-teal-200'],
  'bank_transfer'=> ['label' => 'Bank Transfer',  'color' => 'bg-blue-50 text-blue-700 border-blue-200'],
  'transfer'     => ['label' => 'Bank Transfer',  'color' => 'bg-blue-50 text-blue-700 border-blue-200'],
  'qris'         => ['label' => 'QRIS',           'color' => 'bg-purple-50 text-purple-700 border-purple-200'],
  'credit_card'  => ['label' => 'Credit Card',    'color' => 'bg-orange-50 text-orange-700 border-orange-200'],
  'gopay'        => ['label' => 'GoPay',          'color' => 'bg-green-50 text-green-700 border-green-200'],
  'shopeepay'    => ['label' => 'ShopeePay',      'color' => 'bg-orange-50 text-orange-600 border-orange-200'],
  'dana'         => ['label' => 'DANA',           'color' => 'bg-sky-50 text-sky-700 border-sky-200'],
  'ovo'          => ['label' => 'OVO',            'color' => 'bg-violet-50 text-violet-700 border-violet-200'],
  'indomaret'    => ['label' => 'Indomaret',      'color' => 'bg-red-50 text-red-700 border-red-200'],
  'alfamart'     => ['label' => 'Alfamart',       'color' => 'bg-red-50 text-red-600 border-red-200'],
];
@endphp

@if(session('success'))
<div class="mb-4 px-4 py-3 bg-green-50 border border-green-200 rounded-xl text-[0.84rem] text-green-800">✓ {{ session('success') }}</div>
@endif
@if(session('error'))
<div class="mb-4 px-4 py-3 bg-red-50 border border-red-200 rounded-xl text-[0.84rem] text-red-800">⚠ {{ session('error') }}</div>
@endif

<div class="bg-white border border-[#d2d2d7] rounded-2xl overflow-hidden shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
  <div class="px-6 py-4 border-b border-[#f5f5f7]">
    <h3 class="text-[0.95rem] font-bold text-[#111111]">All Bookings</h3>
    <p class="text-[0.78rem] text-[#aeaeb2] mt-0.5">
      <span class="font-semibold text-amber-600">Cash</span> bookings: manage status manually.
      <span class="font-semibold text-teal-600">Online</span> bookings: payment updates automatically — set to <strong>Completed</strong> manually after the haircut.
    </p>
  </div>
  <table class="w-full border-collapse text-[0.85rem]">
    <thead class="bg-[#f5f5f7]">
      <tr>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">#</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Customer</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Barber</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Date</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Payment Method</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Booking Status</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Payment Status</th>
        <th class="px-5 py-3.5"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-[#f5f5f7]">
      @forelse($bookings as $booking)
      @php
        $payment = $booking->payments->first();
        $method  = $payment?->payment_method ?? null;
        $isCash  = $method === 'cash';
        $ml      = $method ? ($methodLabels[$method] ?? ['label' => strtoupper($method), 'color' => 'bg-gray-50 text-gray-600 border-gray-200']) : null;
        $isPaid  = $payment?->payment_status === 'paid';
      @endphp
      <tr class="hover:bg-[#f5f5f7] transition-colors">
        <td class="px-5 py-3.5 text-[#aeaeb2] font-mono text-[0.78rem]">#{{ $booking->id }}</td>
        <td class="px-5 py-3.5 font-medium text-[#111111]">{{ $booking->user->name }}</td>
        <td class="px-5 py-3.5 text-[#6e6e73]">{{ $booking->barber->user->name }}</td>
        <td class="px-5 py-3.5 text-[#6e6e73]">{{ $booking->booking_date->format('d M Y') }} {{ substr($booking->start_time, 0, 5) }}</td>

        {{-- Payment method --}}
        <td class="px-5 py-3.5">
          @if($ml)
            <span class="inline-block text-[0.68rem] font-bold tracking-[0.05em] px-2 py-0.5 rounded-full border {{ $ml['color'] }}">
              {{ $ml['label'] }}
            </span>
          @else
            <span class="text-[#aeaeb2] text-[0.78rem]">—</span>
          @endif
        </td>

        {{-- Booking status --}}
        <td class="px-5 py-3.5">
          @if($isCash)
          {{-- Cash: full status control --}}
          <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="flex items-center gap-2">
            @csrf @method('PUT')
            <select name="status" onchange="this.form.submit()"
              class="px-2 py-1 text-[0.75rem] border border-[#d2d2d7] rounded-lg bg-white outline-none focus:border-[#111111] cursor-pointer">
              @foreach(['pending','confirmed','completed','cancelled'] as $s)
              <option value="{{ $s }}" {{ $booking->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
              @endforeach
            </select>
          </form>
          @elseif(!$isCash && $booking->status === 'confirmed' && $isPaid)
          {{-- Cashless paid & confirmed: admin can mark as completed after haircut --}}
          <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="flex items-center gap-2">
            @csrf @method('PUT')
            <select name="status" onchange="this.form.submit()"
              class="px-2 py-1 text-[0.75rem] border border-[#d2d2d7] rounded-lg bg-white outline-none focus:border-[#111111] cursor-pointer">
              <option value="confirmed" {{ $booking->status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
              <option value="completed" {{ $booking->status === 'completed' ? 'selected' : '' }}>Completed</option>
            </select>
          </form>
          <p class="text-[0.63rem] text-[#aeaeb2] mt-0.5">Set to Completed after haircut</p>
          @else
          <span class="inline-block text-[0.72rem] font-bold tracking-[0.06em] uppercase px-2.5 py-0.5 rounded-full border {{ \App\Models\Booking::$statusColors[$booking->status] }}">
            {{ ucfirst($booking->status) }}
          </span>
          @if(!$isCash && $booking->payments->isNotEmpty())
          <p class="text-[0.65rem] text-[#aeaeb2] mt-0.5">Auto by system</p>
          @endif
          @endif
        </td>

        {{-- Payment status --}}
        <td class="px-5 py-3.5">
          @if($payment)
            @if($isPaid)
            <span class="inline-block text-[0.68rem] font-bold px-2 py-0.5 rounded-full border bg-green-50 text-green-700 border-green-200">Paid</span>
            @elseif($payment->payment_status === 'failed')
            <span class="inline-block text-[0.68rem] font-bold px-2 py-0.5 rounded-full border bg-red-50 text-red-600 border-red-200">Failed</span>
            @else
            <span class="inline-block text-[0.68rem] font-bold px-2 py-0.5 rounded-full border bg-amber-50 text-amber-700 border-amber-200">Unpaid</span>
            @endif
          @else
            <span class="text-[#aeaeb2] text-[0.78rem]">—</span>
          @endif
        </td>

        <td class="px-5 py-3.5 text-right">
          <a href="{{ route('admin.bookings.show', $booking) }}" class="text-[0.78rem] font-semibold text-[#111111] no-underline hover:opacity-60">View →</a>
        </td>
      </tr>
      @empty
      <tr><td colspan="8" class="px-5 py-8 text-center text-[#6e6e73] text-[0.85rem]">No bookings yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection

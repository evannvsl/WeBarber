@extends('layouts.dashboard')
@section('title', 'Booking Detail')
@section('page-title', 'Booking #' . $booking->id)

@section('content')

@php
$methodLabels = [
  'cash'         => 'Cash',
  'midtrans'     => 'Online Payment',
  'bank_transfer'=> 'Bank Transfer',
  'transfer'     => 'Bank Transfer',
  'qris'         => 'QRIS',
  'credit_card'  => 'Credit Card',
  'gopay'        => 'GoPay',
  'shopeepay'    => 'ShopeePay',
  'dana'         => 'DANA',
  'ovo'          => 'OVO',
  'indomaret'    => 'Indomaret',
  'alfamart'     => 'Alfamart',
];
$methodColors = [
  'cash'         => 'bg-slate-50 text-slate-600 border-slate-200',
  'midtrans'     => 'bg-teal-50 text-teal-700 border-teal-200',
  'bank_transfer'=> 'bg-blue-50 text-blue-700 border-blue-200',
  'transfer'     => 'bg-blue-50 text-blue-700 border-blue-200',
  'qris'         => 'bg-purple-50 text-purple-700 border-purple-200',
  'credit_card'  => 'bg-orange-50 text-orange-700 border-orange-200',
  'gopay'        => 'bg-green-50 text-green-700 border-green-200',
  'shopeepay'    => 'bg-orange-50 text-orange-600 border-orange-200',
  'dana'         => 'bg-sky-50 text-sky-700 border-sky-200',
  'ovo'          => 'bg-violet-50 text-violet-700 border-violet-200',
  'indomaret'    => 'bg-red-50 text-red-700 border-red-200',
  'alfamart'     => 'bg-red-50 text-red-600 border-red-200',
];
$payment = $booking->payments->first();
$isCash  = $payment && $payment->payment_method === 'cash';
$isPaid  = $payment && $payment->payment_status === 'paid';
@endphp

@if(session('success'))
<div class="mb-4 px-4 py-3 bg-green-50 border border-green-200 rounded-xl text-[0.84rem] text-green-800">✓ {{ session('success') }}</div>
@endif

<div class="max-w-2xl">

  <div class="grid grid-cols-2 gap-6 mb-6 max-sm:grid-cols-1">
    {{-- Customer --}}
    <div class="bg-white border border-[#d2d2d7] rounded-2xl p-6 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
      <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-[#aeaeb2] mb-3">Customer</p>
      <p class="text-[0.95rem] font-bold text-[#111111]">{{ $booking->user->name }}</p>
      <p class="text-[0.82rem] text-[#6e6e73]">{{ $booking->user->email }}</p>
      <p class="text-[0.82rem] text-[#6e6e73]">{{ $booking->user->phone ?? '—' }}</p>
    </div>
    {{-- Booking info --}}
    <div class="bg-white border border-[#d2d2d7] rounded-2xl p-6 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
      <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-[#aeaeb2] mb-3">Booking Details</p>
      <p class="text-[0.95rem] font-bold text-[#111111]">{{ $booking->barber->user->name }}</p>
      <p class="text-[0.82rem] text-[#6e6e73]">{{ $booking->booking_date->format('D, d M Y') }}</p>
      <p class="text-[0.82rem] text-[#6e6e73]">{{ substr($booking->start_time, 0, 5) }} – {{ substr($booking->end_time, 0, 5) }}</p>
      <span class="inline-block mt-2 text-[0.68rem] font-bold tracking-[0.06em] uppercase px-2 py-0.5 rounded-full border {{ \App\Models\Booking::$statusColors[$booking->status] }}">
        {{ ucfirst($booking->status) }}
      </span>
    </div>
  </div>

  {{-- Services --}}
  <div class="bg-white border border-[#d2d2d7] rounded-2xl overflow-hidden shadow-[0_1px_4px_rgba(0,0,0,0.04)] mb-6">
    <div class="px-6 py-4 border-b border-[#f5f5f7]">
      <h3 class="text-[0.9rem] font-bold text-[#111111]">Services</h3>
    </div>
    <div class="divide-y divide-[#f5f5f7]">
      @foreach($booking->details as $detail)
      <div class="px-6 py-3.5 flex justify-between text-[0.88rem]">
        <span class="text-[#3a3a3c]">{{ $detail->service->name ?? 'Service removed' }}</span>
        <span class="font-semibold text-[#111111]">Rp {{ number_format($detail->price, 0, ',', '.') }}</span>
      </div>
      @endforeach
      <div class="px-6 py-3.5 flex justify-between bg-[#f5f5f7]">
        <span class="text-[0.88rem] font-bold text-[#111111]">Total</span>
        <span class="text-[0.88rem] font-bold text-[#111111]">Rp {{ number_format($booking->total, 0, ',', '.') }}</span>
      </div>
    </div>
  </div>

  {{-- Payment --}}
  <div class="bg-white border border-[#d2d2d7] rounded-2xl overflow-hidden shadow-[0_1px_4px_rgba(0,0,0,0.04)] mb-6">
    <div class="px-6 py-4 border-b border-[#f5f5f7] flex items-center justify-between">
      <h3 class="text-[0.9rem] font-bold text-[#111111]">Payment</h3>
      @if($payment)
        @php $mc = $methodColors[$payment->payment_method] ?? 'bg-gray-50 text-gray-600 border-gray-200'; @endphp
        <span class="inline-block text-[0.68rem] font-bold tracking-[0.05em] px-2 py-0.5 rounded-full border {{ $mc }}">
          {{ $methodLabels[$payment->payment_method] ?? strtoupper($payment->payment_method) }}
        </span>
      @endif
    </div>

    @if($payment)
    <div class="px-6 py-4 flex items-center justify-between">
      <div>
        <p class="text-[0.88rem] font-bold text-[#111111]">Rp {{ number_format($payment->amount, 0, ',', '.') }}</p>
        @if($isPaid)
          <p class="text-[0.78rem] text-[#6e6e73]">Paid on {{ $payment->paid_at?->format('d M Y H:i') }}</p>
        @elseif($payment->payment_status === 'failed')
          <p class="text-[0.78rem] text-red-500">Payment failed / expired</p>
        @else
          <p class="text-[0.78rem] text-amber-600">Awaiting payment</p>
        @endif
      </div>
      @if($isPaid)
        <span class="inline-block text-[0.72rem] font-bold uppercase px-2.5 py-1 rounded-full border bg-green-50 text-green-700 border-green-200">✓ Paid</span>
      @elseif($payment->payment_status === 'failed')
        <span class="inline-block text-[0.72rem] font-bold uppercase px-2.5 py-1 rounded-full border bg-red-50 text-red-600 border-red-200">Failed</span>
      @else
        <span class="inline-block text-[0.72rem] font-bold uppercase px-2.5 py-1 rounded-full border bg-amber-50 text-amber-700 border-amber-200">Pending</span>
      @endif
    </div>
    @else
    <p class="px-6 py-4 text-[0.85rem] text-[#6e6e73]">No payment record yet.</p>
    @endif

    {{-- Confirm cash payment: only shown for unpaid cash bookings --}}
    @if($isCash && !$isPaid)
    <div class="px-6 py-4 bg-amber-50 border-t border-amber-100">
      <p class="text-[0.78rem] font-semibold text-amber-800 mb-3">
        💵 Confirm Cash Payment
      </p>
      <form method="POST" action="{{ route('admin.payments.store') }}" class="flex items-end gap-3 flex-wrap">
        @csrf
        <input type="hidden" name="booking_id" value="{{ $booking->id }}" />
        <div class="flex flex-col gap-1">
          <label class="text-[0.72rem] font-semibold text-[#6e6e73]">Amount (Rp)</label>
          <input type="number" name="amount" value="{{ $booking->total }}" min="0"
            class="px-3 py-2 text-[0.85rem] border border-[#d2d2d7] rounded-lg bg-white outline-none focus:border-[#111111] w-36" />
        </div>
        <input type="hidden" name="payment_method" value="cash" />
        <button type="submit" class="px-4 py-2 bg-[#111111] text-white text-[0.82rem] font-semibold rounded-lg hover:opacity-80 cursor-pointer border-0">
          Confirm Cash Received
        </button>
      </form>
    </div>
    @elseif(!$isCash && $payment && !$isPaid)
    <div class="px-6 py-3 bg-teal-50 border-t border-teal-100">
      <p class="text-[0.78rem] text-teal-700">
        🔒 Online payment is processed automatically. No action needed from admin.
      </p>
    </div>
    @elseif(!$isCash && $isPaid && $booking->status === 'confirmed')
    <div class="px-6 py-4 bg-green-50 border-t border-green-100">
      <p class="text-[0.78rem] font-semibold text-green-800 mb-3">
        ✂️ Payment received. Mark as <strong>Completed</strong> once the haircut is done.
      </p>
      <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">
        @csrf @method('PUT')
        <input type="hidden" name="status" value="completed" />
        <button type="submit" class="px-4 py-2 bg-[#111111] text-white text-[0.82rem] font-semibold rounded-lg hover:opacity-80 cursor-pointer border-0">
          Mark as Completed
        </button>
      </form>
    </div>
    @endif
  </div>

  @if($booking->notes)
  <div class="bg-white border border-[#d2d2d7] rounded-2xl p-6 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
    <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-[#aeaeb2] mb-2">Customer Notes</p>
    <p class="text-[0.88rem] text-[#3a3a3c] italic">"{{ $booking->notes }}"</p>
  </div>
  @endif

  <div class="mt-6">
    <a href="{{ route('admin.bookings.index') }}" class="text-[0.82rem] font-semibold text-[#6e6e73] no-underline hover:text-[#111111]">← Back to bookings</a>
  </div>
</div>
@endsection

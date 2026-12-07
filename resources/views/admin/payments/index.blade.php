@extends('layouts.dashboard')
@section('title', 'Payments')
@section('page-title', 'Manage Payments')

@section('content')

@php
$methodLabels = [
  'cash'         => 'Cash (Tunai)',
  'midtrans'     => 'Online Payment',
  'bank_transfer'=> 'Transfer Bank',
  'transfer'     => 'Transfer Bank',
  'qris'         => 'QRIS',
  'credit_card'  => 'Kartu Kredit',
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
@endphp

{{-- Summary stats --}}
<div class="grid grid-cols-4 gap-4 mb-8 max-lg:grid-cols-2 max-sm:grid-cols-1">
  <div class="bg-white border border-[#d2d2d7] rounded-2xl px-6 py-5 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
    <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-[#aeaeb2] mb-1">Total Transaksi</p>
    <p class="text-[2rem] font-extrabold text-[#111111] tracking-tight leading-none">{{ number_format($stats['total']) }}</p>
  </div>
  <div class="bg-white border border-[#d2d2d7] rounded-2xl px-6 py-5 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
    <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-[#aeaeb2] mb-1">Sudah Lunas</p>
    <p class="text-[2rem] font-extrabold text-green-600 tracking-tight leading-none">{{ number_format($stats['paid']) }}</p>
  </div>
  <div class="bg-white border border-[#d2d2d7] rounded-2xl px-6 py-5 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
    <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-[#aeaeb2] mb-1">Belum Bayar</p>
    <p class="text-[2rem] font-extrabold text-amber-500 tracking-tight leading-none">{{ number_format($stats['pending']) }}</p>
  </div>
  <div class="bg-[#0a0a0a] border border-[#0a0a0a] rounded-2xl px-6 py-5 shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
    <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-white/35 mb-1">Total Revenue</p>
    <p class="text-[1.2rem] font-extrabold text-white tracking-tight leading-none">
      Rp {{ number_format($stats['revenue'], 0, ',', '.') }}
    </p>
  </div>
</div>

@if(session('success'))
<div class="mb-4 px-4 py-3 bg-green-50 border border-green-200 rounded-xl text-[0.84rem] text-green-800">✓ {{ session('success') }}</div>
@endif

{{-- Tabel payments --}}
<div class="bg-white border border-[#d2d2d7] rounded-2xl overflow-hidden shadow-[0_1px_4px_rgba(0,0,0,0.04)]">
  <div class="px-6 py-4 border-b border-[#f5f5f7]">
    <h3 class="text-[0.95rem] font-bold text-[#111111]">Semua Pembayaran</h3>
    <p class="text-[0.78rem] text-[#aeaeb2] mt-0.5">
      Status pembayaran <span class="font-semibold text-amber-600">Cash</span> bisa diubah manual.
      Pembayaran online diperbarui otomatis oleh sistem.
    </p>
  </div>

  <table class="w-full border-collapse text-[0.85rem]">
    <thead class="bg-[#f5f5f7]">
      <tr>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">#</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Customer</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Booking</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Jumlah</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Metode</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Status</th>
        <th class="text-left px-5 py-3.5 text-[0.7rem] font-bold text-[#6e6e73] uppercase tracking-[0.1em]">Waktu Bayar</th>
        <th class="px-5 py-3.5"></th>
      </tr>
    </thead>
    <tbody class="divide-y divide-[#f5f5f7]">
      @forelse($payments as $payment)
      @php
        $isCash = $payment->payment_method === 'cash';
        $mc     = $methodColors[$payment->payment_method] ?? 'bg-gray-50 text-gray-600 border-gray-200';
        $ml     = $methodLabels[$payment->payment_method] ?? strtoupper($payment->payment_method);
      @endphp
      <tr class="hover:bg-[#f5f5f7] transition-colors">
        <td class="px-5 py-3.5 text-[#aeaeb2] font-mono text-[0.78rem]">#{{ $payment->id }}</td>
        <td class="px-5 py-3.5">
          <p class="font-semibold text-[#111111]">{{ $payment->booking->user->name }}</p>
          <p class="text-[0.75rem] text-[#aeaeb2]">{{ $payment->booking->user->email }}</p>
        </td>
        <td class="px-5 py-3.5">
          <a href="{{ route('admin.bookings.show', $payment->booking_id) }}"
             class="text-[0.82rem] font-semibold text-[#111111] no-underline hover:opacity-60">
            #{{ $payment->booking_id }}
          </a>
        </td>
        <td class="px-5 py-3.5 font-bold text-[#111111]">
          Rp {{ number_format($payment->amount, 0, ',', '.') }}
        </td>

        {{-- Metode dengan label asli --}}
        <td class="px-5 py-3.5">
          <span class="inline-block text-[0.68rem] font-bold tracking-[0.04em] px-2 py-0.5 rounded-full border {{ $mc }}">
            {{ $ml }}
          </span>
        </td>

        {{-- Status: hanya bisa diubah manual jika Cash --}}
        <td class="px-5 py-3.5">
          @if($isCash)
          <form method="POST" action="{{ route('admin.payments.update', $payment) }}">
            @csrf @method('PUT')
            <select name="payment_status" onchange="this.form.submit()"
              class="px-2 py-1 text-[0.75rem] border border-[#d2d2d7] rounded-lg bg-white outline-none focus:border-[#111111] cursor-pointer
                {{ $payment->payment_status === 'paid' ? 'text-green-700' : ($payment->payment_status === 'pending' ? 'text-amber-600' : 'text-red-600') }}">
              @foreach(['pending' => 'Belum Bayar', 'paid' => 'Lunas', 'failed' => 'Gagal', 'refunded' => 'Refund'] as $val => $lbl)
                <option value="{{ $val }}" {{ $payment->payment_status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
              @endforeach
            </select>
          </form>
          @else
          {{-- Cashless: readonly badge --}}
          @php
            $sc = match($payment->payment_status) {
              'paid'     => 'bg-green-50 text-green-700 border-green-200',
              'failed'   => 'bg-red-50 text-red-600 border-red-200',
              'refunded' => 'bg-slate-50 text-slate-500 border-slate-200',
              default    => 'bg-amber-50 text-amber-700 border-amber-200',
            };
            $sl = match($payment->payment_status) {
              'paid'     => 'Lunas',
              'failed'   => 'Gagal',
              'refunded' => 'Refund',
              default    => 'Belum Bayar',
            };
          @endphp
          <span class="inline-block text-[0.68rem] font-bold tracking-[0.04em] uppercase px-2 py-0.5 rounded-full border {{ $sc }}">{{ $sl }}</span>
          <p class="text-[0.63rem] text-[#aeaeb2] mt-0.5">Auto sistem</p>
          @endif
        </td>

        <td class="px-5 py-3.5 text-[#6e6e73] text-[0.8rem]">
          {{ $payment->paid_at ? $payment->paid_at->format('d M Y H:i') : '—' }}
        </td>
        <td class="px-5 py-3.5 text-right">
          <a href="{{ route('admin.bookings.show', $payment->booking_id) }}"
             class="text-[0.78rem] font-semibold text-[#111111] no-underline hover:opacity-60">
            Detail →
          </a>
        </td>
      </tr>
      @empty
      <tr>
        <td colspan="8" class="px-5 py-12 text-center text-[#aeaeb2] text-[0.88rem]">
          Belum ada pembayaran.
        </td>
      </tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="mt-4">{{ $payments->links() }}</div>

@endsection

@extends('layouts.app')
@section('title', 'Pembayaran — WeBarber')

@section('content')

<section class="bg-[#f5f5f7] border-b border-[#d2d2d7] py-14 px-8 text-center">
  <p class="text-[0.68rem] font-bold tracking-[0.25em] uppercase text-[#b8a060] mb-2">Langkah Terakhir</p>
  <h2 class="text-[clamp(1.8rem,4vw,2.6rem)] font-extrabold tracking-[-1px] text-[#111111] leading-none">Selesaikan Pembayaran</h2>
  <p class="text-[0.88rem] text-[#6e6e73] mt-2">Booking kamu sudah dikonfirmasi. Bayar sekarang untuk mengamankan jadwal.</p>
</section>

<main class="max-w-[520px] mx-auto px-6 pb-24 pt-10">

  {{-- Info flash --}}
  @if(session('info'))
  <div class="mb-5 flex items-center gap-3 px-4 py-3 bg-blue-50 border border-blue-200 rounded-xl text-[0.84rem] text-blue-800">
    <span>ℹ</span> {{ session('info') }}
  </div>
  @endif

  {{-- Ringkasan booking --}}
  <div class="bg-white border border-[#d2d2d7] rounded-2xl overflow-hidden shadow-[0_1px_6px_rgba(0,0,0,0.05)] mb-6">
    <div class="px-6 py-4 border-b border-[#f5f5f7] bg-[#111111]">
      <p class="text-[0.68rem] font-bold tracking-[0.2em] uppercase text-white/40 mb-0.5">Booking #{{ $booking->id }}</p>
      <p class="text-[1rem] font-bold text-white">{{ $booking->barber->user->name }}</p>
      <p class="text-[0.82rem] text-white/60">
        {{ $booking->booking_date->translatedFormat('D, d M Y') }} · {{ substr($booking->start_time, 0, 5) }}–{{ substr($booking->end_time, 0, 5) }}
      </p>
    </div>

    {{-- Services --}}
    <div class="divide-y divide-[#f5f5f7]">
      @foreach($booking->details as $detail)
      <div class="px-6 py-3 flex justify-between text-[0.86rem]">
        <span class="text-[#3a3a3c]">{{ $detail->service->name ?? 'Service' }}</span>
        <span class="font-semibold text-[#111111]">Rp {{ number_format($detail->price, 0, ',', '.') }}</span>
      </div>
      @endforeach
      <div class="px-6 py-3.5 flex justify-between bg-[#f5f5f7]">
        <span class="text-[0.9rem] font-bold text-[#111111]">Total</span>
        <span class="text-[0.9rem] font-bold text-[#111111]">Rp {{ number_format($booking->total, 0, ',', '.') }}</span>
      </div>
    </div>
  </div>

  {{-- Metode tersedia --}}
  <div class="mb-6 p-4 bg-white border border-[#d2d2d7] rounded-2xl">
    <p class="text-[0.72rem] font-bold tracking-[0.15em] uppercase text-[#aeaeb2] mb-3">Metode Pembayaran Tersedia</p>
    <div class="flex flex-wrap gap-2">
      @foreach([
        ['🏦', 'Transfer Bank'],
        ['📱', 'QRIS'],
        ['💚', 'GoPay'],
        ['🟠', 'ShopeePay'],
        ['💜', 'OVO'],
        ['🔵', 'DANA'],
        ['💳', 'Kartu Kredit'],
        ['🏪', 'Indomaret'],
        ['🏪', 'Alfamart'],
      ] as [$icon, $name])
      <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#f5f5f7] border border-[#e5e5ea] text-[0.72rem] font-semibold text-[#3a3a3c]">
        {{ $icon }} {{ $name }}
      </span>
      @endforeach
    </div>
    <p class="text-[0.74rem] text-[#aeaeb2] mt-3">Pilih metode favoritmu di popup pembayaran yang akan muncul.</p>
  </div>

  {{-- Tombol utama --}}
  <button id="pay-btn"
    data-snap-url="{{ route('customer.payment.snap_token', $booking) }}"
    class="w-full py-3.5 bg-[#111111] text-white text-[0.95rem] font-bold rounded-2xl transition-opacity hover:opacity-80 cursor-pointer flex items-center justify-center gap-2.5 shadow-[0_4px_16px_rgba(0,0,0,0.15)]">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
    </svg>
    <span id="pay-btn-text">Bayar Sekarang · Rp {{ number_format($booking->total, 0, ',', '.') }}</span>
  </button>

  <p class="text-center text-[0.75rem] text-[#aeaeb2] mt-3">
    Pembayaran aman & terenkripsi oleh
    <span class="font-semibold text-[#6e6e73]">Midtrans</span>
  </p>

  <div class="mt-6 text-center">
    <a href="{{ route('customer.history') }}" class="text-[0.8rem] text-[#aeaeb2] no-underline hover:text-[#111111]">
      Bayar nanti via halaman History →
    </a>
  </div>

</main>

@push('scripts')
<script src="https://app.sandbox.midtrans.com/snap/snap.js"
  data-client-key="{{ env('MIDTRANS_CLIENT_KEY') }}"></script>
<script>
(function () {
  var btn      = document.getElementById('pay-btn');
  var btnText  = document.getElementById('pay-btn-text');
  var origText = btnText.textContent;
  var callbackUrl = "{{ route('customer.payment.callback', $booking) }}";
  var historyUrl  = "{{ route('customer.history') }}";
  var csrfToken   = document.querySelector('meta[name="csrf-token"]').content;

  function sendCallback(result, done) {
    fetch(callbackUrl, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: JSON.stringify(result)
    })
    .then(function() { done(); })
    .catch(function() { done(); }); // tetap redirect walau gagal
  }

  btn.addEventListener('click', function () {
    btn.disabled = true;
    btnText.textContent = 'Memproses...';
    btn.querySelector('svg').classList.add('animate-spin');

    fetch(btn.dataset.snapUrl, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
      }
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
      if (data.error) {
        alert(data.error);
        resetBtn();
        return;
      }
      snap.pay(data.snap_token, {
        onSuccess: function (result) {
          // Kirim data transaksi ke server untuk update status langsung
          sendCallback(result, function() {
            window.location.href = historyUrl + '?paid=1';
          });
        },
        onPending: function (result) {
          // VA / transfer — kirim juga supaya method payment terupdate
          sendCallback(result, function() {
            window.location.href = historyUrl + '?pending=1';
          });
        },
        onError: function (result) {
          sendCallback(result, function() {
            alert('Pembayaran gagal. Silakan coba lagi.');
            resetBtn();
          });
        },
        onClose: function () {
          resetBtn();
        }
      });
    })
    .catch(function () {
      alert('Terjadi kesalahan koneksi. Refresh halaman dan coba lagi.');
      resetBtn();
    });
  });

  function resetBtn() {
    btn.disabled = false;
    btnText.textContent = origText;
    btn.querySelector('svg').classList.remove('animate-spin');
  }

  // Auto-buka popup saat halaman pertama kali dimuat (baru redirect dari booking)
  @if(!session()->has('_snap_opened'))
    window.addEventListener('load', function () {
      setTimeout(function() { btn.click(); }, 500);
    });
    @php session(['_snap_opened' => true]); @endphp
  @endif
})();
</script>
@endpush

@endsection

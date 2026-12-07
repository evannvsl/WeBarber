@extends('layouts.auth')
@section('title', 'Verify Email — WeBarber')

@section('content')

{{-- Icon amplop --}}
<div class="flex justify-center mb-6">
  <div class="w-16 h-16 rounded-2xl bg-[#111111] flex items-center justify-center shadow-[0_4px_20px_rgba(0,0,0,0.15)]">
    <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
      <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0l-9.75 7.5-9.75-7.5"/>
    </svg>
  </div>
</div>

<div class="text-center mb-8">
  <h1 class="text-[1.9rem] font-extrabold tracking-[-0.7px] text-[#111111] leading-tight">Check your Gmail inbox.</h1>
  <p class="text-[0.88rem] text-[#6e6e73] mt-2 leading-relaxed">
    We've sent a verification link to<br/>
    <span class="font-semibold text-[#111111]">{{ Auth::user()->email }}</span>
  </p>
</div>

{{-- Steps --}}
<div class="flex flex-col gap-3 mb-8">
  <div class="flex items-start gap-3 p-4 bg-white rounded-xl border border-[#e5e5ea]">
    <span class="w-6 h-6 rounded-full bg-[#b8a060] text-white text-[0.7rem] font-extrabold flex items-center justify-center shrink-0 mt-0.5">1</span>
    <div>
      <p class="text-[0.85rem] font-semibold text-[#111111]">Open your Gmail</p>
      <p class="text-[0.78rem] text-[#6e6e73] mt-0.5">Look for an email from <span class="font-medium">noreply@webarber.com</span></p>
    </div>
  </div>
  <div class="flex items-start gap-3 p-4 bg-white rounded-xl border border-[#e5e5ea]">
    <span class="w-6 h-6 rounded-full bg-[#b8a060] text-white text-[0.7rem] font-extrabold flex items-center justify-center shrink-0 mt-0.5">2</span>
    <div>
      <p class="text-[0.85rem] font-semibold text-[#111111]">Click the "Verify Email" button</p>
      <p class="text-[0.78rem] text-[#6e6e73] mt-0.5">The link is valid for 60 minutes</p>
    </div>
  </div>
  <div class="flex items-start gap-3 p-4 bg-white rounded-xl border border-[#e5e5ea]">
    <span class="w-6 h-6 rounded-full bg-[#b8a060] text-white text-[0.7rem] font-extrabold flex items-center justify-center shrink-0 mt-0.5">3</span>
    <div>
      <p class="text-[0.85rem] font-semibold text-[#111111]">Account activated — start booking!</p>
      <p class="text-[0.78rem] text-[#6e6e73] mt-0.5">You can book a session with your favourite barber right away</p>
    </div>
  </div>
</div>

{{-- Flash resent --}}
@if(session('resent'))
  <div class="mb-5 px-4 py-3 bg-green-50 border border-green-200 rounded-xl text-[0.84rem] text-green-800 flex items-center gap-2">
    <svg class="w-4 h-4 shrink-0 text-green-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
    A new verification email has been sent. Check your inbox!
  </div>
@endif

{{-- Resend button --}}
<form method="POST" action="{{ route('verification.send') }}">
  @csrf
  <button type="submit"
    class="w-full py-2.5 bg-white text-[#111111] text-[0.9rem] font-semibold rounded-xl border border-[#d2d2d7] transition-all duration-200 hover:border-[#111111] hover:shadow-sm cursor-pointer">
    Resend verification email
  </button>
</form>

<p class="text-center text-[0.78rem] text-[#aeaeb2] mt-5">
  Wrong email?
  <form method="POST" action="{{ route('logout') }}" class="inline">
    @csrf
    <button type="submit" class="font-semibold text-[#111111] border-b border-[#111111] pb-px bg-transparent border-t-0 border-l-0 border-r-0 cursor-pointer text-[0.78rem]">
      Log out and register again
    </button>
  </form>
</p>

@endsection

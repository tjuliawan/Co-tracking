@extends('driver_hub::dispatcher.layout')
@section('title', 'Ubah Password')
@section('page_title', 'Ubah Password')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900 transition-colors">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700 font-medium">Profil & Keamanan</span>
@endsection

@section('content')
<div class="mb-6 rounded-2xl bg-gradient-to-br from-ink-900 via-ink-800 to-brand-700 text-white shadow-pop relative overflow-hidden">
    <div class="absolute -right-12 -top-12 w-56 h-56 rounded-full bg-brand-500/20 blur-3xl pointer-events-none"></div>
    <div class="absolute -right-8 bottom-0 w-40 h-40 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>
    
    <div class="relative px-6 sm:px-8 py-8 flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="w-full">
            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight">Profil & Keamanan</h2>
            <p class="mt-2 text-ink-300 text-sm max-w-xl">
                Ubah kata sandi Anda secara berkala untuk menjaga keamanan akun.
            </p>
        </div>
    </div>
</div>

<div class="max-w-xl mx-auto">
    @if (session('success'))
        <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-100 p-4 flex items-start gap-3">
            <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center flex-none">
                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </div>
            <p class="text-sm text-emerald-800 font-medium pt-0.5">{{ session('success') }}</p>
        </div>
    @endif

    <form action="{{ route('driver-hub.web.profile.password.update') }}" method="POST" class="bg-white rounded-2xl border border-ink-200 shadow-card p-6 sm:p-8">
        @csrf
        @method('PUT')
        
        <div class="space-y-6">
            {{-- Current Password --}}
            <div>
                <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider mb-2">Password Saat Ini</label>
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8V7z"/></svg>
                    <input type="password" name="current_password" required placeholder="Masukkan password saat ini" 
                           class="w-full text-sm pl-10 pr-4 py-2.5 rounded-xl border {{ $errors->has('current_password') ? 'border-rose-300 ring-rose-50' : 'border-ink-200' }} focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 shadow-sm transition-all">
                </div>
                @error('current_password')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <hr class="border-ink-100">

            {{-- New Password --}}
            <div>
                <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider mb-2">Password Baru</label>
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                    <input type="password" name="password" required placeholder="Minimal 8 karakter" minlength="8"
                           class="w-full text-sm pl-10 pr-4 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-rose-300 ring-rose-50' : 'border-ink-200' }} focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 shadow-sm transition-all">
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- Confirm Password --}}
            <div>
                <label class="block text-[11px] font-bold text-ink-500 uppercase tracking-wider mb-2">Konfirmasi Password Baru</label>
                <div class="relative">
                    <svg class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <input type="password" name="password_confirmation" required placeholder="Ulangi password baru" minlength="8"
                           class="w-full text-sm pl-10 pr-4 py-2.5 rounded-xl border border-ink-200 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-brand-500 shadow-sm transition-all">
                </div>
            </div>

            <div class="pt-4">
                <button type="submit" class="w-full justify-center inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold shadow-sm shadow-brand-600/20 transition-all hover:shadow-md">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Simpan Password
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

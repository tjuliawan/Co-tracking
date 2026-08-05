@extends('driver_hub::dispatcher.layout')
@section('title', 'Rilis APK Driver')
@section('page_title', 'Rilis APK Driver (In-App Update)')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span><span class="text-ink-700">Rilis APK Driver</span>
@endsection

@section('content')
@if (session('success'))
    <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-2 rounded-lg text-sm">
        {{ session('success') }}
    </div>
@endif
@if ($errors->any())
    <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 px-4 py-2 rounded-lg text-sm">
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden mb-6">
    <div class="px-4 sm:px-5 py-3 border-b border-ink-200 font-medium text-ink-800">Unggah Versi Baru</div>
    <form method="POST" action="{{ route('driver-hub.web.app-versions.store') }}"
          class="p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-start">
        @csrf
        <div class="lg:col-span-3">
            <label class="block text-xs font-medium text-ink-600 mb-1">Version Code</label>
            <input type="number" name="drv_version_code" min="1" required
                   value="{{ old('drv_version_code') }}"
                   placeholder="mis. 3" class="w-full text-sm py-2">
            <p class="text-[11px] text-ink-400 mt-1">Harus sama dengan <code>versionCode</code> di build.gradle.kts, lebih besar dari versi sebelumnya.</p>
        </div>
        <div class="lg:col-span-3">
            <label class="block text-xs font-medium text-ink-600 mb-1">Version Name</label>
            <input type="text" name="drv_version_name" maxlength="20" required
                   value="{{ old('drv_version_name') }}"
                   placeholder="mis. 1.3.0" class="w-full text-sm py-2">
        </div>
        <div class="lg:col-span-6">
            <label class="block text-xs font-medium text-ink-600 mb-1">Download URL</label>
            <input type="url" name="drv_download_url" maxlength="500" required
                   value="{{ old('drv_download_url') }}"
                   placeholder="https://server-kamu.com/apk/coatracking-v3.apk" class="w-full text-sm py-2">
            <p class="text-[11px] text-ink-400 mt-1">Link langsung ke file .apk — upload file APK-nya sendiri ke hosting/server (FTP, cloud storage, dsb), lalu tempel link-nya di sini. Bukan upload lewat form ini.</p>
        </div>
        <div class="lg:col-span-9">
            <label class="block text-xs font-medium text-ink-600 mb-1">Catatan Rilis (opsional, tampil ke driver)</label>
            <textarea name="drv_release_notes" rows="2" maxlength="2000"
                      placeholder="mis. Perbaikan bug crash saat buka SPK aktif"
                      class="w-full text-sm py-2">{{ old('drv_release_notes') }}</textarea>
        </div>
        <div class="lg:col-span-3 flex flex-col justify-end h-full">
            <label class="inline-flex items-center gap-2 text-sm text-ink-700 mb-3">
                <input type="checkbox" name="drv_force_update" value="1" class="rounded border-ink-300">
                Wajib update (blokir app sampai update)
            </label>
            <button class="bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-4 py-2 rounded-lg text-sm font-medium shadow-brand transition">
                Unggah &amp; Terbitkan
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-ink-200 shadow-card overflow-hidden">
    <div class="px-4 sm:px-5 py-3 border-b border-ink-200 font-medium text-ink-800">Riwayat Rilis</div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-ink-50 text-ink-500 text-xs uppercase tracking-wide">
                <tr>
                    <th class="px-4 py-2 text-left">Version</th>
                    <th class="px-4 py-2 text-left">Catatan</th>
                    <th class="px-4 py-2 text-left">Wajib?</th>
                    <th class="px-4 py-2 text-left">Diunggah</th>
                    <th class="px-4 py-2 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-ink-100">
                @forelse ($versions as $v)
                    <tr class="{{ $loop->first ? 'bg-emerald-50/40' : '' }}">
                        <td class="px-4 py-2.5">
                            <div class="font-medium text-ink-800">{{ $v->drv_version_name }}</div>
                            <div class="text-xs text-ink-400">code {{ $v->drv_version_code }}</div>
                            @if ($loop->first)
                                <span class="inline-block mt-1 text-[11px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-full font-medium">Versi aktif terbaru</span>
                            @endif
                            <div class="mt-1">
                                <a href="{{ $v->drv_download_url }}" target="_blank" rel="noopener"
                                   class="text-[11px] text-brand-600 hover:underline break-all">{{ $v->drv_download_url }}</a>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-ink-600 max-w-xs">{{ $v->drv_release_notes ?: '-' }}</td>
                        <td class="px-4 py-2.5">
                            @if ($v->drv_force_update)
                                <span class="text-[11px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full font-medium">Wajib</span>
                            @else
                                <span class="text-[11px] bg-ink-100 text-ink-600 px-2 py-0.5 rounded-full font-medium">Opsional</span>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-ink-500">
                            {{ optional($v->rec_datecreated?->wib())->format('d M Y H:i') }}<br>
                            <span class="text-xs text-ink-400">{{ $v->rec_usercreated }}</span>
                        </td>
                        <td class="px-4 py-2.5">
                            <form method="POST" action="{{ route('driver-hub.web.app-versions.destroy', $v->id) }}"
                                  onsubmit="return confirm('Hapus rilis {{ $v->drv_version_name }}? Driver yang belum update tidak akan bisa update ke versi ini lagi.');">
                                @csrf
                                @method('DELETE')
                                <button class="text-rose-600 hover:text-rose-800 text-xs font-medium">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-ink-400 text-sm">Belum ada rilis APK diunggah.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-4 sm:px-5 py-3 border-t border-ink-200">{{ $versions->links() }}</div>
</div>
@endsection

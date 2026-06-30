@extends('driver_hub::dispatcher.layout')
@section('title', $isEdit ? 'Edit Titik' : 'Tambah Titik')
@section('page_title', $isEdit ? 'Edit Titik' : 'Tambah Titik Baru')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.master.longlat.index') }}" class="hover:text-ink-900">Master Titik</a>
    <span class="px-1.5 text-ink-300">/</span>
    <span class="text-ink-700">{{ $isEdit ? $row->drv_code_longlat : 'Tambah' }}</span>
@endsection

@section('content')
<form method="POST"
      action="{{ $isEdit ? route('driver-hub.web.master.longlat.update', $row->id) : route('driver-hub.web.master.longlat.store') }}"
      class="bg-white rounded-2xl border border-ink-200 shadow-card p-5 sm:p-6 max-w-3xl space-y-5">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
            <p class="font-medium mb-1">Ada kesalahan input:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-medium text-ink-600 mb-1">Kode Titik <span class="text-rose-500">*</span></label>
            <input type="text" name="drv_code_longlat" maxlength="20"
                   value="{{ old('drv_code_longlat', $row->drv_code_longlat) }}"
                   {{ $isEdit ? 'readonly' : '' }}
                   class="w-full text-sm py-2 font-mono {{ $isEdit ? 'bg-ink-50 text-ink-500' : '' }}"
                   placeholder="LL0009" required>
            <p class="text-[11px] text-ink-400 mt-1">Maks 20 karakter. Tidak bisa diubah setelah dibuat.</p>
        </div>

        <div>
            <label class="block text-xs font-medium text-ink-600 mb-1">Tipe <span class="text-rose-500">*</span></label>
            <select name="drv_codedesc" class="w-full text-sm py-2" required>
                @foreach ($codedescOptions as $opt)
                    <option value="{{ $opt }}" @selected(old('drv_codedesc', $row->drv_codedesc) === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>

        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-ink-600 mb-1">Nama <span class="text-rose-500">*</span></label>
            <input type="text" name="drv_name" maxlength="100"
                   value="{{ old('drv_name', $row->drv_name) }}"
                   class="w-full text-sm py-2"
                   placeholder="POOL CAKUNG" required>
        </div>

        <div>
            <label class="block text-xs font-medium text-ink-600 mb-1">Latitude <span class="text-rose-500">*</span></label>
            <input type="number" step="0.000001" min="-90" max="90" name="drv_latitude"
                   value="{{ old('drv_latitude', $row->drv_latitude) }}"
                   class="w-full text-sm py-2 font-mono"
                   placeholder="-6.183333" required>
        </div>

        <div>
            <label class="block text-xs font-medium text-ink-600 mb-1">Longitude <span class="text-rose-500">*</span></label>
            <input type="number" step="0.000001" min="-180" max="180" name="drv_longitude"
                   value="{{ old('drv_longitude', $row->drv_longitude) }}"
                   class="w-full text-sm py-2 font-mono"
                   placeholder="106.945000" required>
        </div>

        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-ink-600 mb-1">Alamat</label>
            <textarea name="drv_address" rows="2" maxlength="255"
                      class="w-full text-sm py-2"
                      placeholder="Alamat lengkap titik">{{ old('drv_address', $row->drv_address) }}</textarea>
        </div>

        <div class="sm:col-span-2">
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="hidden" name="rec_status" value="0">
                <input type="checkbox" name="rec_status" value="1"
                       @checked(old('rec_status', $row->rec_status ?? 1))
                       class="rounded">
                <span>Aktif</span>
            </label>
        </div>
    </div>

    <div class="flex items-center gap-2 pt-4 border-t border-ink-100">
        <button type="submit"
                class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-5 py-2 rounded-lg font-medium shadow-brand transition">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
        <a href="{{ route('driver-hub.web.master.longlat.index') }}"
           class="text-sm text-ink-600 hover:text-ink-900 px-4 py-2">Batal</a>
    </div>
</form>
@endsection

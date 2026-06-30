@extends('driver_hub::dispatcher.layout')
@section('title', $isEdit ? 'Edit Rute' : 'Tambah Rute')
@section('page_title', $isEdit ? 'Edit Rute' : 'Tambah Rute Baru')
@section('breadcrumb')
    <a href="{{ route('driver-hub.web.dashboard') }}" class="hover:text-ink-900">Dashboard</a>
    <span class="px-1.5 text-ink-300">/</span>
    <a href="{{ route('driver-hub.web.master.route.index') }}" class="hover:text-ink-900">Master Rute</a>
    <span class="px-1.5 text-ink-300">/</span>
    <span class="text-ink-700">{{ $isEdit ? $row->route_vhcl_code : 'Tambah' }}</span>
@endsection

@section('content')
<form method="POST"
      action="{{ $isEdit ? route('driver-hub.web.master.route.update', $row->id) : route('driver-hub.web.master.route.store') }}"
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
        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-ink-600 mb-1">Kode Rute <span class="text-rose-500">*</span></label>
            <input type="text" name="route_vhcl_code" maxlength="200"
                   value="{{ old('route_vhcl_code', $row->route_vhcl_code) }}"
                   class="w-full text-sm py-2 font-mono"
                   placeholder="RT-JKT-BDG-01" required>
            <p class="text-[11px] text-ink-400 mt-1">Harus cocok dengan <code class="bg-ink-100 px-1 rounded">kporderdn_route_vhcl_code</code> RCM agar SPK import bisa lookup.</p>
        </div>

        <div class="sm:col-span-2">
            <label class="block text-xs font-medium text-ink-600 mb-1">Deskripsi</label>
            <input type="text" name="drv_route_desc" maxlength="200"
                   value="{{ old('drv_route_desc', $row->drv_route_desc) }}"
                   class="w-full text-sm py-2"
                   placeholder="Cakung → Bekasi → Cibitung">
        </div>
    </div>

    <div class="pt-3 border-t border-ink-100">
        <p class="text-xs font-semibold text-ink-700 uppercase tracking-wide mb-2">Sequence Titik</p>
        <p class="text-[11px] text-ink-500 mb-3">
            Konvensi: <span class="font-medium">Titik 1 = POOL berangkat</span>, <span class="font-medium">Titik 2 = PABRIK muat</span>, <span class="font-medium">Titik 3 = DEPO bongkar</span>. Titik 4–6 untuk multi-stop tambahan (opsional).
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach (range(1, 6) as $i)
                @php
                    $field = "ms_point_{$i}";
                    $hint  = match ($i) {
                        1 => 'POOL berangkat',
                        2 => 'PABRIK muat',
                        3 => 'DEPO bongkar',
                        default => 'Stop tambahan',
                    };
                    $current = old($field, $row->{$field});
                @endphp
                <div>
                    <label class="block text-xs font-medium text-ink-600 mb-1">
                        Titik {{ $i }}
                        <span class="text-ink-400 font-normal">— {{ $hint }}</span>
                    </label>
                    <select name="{{ $field }}" class="w-full text-sm py-2">
                        <option value="">— pilih titik —</option>
                        @foreach ($longlats as $ll)
                            <option value="{{ $ll->drv_code_longlat }}" @selected($current === $ll->drv_code_longlat)>
                                [{{ $ll->drv_codedesc }}] {{ $ll->drv_name }} ({{ $ll->drv_code_longlat }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endforeach
        </div>
    </div>

    <div class="pt-3 border-t border-ink-100">
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="hidden" name="rec_status" value="0">
            <input type="checkbox" name="rec_status" value="1"
                   @checked(old('rec_status', $row->rec_status ?? 1))
                   class="rounded">
            <span>Aktif</span>
        </label>
    </div>

    <div class="flex items-center gap-2 pt-4 border-t border-ink-100">
        <button type="submit"
                class="inline-flex items-center gap-1.5 text-sm bg-gradient-to-br from-brand-500 to-brand-600 hover:from-brand-600 hover:to-brand-700 text-white px-5 py-2 rounded-lg font-medium shadow-brand transition">
            {{ $isEdit ? 'Simpan Perubahan' : 'Simpan' }}
        </button>
        <a href="{{ route('driver-hub.web.master.route.index') }}"
           class="text-sm text-ink-600 hover:text-ink-900 px-4 py-2">Batal</a>
    </div>
</form>
@endsection

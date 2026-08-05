<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manifest Ritase WT - {{ $vehicleCode }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            @page { margin: 1cm; }
        }
        body { font-family: 'Inter', system-ui, sans-serif; background-color: #f8fafc; }
        .print-container { max-width: 800px; margin: 2rem auto; background: white; padding: 2rem; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); border-radius: 0.5rem; }
        @media print {
            body { background-color: white; }
            .print-container { max-width: 100%; margin: 0; padding: 0; box-shadow: none; border-radius: 0; }
        }
    </style>
</head>
<body class="text-slate-800">

<div class="no-print text-center py-4 bg-slate-900 text-white flex justify-center gap-4">
    <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 px-6 py-2 rounded-lg font-semibold shadow-lg flex items-center gap-2 transition">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
        Cetak Dokumen
    </button>
    <button onclick="window.close()" class="bg-slate-700 hover:bg-slate-600 px-6 py-2 rounded-lg font-semibold transition">Tutup</button>
</div>

<div class="print-container">
    <div class="border-b-2 border-slate-900 pb-4 mb-6 flex justify-between items-end">
        <div>
            <h1 class="text-3xl font-black uppercase tracking-tight">Manifest Ritase</h1>
            <p class="text-slate-500 font-medium mt-1">Water Tanker Operation</p>
        </div>
        <div class="text-right">
            <p class="text-sm font-bold text-slate-400 uppercase tracking-wider mb-1">Tanggal</p>
            <p class="text-lg font-bold">{{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-2 gap-6 mb-8 p-4 bg-slate-50 rounded-xl border border-slate-200">
        <div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Kendaraan (Plat No)</p>
            <p class="text-2xl font-black">{{ $vehicleCode }}</p>
        </div>
        <div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-1">Nama Driver</p>
            <p class="text-xl font-bold">{{ $driverName }}</p>
        </div>
    </div>

    <table class="w-full text-sm border-collapse mb-8">
        <thead>
            <tr class="bg-slate-900 text-white uppercase tracking-wider text-xs">
                <th class="py-3 px-4 text-left font-semibold rounded-tl-lg">Rit</th>
                <th class="py-3 px-4 text-left font-semibold">No. SPK / DN</th>
                <th class="py-3 px-4 text-left font-semibold">Rute & Lokasi</th>
                <th class="py-3 px-4 text-left font-semibold">Waktu Berangkat</th>
                <th class="py-3 px-4 text-center font-semibold rounded-tr-lg">Isi Solar?</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-200">
            @foreach($spks as $index => $spk)
                @php
                    $hasBbm = $spk->bbmLogs->count() > 0 || ($spk->route && $spk->route->hasFuelStop());
                    $rowBg = $index % 2 === 0 ? 'bg-white' : 'bg-slate-50';
                @endphp
                <tr class="{{ $rowBg }}">
                    <td class="py-4 px-4 font-black text-lg text-slate-400 text-center w-16">
                        #{{ $index + 1 }}
                    </td>
                    <td class="py-4 px-4 font-mono font-medium">
                        {{ $spk->drv_spk_code }}
                        @if($spk->drv_tr_dn_finalcode)
                            <br><span class="text-xs text-slate-500 font-sans">DN: {{ $spk->drv_tr_dn_finalcode }}</span>
                        @endif
                    </td>
                    <td class="py-4 px-4 font-medium">
                        {{ $spk->route->drv_route_desc ?? 'Rute Kustom' }}
                        <div class="text-xs text-slate-500 mt-1 flex flex-col gap-0.5">
                            <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block"></span> {{ $spk->fromLonglat->drv_name ?? $spk->drv_from_code }}</span>
                            <span class="flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-rose-500 inline-block"></span> {{ $spk->destLonglat->drv_name ?? $spk->drv_dest_code }}</span>
                        </div>
                    </td>
                    <td class="py-4 px-4">
                        {{ $spk->drv_spk_date ? $spk->drv_spk_date->wib()->format('H:i') : '-' }} WIB
                    </td>
                    <td class="py-4 px-4 text-center">
                        @if($hasBbm)
                            <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-800 border border-amber-200 px-2 py-1 rounded text-xs font-bold uppercase tracking-wider">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                Ya
                            </span>
                        @else
                            <span class="text-slate-300">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot class="bg-slate-50 border-t-2 border-slate-300">
            <tr>
                <td colspan="3" class="py-4 px-4 text-right font-bold uppercase tracking-wider text-slate-600">Total Ritase Selesai:</td>
                <td colspan="2" class="py-4 px-4 font-black text-2xl text-slate-900">{{ $spks->count() }} <span class="text-sm text-slate-500 font-bold">Rit</span></td>
            </tr>
        </tfoot>
    </table>

    <div class="grid grid-cols-2 gap-8 mt-12 pt-8 border-t border-slate-200 text-center">
        <div>
            <p class="font-bold text-slate-600 mb-16">Driver</p>
            <div class="border-b border-slate-400 mx-12 w-48 mx-auto"></div>
            <p class="font-bold mt-2">{{ $driverName }}</p>
        </div>
        <div>
            <p class="font-bold text-slate-600 mb-16">Dispatcher</p>
            <div class="border-b border-slate-400 mx-12 w-48 mx-auto"></div>
            <p class="font-bold mt-2">{{ auth()->user()->name ?? 'Petugas Dispatch' }}</p>
        </div>
    </div>
    
    <div class="text-center text-xs text-slate-400 mt-12">
        Dicetak dari sistem pada {{ now()->translatedFormat('d F Y H:i') }}
    </div>
</div>

</body>
</html>

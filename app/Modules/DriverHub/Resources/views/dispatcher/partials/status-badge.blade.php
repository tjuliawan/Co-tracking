@php
    /** @var string|null $status */
    $map = [
        // Status SPK aktual (Spk::STATUS_*)
        'issued'      => ['Diterbitkan',  'bg-amber-100 text-amber-800 ring-amber-200'],
        'accepted'    => ['Diterima',     'bg-sky-100 text-sky-800 ring-sky-200'],
        'in_progress' => ['Berjalan',     'bg-indigo-100 text-indigo-800 ring-indigo-200'],
        'closed'      => ['Selesai',      'bg-emerald-100 text-emerald-800 ring-emerald-200'],
        'expired'     => ['Kedaluwarsa',  'bg-slate-200 text-slate-700 ring-slate-300'],
        'cancelled'   => ['Dibatalkan',   'bg-rose-100 text-rose-800 ring-rose-200'],

        // Legacy / event-level (kalau masih dipakai di tempat lain)
        'assigned'       => ['Diterbitkan',     'bg-amber-100 text-amber-800 ring-amber-200'],
        'departed'       => ['Berangkat',       'bg-sky-100 text-sky-800 ring-sky-200'],
        'arrived_pabrik' => ['Sampai Pabrik',   'bg-indigo-100 text-indigo-800 ring-indigo-200'],
        'loaded'         => ['Selesai Muat',    'bg-violet-100 text-violet-800 ring-violet-200'],
        'arrived_depo'   => ['Sampai Depo',     'bg-fuchsia-100 text-fuchsia-800 ring-fuchsia-200'],
        'unloaded'       => ['Selesai Bongkar', 'bg-teal-100 text-teal-800 ring-teal-200'],
        'done'           => ['Selesai',         'bg-emerald-100 text-emerald-800 ring-emerald-200'],
    ];
    [$label, $cls] = $map[$status] ?? [$status ?? '—', 'bg-slate-100 text-slate-700 ring-slate-200'];
@endphp
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $cls }}">{{ $label }}</span>

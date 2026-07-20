@php
    /**
     * Badge kecil penanda SPK yang closed via SpkCloseRequest (force-close
     * disetujui dispatcher, "selesai dengan catatan") — beda dari scan-close
     * normal oleh driver. Tidak render apa-apa jika bukan close_type = request.
     *
     * @var \App\Modules\DriverHub\Models\Spk $spk
     * @var string $variant  'light' (default, di atas kartu putih) | 'dark' (di atas hero gradient) | 'compact' (tag kecil, block di bawah teks)
     */
    $variant ??= 'light';
    $reasonTooltip = $spk->closedViaRequest?->drv_reason ?: 'Force-close via request dispatcher';
@endphp
@if ($spk->drv_close_type === \App\Modules\DriverHub\Models\Spk::CLOSE_TYPE_REQUEST)
    @if ($variant === 'compact')
        <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-200"
              title="{{ $reasonTooltip }}">
            Selesai (Catatan)
        </span>
    @else
        <span class="inline-flex items-center gap-1.5 text-xs px-2.5 py-0.5 rounded-full ring-1 ring-inset {{ $variant === 'dark' ? 'bg-amber-500/20 text-amber-100 ring-amber-400/30' : 'bg-amber-100 text-amber-800 ring-amber-200' }}"
              title="{{ $reasonTooltip }}">
            @if ($variant === 'dark')
                <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
            @endif
            Selesai (Catatan)
        </span>
    @endif
@endif

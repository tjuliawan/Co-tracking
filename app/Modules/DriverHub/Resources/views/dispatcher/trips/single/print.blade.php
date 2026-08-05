<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Print SPK - {{ $spk->drv_spk_code }}</title>
    <style>
        /* Base Styling for Print */
        body {
            font-family: Arial, sans-serif;
            color: #1a1a1a;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
            padding: 20px;
            background: #fff;
        }

        h1, h2, h3, h4, h5, p { margin: 0 0 10px 0; }

        /* Layout & Structure */
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 { font-size: 20px; text-transform: uppercase; letter-spacing: 1px; }
        .header h2 { font-size: 16px; font-weight: normal; color: #555; }
        
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        /* Grid / Columns */
        .grid-2 {
            display: flex;
            justify-content: space-between;
        }
        .col { width: 48%; }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
            font-size: 11px;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }

        /* Value Pairs */
        .info-row {
            display: flex;
            margin-bottom: 4px;
        }
        .info-label {
            width: 130px;
            font-weight: bold;
        }
        .info-value {
            flex: 1;
        }

        /* Print Adjustments */
        @media print {
            body { padding: 0; }
            @page { margin: 1cm; size: A4 portrait; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="window.print()">

    <!-- Print Button (Hidden when printing) -->
    <div class="no-print" style="text-align: right; margin-bottom: 20px;">
        <button onclick="window.print()" style="padding: 8px 16px; background: #ea580c; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Cetak Dokumen</button>
        <button onclick="window.close()" style="padding: 8px 16px; background: #64748b; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">Tutup</button>
    </div>

    <!-- HEADER -->
    <div class="header">
        <h1>Laporan Penyelesaian SPK</h1>
        <h2>Sistem Pemantauan CO Tracking - PT. Handal Guna Sarana</h2>
        <p>Tercetak pada: {{ date('d M Y H:i:s') }}</p>
    </div>

    <!-- MAIN INFO -->
    <div class="section grid-2">
        <div class="col">
            <div class="section-title">Informasi Dokumen</div>
            <div class="info-row"><div class="info-label">Kode SPK</div><div class="info-value">: {{ $spk->drv_spk_code }}</div></div>
            <div class="info-row"><div class="info-label">Nomor DN</div><div class="info-value">: {{ $spk->drv_tr_dn_finalcode ?: '-' }}</div></div>
            <div class="info-row"><div class="info-label">Tanggal SPK</div><div class="info-value">: {{ $spk->rec_datecreated ? $spk->rec_datecreated->wib()->format('d M Y') : '-' }}</div></div>
            <div class="info-row"><div class="info-label">Status Akhir</div><div class="info-value">: {{ strtoupper($spk->drv_status) }}</div></div>
        </div>
        <div class="col">
            <div class="section-title">Armada & Rute</div>
            <div class="info-row"><div class="info-label">No. Polisi (Vehicle)</div><div class="info-value">: {{ $spk->drv_vehicle_code ?: '-' }}</div></div>
            <div class="info-row"><div class="info-label">Asal (From)</div><div class="info-value">: {{ $spk->fromLonglat ? $spk->fromLonglat->drv_name : $spk->drv_from_code }}</div></div>
            <div class="info-row"><div class="info-label">Tujuan (Dest)</div><div class="info-value">: {{ $spk->destLonglat ? $spk->destLonglat->drv_name : $spk->drv_dest_code }}</div></div>
            <div class="info-row"><div class="info-label">Kode Rute</div><div class="info-value">: {{ $spk->drv_route_vhcl_code ?: '-' }}</div></div>
        </div>
    </div>

    <!-- DRIVER INFO -->
    <div class="section">
        <div class="section-title">Informasi Pengemudi</div>
        <div class="info-row"><div class="info-label">Nama Driver</div><div class="info-value">: {{ $spk->driver ? $spk->driver->usr_fullname : 'Belum Ditugaskan' }}</div></div>
        <div class="info-row"><div class="info-label">Username (ID)</div><div class="info-value">: {{ $spk->driver ? $spk->driver->usr_loginname : '-' }}</div></div>
    </div>

    <!-- ITEMS (Muatan) -->
    @if($spk->items && $spk->items->count() > 0)
    <div class="section">
        <div class="section-title">Rincian Muatan / Items</div>
        <table>
            <thead>
                <tr>
                    <th width="20%">Kode Produk</th>
                    <th width="40%">Deskripsi Produk</th>
                    <th width="15%">Qty Plan</th>
                    <th width="15%">Tipe DN</th>
                    <th width="10%">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($spk->items as $item)
                <tr>
                    <td>{{ $item->drv_product_code }}</td>
                    <td>{{ $item->drv_product_desc ?: '-' }}</td>
                    <td>{{ number_format($item->drv_qty_plan, 2, ',', '.') }}</td>
                    <td>{{ $item->drv_dntype_code ?: '-' }}</td>
                    <td>{{ $item->drv_note ?: '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <!-- TIMELINE EVENTS -->
    <div class="section">
        <div class="section-title">Log Waktu Aktual (Timeline)</div>
        @if($spk->events->isEmpty())
            <p>Belum ada catatan aktivitas.</p>
        @else
            @php
                $eventLabels = [
                    'scan_open' => 'Mulai dari Pool (Scan Open)',
                    'arrived_pabrik' => 'Sampai di Pabrik Asal',
                    'loaded' => 'Selesai Muat Barang',
                    'arrived_spbu' => 'Singgah di SPBU',
                    'left_spbu' => 'Selesai Isi BBM',
                    'arrived_depo' => 'Sampai di Depo Tujuan',
                    'unloaded' => 'Selesai Bongkar Barang',
                    'scan_close' => 'Kembali ke Pool (Scan Close)',
                ];
            @endphp
            <table>
                <thead>
                    <tr>
                        <th width="25%">Waktu Kejadian</th>
                        <th width="25%">Fase Aktivitas</th>
                        <th width="50%">Catatan Pelaporan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($spk->events as $evt)
                    <tr>
                        <td>{{ $evt->rec_datecreated->wib()->format('d M Y H:i:s') }}</td>
                        <td>{{ $eventLabels[$evt->drv_event] ?? strtoupper($evt->drv_event) }}</td>
                        <td>{{ $evt->drv_note ?: '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            
            <div style="margin-top: 10px; font-size: 11px;">
                <strong>Mulai Perjalanan:</strong> {{ $spk->drv_date_start ? $spk->drv_date_start->wib()->format('d M Y H:i:s') : '-' }} <br/>
                <strong>Selesai Perjalanan:</strong> {{ $spk->drv_date_end ? $spk->drv_date_end->wib()->format('d M Y H:i:s') : '-' }}
            </div>
        @endif
    </div>

    <!-- BBM & DISTANCE -->
    <div class="section">
        <div class="section-title">Rekapitulasi Jarak & BBM</div>
        @php
            $kmStart = (float) ($spk->drv_km_start ?: 0);
            $kmEnd = (float) ($spk->drv_km_end ?: 0);
            $calcDist = $kmEnd > $kmStart ? ($kmEnd - $kmStart) : 0;
            $finalDist = (float) ($spk->drv_total_distance ?: $calcDist);
        @endphp
        <div class="grid-2">
            <div class="col">
                <div class="info-row"><div class="info-label">Odometer Start</div><div class="info-value">: {{ $kmStart > 0 ? $kmStart : '-' }} KM</div></div>
                <div class="info-row"><div class="info-label">Odometer End</div><div class="info-value">: {{ $kmEnd > 0 ? $kmEnd : '-' }} KM</div></div>
                <div class="info-row"><div class="info-label">Total Jarak (Hitung)</div><div class="info-value">: {{ number_format($finalDist, 2, ',', '.') }} KM</div></div>
            </div>
            <div class="col">
                <div class="info-row"><div class="info-label">Total QTY BBM</div><div class="info-value">: {{ number_format((float) $spk->drv_bbm_qty, 2, ',', '.') }} Liter</div></div>
                <div class="info-row"><div class="info-label">Total Rp BBM</div><div class="info-value">: Rp {{ number_format((float) $spk->drv_bbm_total, 0, ',', '.') }}</div></div>
            </div>
        </div>

        @if($spk->bbmLogs && $spk->bbmLogs->count() > 0)
        <table style="margin-top: 10px;">
            <thead>
                <tr>
                    <th width="20%">Waktu Isi</th>
                    <th width="20%">SPBU</th>
                    <th width="20%">Odometer Saat Isi</th>
                    <th width="15%">Liter</th>
                    <th width="25%">Total Biaya (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($spk->bbmLogs as $bbm)
                <tr>
                    <td>{{ $bbm->rec_datecreated->wib()->format('d M Y H:i') }}</td>
                    <td>{{ $bbm->spbu ? $bbm->spbu->drv_namelonglat : $bbm->drv_spbu_code }}</td>
                    <td>{{ $bbm->drv_km_spbu ?: '-' }}</td>
                    <td>{{ number_format((float) $bbm->drv_qty, 2, ',', '.') }}</td>
                    <td>{{ number_format((float) $bbm->drv_total_price, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    <!-- SIGNATURES -->
    <div class="section" style="margin-top: 50px;">
        <table style="border: none;">
            <tr style="border: none;">
                <td style="border: none; text-align: center; width: 33%;">
                    Dibuat Oleh (Dispatcher),<br/><br/><br/><br/><br/>
                    (...........................................)
                </td>
                <td style="border: none; text-align: center; width: 33%;">
                    Diketahui Oleh (Driver),<br/><br/><br/><br/><br/>
                    (...........................................)
                </td>
                <td style="border: none; text-align: center; width: 33%;">
                    Diverifikasi Oleh (Admin),<br/><br/><br/><br/><br/>
                    (...........................................)
                </td>
            </tr>
        </table>
    </div>

</body>
</html>

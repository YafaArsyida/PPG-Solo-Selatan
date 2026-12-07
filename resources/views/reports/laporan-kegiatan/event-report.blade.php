<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kehadiran Kegiatan Generus</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 10mm 16mm;
        }

        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
        }

        .report-kicker {
            color: #4b5563;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .report-title {
            color: #111827;
            font-size: 18px;
            font-weight: bold;
            margin: 3px 0;
        }

        .printed {
            color: #4b5563;
            font-size: 8px;
            text-align: right;
        }

        .printed strong {
            color: #111827;
            font-size: 10px;
        }

        .filters {
            border-collapse: separate;
            border-spacing: 4px;
            margin: 8px -4px;
            width: 100%;
        }

        .filter-cell {
            background-color: #f3f4f6;
            padding: 7px;
            vertical-align: top;
        }

        .filter-label {
            color: #4b5563;
            font-size: 7px;
            font-weight: bold;
        }

        .section-title {
            color: #111827;
            font-size: 11px;
            font-weight: bold;
            margin: 14px 0 6px;
            text-transform: uppercase;
        }

        .records {
            border-collapse: collapse;
            width: 100%;
        }

        .records thead {
            display: table-header-group;
        }

        .records th {
            background-color: #111827;
            border: 1px solid #111827;
            color: #ffffff;
            font-size: 8px;
            padding: 7px 5px;
            text-align: center;
            text-transform: uppercase;
        }

        .records th.text-start {
            text-align: left;
        }

        .records td {
            border: 1px solid #d1d5db;
            padding: 6px 5px;
            text-align: center;
            vertical-align: middle;
        }

        .records td.text-start {
            text-align: left;
        }

        .records .row-alt td {
            background-color: #f9fafb;
        }

        .records tfoot td {
            background-color: #f3f4f6;
            border: 1px solid #9ca3af;
            font-weight: bold;
        }

        .records tfoot .infaq td {
            background-color: #fef3c7;
        }

        .empty {
            color: #4b5563;
            padding: 14px !important;
            text-align: center;
        }

        .page-break {
            page-break-before: always;
        }

        .page-footer {
            bottom: -9mm;
            color: #6b7280;
            font-size: 7px;
            position: fixed;
            right: 0;
            text-align: right;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="page-footer">Laporan Kehadiran Kegiatan Generus</div>

    <table width="100%">
        <tr>
            <td width="70%">
                <div class="report-kicker">LAPORAN KEGIATAN GENERUS</div>
                <div class="report-title">Laporan Kehadiran Kegiatan Generus</div>
                <div>{{ $namaKegiatan }}</div>
            </td>
            <td class="printed" width="30%" valign="top">
                DICETAK<br>
                <strong>{{ $dicetakPada }}</strong>
            </td>
        </tr>
    </table>

    <table class="filters">
        <tr>
            <td class="filter-cell" width="30%">
                <span class="filter-label">KEGIATAN</span><br>
                <strong>{{ $namaKegiatan }}</strong>
            </td>
            <td class="filter-cell" width="20%">
                <span class="filter-label">DESA</span><br>
                <strong>{{ $namaDesa }}</strong>
            </td>
            <td class="filter-cell" width="25%">
                <span class="filter-label">LOKASI</span><br>
                <strong>{{ $lokasi }}</strong>
            </td>
            <td class="filter-cell" width="25%">
                <span class="filter-label">TANGGAL</span><br>
                <strong>{{ $tanggal }}</strong>
            </td>
        </tr>
    </table>

    <div class="section-title">Rekap Kehadiran per Kelompok</div>

    <table class="records">
        <thead>
            <tr>
                <th rowspan="2" width="4%">No.</th>
                <th rowspan="2" class="text-start" width="16%">Kelompok</th>
                <th colspan="3" width="24%">Jumlah Jamaah</th>
                <th colspan="4" width="56%">Kehadiran</th>
            </tr>
            <tr>
                <th width="8%">Putra</th>
                <th width="8%">Putri</th>
                <th width="8%">Jumlah</th>
                <th width="12%">Putra</th>
                <th width="12%">Putri</th>
                <th width="12%">Jumlah</th>
                <th width="12%">%</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $item)
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-start"><strong>{{ $item['kelompok'] }}</strong></td>
                    <td>{{ $item['target_l'] }}</td>
                    <td>{{ $item['target_p'] }}</td>
                    <td><strong>{{ $item['target_total'] }}</strong></td>
                    <td>{{ $item['hadir_l'] }}</td>
                    <td>{{ $item['hadir_p'] }}</td>
                    <td><strong>{{ $item['hadir_total'] }}</strong></td>
                    <td><strong>{{ $item['presentase'] }}%</strong></td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="9">Tidak ada data kelompok pada kegiatan ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if (count($rows))
            <tfoot>
                <tr>
                    <td colspan="2">JUMLAH</td>
                    <td>{{ $grandTotal['target_l'] }}</td>
                    <td>{{ $grandTotal['target_p'] }}</td>
                    <td>{{ $grandTotal['target_total'] }}</td>
                    <td>{{ $grandTotal['hadir_l'] }}</td>
                    <td>{{ $grandTotal['hadir_p'] }}</td>
                    <td>{{ $grandTotal['hadir_total'] }}</td>
                    <td>
                        {{ $grandTotal['target_total'] > 0
                            ? round(($grandTotal['hadir_total'] / $grandTotal['target_total']) * 100)
                            : 0 }}%
                    </td>
                </tr>
                <tr class="infaq">
                    <td colspan="2">INFAQ</td>
                    <td colspan="7">RP {{ number_format($totalInfaq, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="page-break"></div>

    <div class="section-title">Detail Kehadiran Generus</div>

    <table class="records">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th class="text-start" width="30%">Generus</th>
                <th class="text-start" width="22%">Kelompok</th>
                <th width="11%">Status</th>
                <th width="11%">Verifikasi</th>
                <th width="21%">Waktu Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($presensi as $item)
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-start">
                        <strong>{{ $item->ms_generus->nama_generus ?? '-' }}</strong>
                        <span style="color:#6b7280;">
                            ({{ strtoupper($item->ms_generus->jenis_kelamin ?? '-') }})
                        </span>
                    </td>
                    <td class="text-start">
                        Kelompok {{ $item->ms_generus->ms_kelompok->nama_kelompok ?? '-' }}
                    </td>
                    <td>{{ ucfirst($item->status_hadir) }}</td>
                    <td>{{ ucfirst($item->verifikasi ?? '-') }}</td>
                    <td>
                        @if ($item->status_hadir === 'izin' || empty($item->waktu_hadir))
                            Izin
                        @else
                            {{ $item->tanggal_presensi
                                ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($item->tanggal_presensi, 'd F Y')
                                : '-' }}
                            {{ $item->waktu_hadir
                                ? \Carbon\Carbon::parse($item->waktu_hadir)->format('H:i') . ' WIB'
                                : '' }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="6">Belum ada data presensi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

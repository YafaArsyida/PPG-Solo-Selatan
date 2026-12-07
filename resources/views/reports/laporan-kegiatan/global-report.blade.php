<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Global Kehadiran Generus</title>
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

        .empty {
            color: #4b5563;
            padding: 14px !important;
            text-align: center;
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
    <div class="page-footer">Rekap Global Kehadiran Generus</div>

    <table width="100%">
        <tr>
            <td width="70%">
                <div class="report-kicker">LAPORAN KEGIATAN GENERUS</div>
                <div class="report-title">Rekap Global Kehadiran Generus</div>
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
                <span class="filter-label">PERIODE</span><br>
                <strong>{{ $periode }}</strong>
            </td>
        </tr>
    </table>

    <table class="records">
        <thead>
            <tr>
                <th width="5%">No.</th>
                <th class="text-start" width="25%">Kelompok</th>
                <th width="11%">Jumlah Generus</th>
                <th width="9%">Hadir</th>
                <th width="9%">Izin</th>
                <th width="9%">Alfa</th>
                <th width="10.66%">% Hadir</th>
                <th width="10.66%">% Izin</th>
                <th width="10.66%">% Alfa</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $item)
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-start"><strong>{{ $item['kelompok'] }}</strong></td>
                    <td>{{ number_format($item['jumlah']) }}</td>
                    <td>{{ $item['hadir'] }}</td>
                    <td>{{ $item['izin'] }}</td>
                    <td>{{ $item['alfa'] }}</td>
                    <td>{{ $item['p_hadir'] }}%</td>
                    <td>{{ $item['p_izin'] }}%</td>
                    <td>{{ $item['p_alfa'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="9">Tidak ada data kelompok pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
        @if (count($rows))
            <tfoot>
                <tr>
                    <td colspan="2">JUMLAH</td>
                    <td>{{ number_format($grandTotal['jumlah']) }}</td>
                    <td>{{ $grandTotal['hadir'] }}</td>
                    <td>{{ $grandTotal['izin'] }}</td>
                    <td>{{ $grandTotal['alfa'] }}</td>
                    <td>{{ $grandTotal['p_hadir'] }}%</td>
                    <td>{{ $grandTotal['p_izin'] }}%</td>
                    <td>{{ $grandTotal['p_alfa'] }}%</td>
                </tr>
            </tfoot>
        @endif
    </table>
</body>
</html>

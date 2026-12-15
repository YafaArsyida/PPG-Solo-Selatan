<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kehadiran Generus - {{ $kegiatan->nama_kegiatan }}</title>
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

        .header {
            margin-bottom: 14px;
            width: 100%;
        }

        .title {
            font-size: 17px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .meta {
            color: #4b5563;
            font-size: 8px;
            text-align: right;
        }

        .filters {
            color: #4b5563;
            margin-bottom: 10px;
        }

        .summary {
            color: #4b5563;
            margin-bottom: 8px;
        }

        .summary strong {
            color: #111827;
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
            padding: 7px 5px;
            text-align: center;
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

        .empty {
            color: #4b5563;
            padding: 14px !important;
        }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="title">Daftar Kehadiran Generus</div>
                <strong>{{ $kegiatan->nama_kegiatan }}</strong>
                <div>
                    {{ $kegiatan->tanggal
                        ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($kegiatan->tanggal, 'd F Y')
                        : '-' }}
                </div>
            </td>
            <td class="meta" valign="top">
                DICETAK<br>
                <strong>{{ $dicetakPada }}</strong>
            </td>
        </tr>
    </table>

    <div class="summary">
        Total: <strong>{{ $summary['total'] }}</strong> |
        Hadir: <strong>{{ $summary['hadir'] }}</strong> |
        Izin: <strong>{{ $summary['izin'] }}</strong> |
        Alfa: <strong>{{ $summary['alfa'] }}</strong>
    </div>

    @if($search || $gender || $namaKelompokFilter || ($status ?? null))
        <div class="filters">
            Filter:
            {{ $search ? 'Nama: ' . $search : '' }}
            {{ $gender ? ' | Gender: ' . ucfirst($gender) : '' }}
            {{ $namaKelompokFilter ? ' | Kelompok: ' . $namaKelompokFilter : '' }}
            {{ ($status ?? null) ? ' | Status: ' . ucfirst($status) : '' }}
        </div>
    @endif

    <table class="records">
        <thead>
            <tr>
                <th width="6%">No.</th>
                <th width="29%">Generus</th>
                <th width="20%">Kelompok</th>
                <th width="12%">Status</th>
                <th width="12%">Verifikasi</th>
                <th width="21%">Waktu Hadir</th>
            </tr>
        </thead>
        <tbody>
            @forelse($generus as $item)
                @php
                    $attendance = $item->presensi_kegiatan_generus->first();
                    $statusHadir = $attendance->status_hadir ?? 'alfa';
                @endphp
                <tr class="{{ $loop->even ? 'row-alt' : '' }}">
                    <td>{{ $loop->iteration }}</td>
                    <td class="text-start">
                        <strong>{{ $item->nama_generus }}</strong>
                        ({{ strtoupper($item->jenis_kelamin ?? '-') }})
                    </td>
                    <td class="text-start">Kelompok {{ $item->ms_kelompok->nama_kelompok ?? '-' }}</td>
                    <td>{{ ucfirst($statusHadir) }}</td>
                    <td>{{ ucfirst($attendance->verifikasi ?? '-') }}</td>
                    <td>
                        @if(!$attendance)
                            Alfa
                        @elseif($statusHadir === 'izin')
                            Izin
                        @elseif($attendance->waktu_hadir)
                            {{ $attendance->tanggal_presensi
                                ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($attendance->tanggal_presensi, 'd F Y')
                                : '-' }}
                            {{ \Carbon\Carbon::parse($attendance->waktu_hadir)->format('H:i') }} WIB
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="6">Belum ada generus yang sesuai dengan kegiatan dan filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

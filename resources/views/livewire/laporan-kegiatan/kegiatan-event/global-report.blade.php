<div wire:ignore.self class="offcanvas offcanvas-top border-0" id="offcanvasLaporanEventGlobal"
    aria-labelledby="offcanvasLaporanEventGlobalLabel" style="min-height:100vh; background:#f8fafc;">
    {{-- HEADER --}}
    <div class="offcanvas-header border-bottom bg-white px-4 py-3 shadow-sm">
        <div class="d-flex align-items-center gap-3">
            <div class="avatar-sm">
                <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-18">
                    <i class="ri-file-chart-line">
                    </i>
                </div>
            </div>
            <div>
                <h5 class="fw-bold mb-1">
                    {{ $kegiatan->nama_kegiatan ?? '-' }}
                </h5>
                <small class="text-muted">
                    Rekap global kehadiran, izin, dan alfa per kelompok
                </small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @if($kegiatan)
            <a href="{{ route('operasional.laporan-kegiatan.cetak-global', ['kegiatan' => $kegiatan->getKey(), 'start' => $startDate, 'end' => $endDate]) }}"
                target="_blank" class="btn btn-danger rounded-pill px-3">
                <i class="ri-printer-line me-1"></i>
                Cetak PDF
            </a>
            @endif
            <button type="button" class="btn btn-light btn-icon rounded-circle shadow-none" data-bs-dismiss="offcanvas">
                <i class="ri-close-line fs-18">
                </i>
            </button>
        </div>
    </div>
    {{-- BODY --}}
    <div class="offcanvas-body">
        @if($kegiatan)
        <div class="row g-4">
            <div class="col-xxl-12 col-lg-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body">
                        <div class="text-center mb-2">
                            <h5 class="fw-bold mb-1 text-uppercase">
                                {{ $kegiatan->nama_kegiatan }}
                            </h5>
                            <small class="text-muted">
                                {{ $kegiatan->lokasi_final['tempat'] ?? '-' }} {{-- {{ $kegiatan->alamat
                                }} --}}
                            </small>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-nowrap text-center align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-uppercase fw-bold">
                                        <th style="width: 60px">No</th>
                                        <th class="text-start">Kelompok</th>
                                        <th style="min-width: 120px">Jumlah Generus</th>
                                        <th style="min-width: 90px">Hadir</th>
                                        <th style="min-width: 90px">Izin</th>
                                        <th style="min-width: 90px">Alfa</th>
                                        <th style="min-width: 90px">% Hadir</th>
                                        <th style="min-width: 90px">% Izin</th>
                                        <th style="min-width: 90px">% Alfa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($laporanRows as $row)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="text-start">
                                            <div class="fw-bold text-uppercase">
                                                {{ $row['kelompok'] }}
                                            </div>
                                        </td>
                                        <td class="fw-bold">
                                            {{ number_format($row['jumlah']) }}
                                        </td>
                                        <td class="fw-bold">
                                            {{ $row['hadir'] }}
                                        </td>
                                        <td class="fw-bold">
                                            {{ $row['izin'] }}
                                        </td>
                                        <td class="fw-bold">
                                            {{ $row['alfa'] }}
                                        </td>
                                        <td class="fw-semibold">
                                            {{ $row['p_hadir'] }}%
                                        </td>
                                        <td class="fw-semibold">
                                            {{ $row['p_izin'] }}%
                                        </td>
                                        <td class="fw-semibold">
                                            {{ $row['p_alfa'] }}%
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="avatar-md mb-3">
                                                    <div class="avatar-title rounded-circle bg-light text-muted fs-24">
                                                        <i class="ri-inbox-archive-line"></i>
                                                    </div>
                                                </div>
                                                <h6 class="fw-semibold mb-1">
                                                    Tidak ada data kelompok
                                                </h6>
                                                <p class="text-muted mb-0 fs-13">
                                                    Data rekap akan tampil di sini pada periode ini
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                @if(count($laporanRows))
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td colspan="2" class="text-center">
                                            JUMLAH
                                        </td>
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
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>

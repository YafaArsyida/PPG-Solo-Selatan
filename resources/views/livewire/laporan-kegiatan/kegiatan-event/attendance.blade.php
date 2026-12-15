<div class="card border-0 shadow-sm rounded-4 overflow-hidden">
    {{-- HEADER --}}
    <div class="card-header border-0 p-4">
        <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3">
            {{-- TITLE --}}
            <div class="d-flex align-items-center gap-3">
                <div class="avatar-sm">
                    <div class="avatar-title bg-primary-subtle text-primary rounded-circle fs-18">
                        <i class="ri-team-line">
                        </i>
                    </div>
                </div>
                <div>
                    <h5 class="fw-bold mb-1">
                        Kehadiran Generus
                    </h5>
                    <small class="text-muted">
                        Monitoring data hadir, izin, dan verifikasi peserta kegiatan
                    </small>
                </div>
            </div>
            {{-- ACTION --}}
            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill">
                    Hadir: {{ $summary['hadir'] }}
                </span>
                <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">
                    Izin: {{ $summary['izin'] }}
                </span>
                <span class="badge bg-warning-subtle text-warning px-3 py-2 rounded-pill">
                    Alfa: {{ $summary['alfa'] }}
                </span>
                <span class="badge bg-light text-dark px-3 py-2 rounded-pill">
                    Total: {{ $summary['total'] }}
                </span>
                @if($ms_kegiatan_generus_id)
                <a href="{{ route('operasional.laporan-kegiatan.cetak-kehadiran-event', [
                    'kegiatan' => $ms_kegiatan_generus_id,
                    'search' => $search,
                    'gender' => $gender,
                    'ms_kelompok_id' => $ms_kelompok_id,
                    'status' => $status,
                ]) }}" target="_blank" class="btn btn-danger rounded-pill px-4">
                    <i class="ri-file-pdf-line me-1"></i>
                    Cetak PDF
                </a>
                @endif
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#attendanceEvent">
                    <i class="ri-database-2-line me-1 text-secondary"></i>
                    Export Data
                </button>
            </div>
        </div>
    </div>
    {{-- FILTER --}}
    <div class="card-body border-top bg-light-subtle">
        <div class="row g-3 align-items-end">
            {{-- SEARCH --}}
            <div class="col-xxl-4 col-lg-4">
                <label class="form-label fw-semibold">
                    Cari Nama Generus
                </label>
                <div class="search-box">
                    <input type="text" class="form-control rounded-3" wire:model.debounce.400ms="search"
                        placeholder="Ketik nama generus...">
                    <i class="ri-search-line search-icon">
                    </i>
                </div>
            </div>
            {{-- KELOMPOK --}}
            <div class="col-xxl-3 col-lg-3 col-sm-6">
                <label class="form-label fw-semibold">
                    Kelompok
                </label>
                <select class="form-select rounded-3" wire:model="ms_kelompok_id" {{ !$ms_desa_id ? 'disabled' : '' }}>
                    <option value="">
                        Semua Kelompok
                    </option>
                    @foreach($listKelompok as $k)
                    <option value="{{ $k->ms_kelompok_id }}">
                        Kelompok {{ $k->nama_kelompok }}
                    </option>
                    @endforeach
                </select>
            </div>
            {{-- GENDER --}}
            <div class="col-xxl-2 col-lg-2 col-sm-6">
                <label class="form-label fw-semibold">
                    Gender
                </label>
                <select class="form-select rounded-3" wire:model="gender">
                    <option value="">
                        Semua Generus
                    </option>
                    <option value="laki-laki">
                        Laki-laki
                    </option>
                    <option value="perempuan">
                        Perempuan
                    </option>
                </select>
            </div>
            {{-- STATUS --}}
            <div class="col-xxl-3 col-lg-3 col-sm-6">
                <label class="form-label fw-semibold">
                    Status
                </label>
                <select class="form-select rounded-3" wire:model="status">
                    <option value="">
                        Semua Status
                    </option>
                    <option value="alfa">
                        Alfa Saja (Target Belum Hadir)
                    </option>
                </select>
            </div>
        </div>
    </div>
    {{-- TABLE --}}
    <div class="card-body pt-0">
        <div class="table-responsive">
            <table id="Attendance" class="table align-middle table-hover mb-0">
                <thead class="table-light">
                    <tr class="text-uppercase fw-semibold">
                        <th style="width:70px;">#</th>
                        <th>Generus</th>
                        <th>Kelompok</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Verifikasi</th>
                        <th>
                            Waktu Hadir
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($presensi as $i => $row)
                    <tr>
                        @php
                            $attendance = $row->presensi_kegiatan_generus->first();
                            $statusHadir = $attendance->status_hadir ?? 'alfa';
                        @endphp
                        {{-- NO --}}
                        <td class="text-muted fw-semibold">
                            {{ $presensi->firstItem() + $i }}
                        </td>
                        {{-- NAMA --}}
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="avatar-xs flex-shrink-0">
                                    <div class="avatar-title 
                                        {{ $row->jenis_kelamin == 'perempuan'
                                        ? 'bg-danger-subtle text-danger'
                                        : 'bg-primary-subtle text-primary' 
                                        }} 
                                        rounded-circle fw-semibold">
                                        {{ strtoupper(substr($row->nama_generus, 0, 1)) }}
                                    </div>
                                </div>
                                <div>
                                    <div class="fw-semibold">
                                        {{ $row->nama_generus }}
                                    </div>
                                    <small class="text-muted">
                                        {{ strtoupper($row->jenis_kelamin) }}
                                    </small>
                                </div>
                            </div>
                        </td>
                        {{-- KELOMPOK --}}
                        <td>
                            <div class="fw-semibold">
                                Kelompok {{ $row->ms_kelompok->nama_kelompok ?? '-' }}
                            </div>
                        </td>
                        {{-- STATUS --}}
                        <td>
                            @php $statusClass = match($statusHadir) { 'hadir' => 'primary',
                            'izin' => 'danger', default => 'danger' }; @endphp
                            <div class="text-{{ $statusClass }} fw-semibold text-center">
                                {{ ucfirst($statusHadir) }}
                            </div>
                        </td>
                        {{-- VERIFIKASI --}}
                        <td class="text-center">
                            {{ ucfirst($attendance->verifikasi ?? '-') }}
                        </td>
                        {{-- WAKTU --}}
                        <td> 
                            @if(!$attendance)
                                <div class="fw-semibold text-dark">Alfa</div>
                            @elseif($statusHadir === 'izin' || empty($attendance->waktu_hadir))
                                <div class="fw-semibold text-dark">Izin</div> 
                            @else 
                                <div class="fw-semibold text-dark"> 
                                    {{ $attendance->tanggal_presensi ? \App\Http\Controllers\HelperController::formatTanggalIndonesia($attendance->tanggal_presensi, 'd F Y') : '-' }}
                                </div>
                                <small class="text-muted"> {{ \Carbon\Carbon::parse($attendance->waktu_hadir)->format('H:i') }} WIB </small>
                            @endif 
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="d-flex flex-column align-items-center">
                                <div class="avatar-md mb-3">
                                    <div class="avatar-title rounded-circle bg-light text-muted fs-24">
                                        <i class="ri-inbox-archive-line">
                                        </i>
                                    </div>
                                </div>
                                <h6 class="fw-semibold mb-1">
                                    Belum Ada Data Generus
                                </h6>
                                <p class="text-muted mb-0 fs-13">
                                    Belum ada generus yang sesuai dengan kegiatan dan filter
                                </p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{-- PAGINATION --}}
    <div class="card-footer bg-white border-top py-3">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted fs-13">
                Menampilkan
                <span class="fw-semibold">
                    {{ $presensi->firstItem() ?? 0 }}
                </span>
                -
                <span class="fw-semibold">
                    {{ $presensi->lastItem() ?? 0 }}
                </span>
                dari
                <span class="fw-semibold">
                    {{ $presensi->total() }}
                </span>
                data generus
            </div>
            <div>
                {{ $presensi->links() }}
            </div>
        </div>
    </div>
</div>
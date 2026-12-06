
<div class="flex-grow-1">
    <div class="d-flex align-items-center gap-3">
        <div class="avatar-md flex-shrink-0">
            <div class="avatar-title bg-primary-subtle text-primary rounded-3 fs-3">
                <i class="ri-government-line"></i>
            </div>
        </div>

        <div>
            <h5 class="fw-bold mb-1">{{ $heading }}</h5>

            @if ($desa)
                <p class="text-muted mb-0">
                    Desa {{ $desa->nama_desa }}
                </p>
            @else
                <p class="text-muted mb-0">
                    Pilih desa untuk melihat data generasi penerus.
                </p>
            @endif
        </div>
    </div>
</div>

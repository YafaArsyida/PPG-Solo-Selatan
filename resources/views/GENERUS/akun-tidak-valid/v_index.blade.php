@extends('GENERUS.v_template')

@section('title', 'Akun Tidak Valid')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center p-4 p-md-5">
                <div class="avatar-lg mx-auto mb-3">
                    <div class="avatar-title bg-warning-subtle text-warning rounded-circle">
                        <i class="ri-user-unfollow-line fs-2"></i>
                    </div>
                </div>
                <h5 class="fw-bold mb-2">Akun belum terhubung</h5>
                <p class="text-muted fs-13 mb-4">
                    Akun Generus Anda belum terhubung dengan data Generus. Portal belum dapat menampilkan
                    data presensi. Silakan hubungi pengurus atau admin untuk memperbaiki data akun.
                </p>

                <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-pill px-3 w-100">
                            <i class="ri-logout-box-r-line me-1"></i>Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="alert alert-light border rounded-4 mt-3 mb-0 fs-13">
            <i class="ri-information-line me-1"></i>
            Jangan berikan kata sandi Anda kepada siapa pun, termasuk yang mengaku sebagai admin.
        </div>
    </div>
</div>
@endsection

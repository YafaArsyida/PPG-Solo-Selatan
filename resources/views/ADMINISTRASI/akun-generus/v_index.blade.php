@extends('template_machine.v_template')
@section('content')
<div class="page-content">
    <div class="container-fluid" style="max-width: 100%">
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-md flex-shrink-0">
                                <div class="avatar-title bg-primary-subtle text-primary rounded-circle">
                                    <i class="ri-shield-user-line fs-22"></i>
                                </div>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-1">Manajemen Akun Generus</h4>
                                <p class="text-muted mb-0">
                                    Kelola username, password, dan status akun Generus untuk portal TemanGenerus.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-xxl-12">
                @livewire('administrasi.akun-generus.index')
            </div>
        </div>
    </div>
</div>
@endsection

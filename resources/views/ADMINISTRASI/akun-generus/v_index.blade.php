@extends('template_machine.v_template')
@section('content')
<div class="page-content">
    <div class="container-fluid" style="max-width: 100%">
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-4">

                            @livewire('parameter.informasi-desa', [
                                'heading' => 'Akun Generasi Penerus'
                            ])

                            <div class="flex-shrink-0">
                                @livewire('parameter.desa')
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

        @livewire('administrasi.akun-generus.create')
        @livewire('administrasi.akun-generus.reset-password')
        @livewire('administrasi.akun-generus.detail')
    </div>
</div>
@endsection

@extends('template_machine.v_template')
@section('content')
<script src="{{ asset('assets/js/qrcode.min.js') }}?v=1.0.0" data-qr-kegiatan-library="1"></script>
<div class="page-content">
    <div class="container-fluid" style="max-width: 100%">
        <!-- start page title -->         
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-4">

                            @livewire('parameter.informasi-desa', [
                                'heading' => 'Kegiatan Generus'
                            ])

                            <div class="flex-shrink-0">
                                @livewire('parameter.desa')
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- end page title -->
        <div class="row">
            <div class="col-xxl-12">
                @livewire('administrasi.kegiatan-generus.index')
                @livewire('administrasi.kegiatan-generus.detail')
                @livewire('administrasi.kegiatan-generus.edit')
                @livewire('administrasi.kegiatan-generus.create')
                @livewire('administrasi.kegiatan-generus.delete')
            </div>
        </div>
    </div>
</div>
@endsection

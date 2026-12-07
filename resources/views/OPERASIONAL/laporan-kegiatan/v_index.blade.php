@extends('template_machine.v_template')
@section('content')
<div class="page-content">
    <div class="container-fluid">
    
        <!-- start page title -->         
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-body p-3 p-lg-4">
                        <div class="d-flex flex-column flex-xl-row align-items-xl-center justify-content-between gap-4">

                            @livewire('parameter.informasi-desa', [
                                'heading' => 'Laporan Kegiatan Generus'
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
            <div class="row-xxl-12">
                @livewire('laporan-kegiatan.index')

                @livewire('laporan-kegiatan.kegiatan-event.report')

                @livewire('laporan-kegiatan.kegiatan-event.global-report')

                @livewire('laporan-kegiatan.kegiatan-rutin.report')

                @livewire('laporan-kegiatan.kegiatan-khusus.report')


                @livewire('laporan-kegiatan.status')

                @livewire('administrasi.kegiatan-generus.create')
                @livewire('administrasi.kegiatan-generus.detail')

                @livewire('infaq.index')
            </div>
        </div>
    
    </div>
</div>

@endsection
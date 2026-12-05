@extends('template_machine.v_template')
@section('content')
<div class="page-content">
    <div class="container-fluid" style="max-width: 100%">
        <!-- start page title -->
        <div class="row">
            <div class="col-12">
                <div class="page-title-box d-sm-flex align-items-center justify-content-between gap-2">
                    <div>
                        <h4 class="mb-sm-0">Manajemen Kegiatan Generus</h4>

                        <ol class="breadcrumb m-0 mt-1">
                            <li class="breadcrumb-item"><a href="javascript: void(0);">Administrasi</a></li>
                            <li class="breadcrumb-item active">Manajemen Kegiatan Generus</li>
                        </ol>
                    </div>

                    @livewire('parameter.desa')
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

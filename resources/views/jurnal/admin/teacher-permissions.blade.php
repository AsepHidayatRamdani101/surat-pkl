@extends('adminlte::page')

@section('title', 'Izin Input Nilai Jurnal')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Izin Input Nilai Jurnal</h1>
            <small class="text-muted">Pilih guru yang diperbolehkan menginput, memfinalisasi, dan menyetujui nilai jurnal.</small>
        </div>
        <a href="{{ route('jurnal.index') }}" class="btn btn-outline-secondary mt-2 mt-md-0">
            <i class="fas fa-arrow-left mr-1"></i>Kembali
        </a>
    </div>
@endsection

@section('content')
<div class="container-fluid pt-3">
    @include('jurnal.partials.alerts')

    <form method="POST" action="{{ route('jurnal.teacher-permissions.update') }}">
        @csrf
        @method('PUT')
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
                <div class="row align-items-center">
                    <div class="col-md-7 mb-2 mb-md-0">
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search"></i></span></div>
                            <input type="search" id="teacherSearch" class="form-control" placeholder="Cari nama, NIP, atau jabatan...">
                        </div>
                    </div>
                    <div class="col-md-5 text-md-right">
                        <span class="badge badge-primary px-3 py-2" id="selectedCount">0 guru dipilih</span>
                        <button type="button" class="btn btn-sm btn-outline-primary ml-2" id="selectAll">Pilih semua</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary ml-1" id="clearAll">Kosongkan</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th style="width:70px" class="text-center">Izin</th><th>Nama Guru</th><th>NIP</th><th>Jabatan</th><th>Status</th></tr></thead>
                        <tbody id="teacherRows">
                        @forelse($teachers as $teacher)
                            <tr class="teacher-row" data-search="{{ strtolower($teacher->nama_pembimbing . ' ' . $teacher->nip_pembimbing . ' ' . $teacher->jabatan_pembimbing) }}">
                                <td class="text-center">
                                    <div class="custom-control custom-switch d-inline-block">
                                        <input type="checkbox" class="custom-control-input teacher-permission" name="pembimbing_ids[]"
                                            value="{{ $teacher->id }}" id="teacher{{ $teacher->id }}" @checked($teacher->boleh_input_jurnal)>
                                        <label class="custom-control-label" for="teacher{{ $teacher->id }}"></label>
                                    </div>
                                </td>
                                <td class="font-weight-bold">{{ $teacher->nama_pembimbing }}</td>
                                <td>{{ $teacher->nip_pembimbing ?: '-' }}</td>
                                <td>{{ $teacher->jabatan_pembimbing ?: '-' }}</td>
                                <td class="permission-status">
                                    <span class="badge badge-{{ $teacher->boleh_input_jurnal ? 'success' : 'secondary' }}">
                                        {{ $teacher->boleh_input_jurnal ? 'Diizinkan' : 'Tidak diizinkan' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data guru.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center">
                <small class="text-muted">Perubahan berlaku segera setelah disimpan.</small>
                <button class="btn btn-primary"><i class="fas fa-save mr-1"></i>Simpan Izin Guru</button>
            </div>
        </div>
    </form>
</div>
@endsection

@section('js')
<script>
    $(function () {
        function refreshPermissionState() {
            const count = $('.teacher-permission:checked').length;
            $('#selectedCount').text(count + ' guru dipilih');
            $('.teacher-permission').each(function () {
                const allowed = $(this).is(':checked');
                $(this).closest('tr').find('.permission-status').html(
                    '<span class="badge badge-' + (allowed ? 'success' : 'secondary') + '">' +
                    (allowed ? 'Diizinkan' : 'Tidak diizinkan') + '</span>'
                );
            });
        }

        $('#teacherSearch').on('input', function () {
            const keyword = $(this).val().toLowerCase().trim();
            $('.teacher-row').each(function () {
                $(this).toggle($(this).data('search').indexOf(keyword) !== -1);
            });
        });
        $('#selectAll').on('click', function () {
            $('.teacher-row:visible .teacher-permission').prop('checked', true);
            refreshPermissionState();
        });
        $('#clearAll').on('click', function () {
            $('.teacher-row:visible .teacher-permission').prop('checked', false);
            refreshPermissionState();
        });
        $('.teacher-permission').on('change', refreshPermissionState);
        refreshPermissionState();
    });
</script>
@endsection

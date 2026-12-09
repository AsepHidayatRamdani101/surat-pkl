@extends('adminlte::page')

@section('title', 'Siswa Siap Dijadwalkan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div><h1 class="m-0">Siswa Siap Disidangkan</h1><small class="text-muted">Referensi kesiapan sebelum Generate Jadwal Sidang · {{ $period->nama }}</small></div>
        <a href="{{ route('sidang.jadwal') }}" class="btn btn-primary btn-sm mt-2 mt-md-0"><i class="fas fa-calendar-alt mr-1"></i>Jadwal Sidang</a>
    </div>
@endsection

@section('content')
    <style>
        .ready-card { border: 0; border-radius: .75rem; box-shadow: 0 .15rem .8rem rgba(0,0,0,.07); }
        #readyStudentsTable th { white-space: nowrap; font-size: .76rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; }
        #readyStudentsTable td { vertical-align: middle; }
    </style>
    <div class="container-fluid pt-3">
        <div class="row mb-3">
            <div class="col-md-4 mb-2 mb-md-0"><div class="card ready-card border-left-primary"><div class="card-body py-3"><small class="text-muted">Total siswa</small><div class="h4 mb-0">{{ $rows->count() }}</div></div></div></div>
            <div class="col-md-4 mb-2 mb-md-0"><div class="card ready-card border-left-success"><div class="card-body py-3"><small class="text-muted">Siap digenerate</small><div class="h4 mb-0 text-success">{{ $rows->where('siap', true)->count() }}</div></div></div></div>
            <div class="col-md-4"><div class="card ready-card border-left-warning"><div class="card-body py-3"><small class="text-muted">Belum siap</small><div class="h4 mb-0 text-warning">{{ $rows->where('siap', false)->count() }}</div></div></div></div>
        </div>
        <div class="card ready-card">
            <div class="card-header bg-white py-3"><i class="fas fa-info-circle text-info mr-1"></i>Siswa dinyatakan siap jika checklist bimbingan 12 item lengkap, jurnal September–November sudah final dan lengkap, serta sudah memiliki guru pembimbing.</div>
            <div class="card-body"><div class="table-responsive"><table id="readyStudentsTable" class="table table-striped table-hover w-100"><thead><tr><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Pembimbing</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>@foreach($rows as $row)<tr><td class="font-weight-bold">{{ $row['siswa']->nama_siswa }}</td><td>{{ $row['siswa']->nis }}</td><td>{{ $row['siswa']->kelas->nama_kelas ?? '-' }}</td><td>{{ $row['siswa']->kelompokBimbingan->first()?->pembimbing->nama_pembimbing ?? $row['siswa']->pembimbingBimbingan->first()?->nama_pembimbing ?? '-' }}</td><td data-order="{{ $row['siap'] ? 1 : 0 }}"><span class="badge badge-{{ $row['siap'] ? 'success' : 'warning' }} px-2 py-1">{{ $row['siap'] ? 'Siap digenerate' : 'Belum siap' }}</span></td><td class="{{ $row['siap'] ? 'text-success' : 'text-muted' }}">{{ $row['alasan'] }}</td></tr>@endforeach</tbody></table></div></div>
        </div>
    </div>
@endsection

@section('plugins.Datatables', true)
@section('js')
<script>$(function(){ $('#readyStudentsTable').DataTable({ responsive:true, autoWidth:false, pageLength:25, order:[[4,'desc'],[0,'asc']], language:{url:'//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json'} }); });</script>
@endsection

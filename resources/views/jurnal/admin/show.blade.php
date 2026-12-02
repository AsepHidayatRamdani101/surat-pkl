@extends('adminlte::page')

@section('title', 'Detail Nilai Jurnal')
@section('content_header')
    <div><h1 class="m-0">Detail Nilai Jurnal</h1><small class="text-muted">{{ $siswa->nama_siswa }} · {{ $siswa->nis }} · {{ $siswa->kelas->nama_kelas ?? '-' }}</small></div>
@endsection

@section('content')
<style>
    .admin-jurnal-card { border: 0; border-radius: .65rem; box-shadow: 0 .15rem .75rem rgba(0,0,0,.07); }
    .admin-jurnal-card .card-header { border-radius: .65rem .65rem 0 0; }
    .admin-jurnal-card .table th { border-top: 0; color: #6c757d; font-size: .78rem; text-transform: uppercase; }
    .admin-jurnal-card .table td { vertical-align: middle; }
</style>
<div class="container-fluid pt-3">
    @include('jurnal.partials.alerts')
    <form method="GET" class="card admin-jurnal-card mb-3"><div class="card-body py-3 d-flex align-items-center flex-wrap"><label class="font-weight-bold mr-3 mb-2 mb-md-0">Bulan penilaian</label><select name="bulan" class="form-control" style="max-width:220px" onchange="this.form.submit()">@foreach([9=>'September',10=>'Oktober',11=>'November'] as $m=>$label)<option value="{{ $m }}" @selected($month === $m)>{{ $label }} 2026</option>@endforeach</select></div></form>
    @foreach(['kompetensi'=>['title'=>'Penilaian Kompetensi','color'=>'primary','icon'=>'fa-tools'],'sikap'=>['title'=>'Penilaian Sikap','color'=>'success','icon'=>'fa-user-check']] as $jenis=>$config)
        <div class="card admin-jurnal-card mb-4"><div class="card-header bg-{{ $config['color'] }} text-white"><h5 class="mb-0"><i class="fas {{ $config['icon'] }} mr-2"></i>{{ $config['title'] }}</h5></div><div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th style="width:60px">No.</th><th>Aspek Penilaian</th><th class="text-center" style="width:130px">Nilai</th><th style="width:120px">Status</th></tr></thead><tbody>@forelse($aspects->where('jenis',$jenis) as $aspect)@php($score=$aspectScores->get($aspect->id))<tr><td>{{ $loop->iteration }}</td><td>{{ $aspect->nama_aspek }}</td><td class="text-center font-weight-bold">{{ $score?->nilai ?? '-' }}</td><td>{{ ucfirst($score?->status ?? 'belum diisi') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">Aspek belum tersedia.</td></tr>@endforelse</tbody></table></div></div>
    @endforeach
    @if($aspectScores->contains('status','final'))
        <div class="card admin-jurnal-card mb-4"><div class="card-body"><h5 class="text-warning"><i class="fas fa-unlock-alt mr-2"></i>Prosedur Koreksi</h5><form method="POST" action="{{ route('jurnal.unlock', $siswa) }}">@csrf<input type="hidden" name="bulan" value="{{ $month }}"><div class="form-group"><label>Alasan membuka nilai final</label><textarea name="alasan" class="form-control" rows="3" required></textarea></div><button class="btn btn-warning"><i class="fas fa-unlock mr-1"></i>Buka Kunci Bulan Ini</button></form></div></div>
    @endif
</div>
@endsection

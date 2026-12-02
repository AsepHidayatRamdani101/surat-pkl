@extends('adminlte::page')

@section('title', 'Nilai Jurnal PKL')
@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div><h1 class="m-0">Nilai Jurnal PKL</h1><small class="text-muted">{{ $siswa->nama_siswa }} · {{ $siswa->kelas->nama_kelas ?? '-' }}</small></div>
        <span class="badge badge-primary px-3 py-2 mt-2 mt-md-0">{{ [9=>'September',10=>'Oktober',11=>'November'][$month] }} 2026</span>
    </div>
@endsection

@section('content')
<style>
    .student-jurnal-card { border: 0; border-radius: .65rem; box-shadow: 0 .15rem .75rem rgba(0,0,0,.07); }
    .student-jurnal-card .card-header { border-radius: .65rem .65rem 0 0; }
    .student-jurnal-card .table th { border-top: 0; color: #6c757d; font-size: .78rem; text-transform: uppercase; }
    .student-jurnal-card .table td { vertical-align: middle; }
</style>
<div class="container-fluid pt-3">
    <form method="GET" class="card student-jurnal-card mb-3"><div class="card-body py-3 d-flex align-items-center flex-wrap"><label class="font-weight-bold mr-3 mb-2 mb-md-0">Bulan</label><select name="bulan" class="form-control" style="max-width:220px" onchange="this.form.submit()">@foreach([9=>'September',10=>'Oktober',11=>'November'] as $m=>$label)<option value="{{ $m }}" @selected($month === $m)>{{ $label }} 2026</option>@endforeach</select></div></form>
    @foreach(['kompetensi'=>['title'=>'Penilaian Kompetensi','color'=>'primary','icon'=>'fa-tools'],'sikap'=>['title'=>'Penilaian Sikap','color'=>'success','icon'=>'fa-user-check']] as $jenis=>$config)
        <div class="card student-jurnal-card mb-4"><div class="card-header bg-{{ $config['color'] }} text-white"><h5 class="mb-0"><i class="fas {{ $config['icon'] }} mr-2"></i>{{ $config['title'] }}</h5></div><div class="table-responsive"><table class="table table-striped mb-0"><thead><tr><th style="width:60px">No.</th><th>Aspek Penilaian</th><th class="text-center" style="width:150px">Nilai</th><th style="width:120px">Status</th></tr></thead><tbody>@forelse($aspects->where('jenis',$jenis) as $aspect)@php($score=$aspectScores->get($aspect->id)) @php($pending=data_get($submission?->data, 'aspek.'.$aspect->id, []))<tr><td>{{ $loop->iteration }}</td><td>{{ $aspect->nama_aspek }}</td><td class="text-center font-weight-bold">{{ $pending['nilai'] ?? $score?->nilai ?? '-' }}</td><td>{{ $submission?->status === 'pending' ? 'Menunggu approval' : ucfirst($score?->status ?? 'belum diisi') }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted py-4">Aspek belum tersedia.</td></tr>@endforelse</tbody></table></div></div>
    @endforeach
    <div class="card student-jurnal-card mb-4"><div class="card-header bg-info text-white"><h5 class="mb-0"><i class="fas fa-edit mr-2"></i>Masukkan Nilai Jurnal Bulanan</h5></div><div class="card-body"><p class="text-muted">Nilai yang dikirim tersimpan sementara dan belum masuk pengolahan nilai sampai disetujui guru pembimbing.</p><form method="POST" action="{{ route('jurnal.student.submit') }}">@csrf<input type="hidden" name="bulan" value="{{ $month }}"><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Aspek</th><th style="width:180px">Nilai (0–100)</th></tr></thead><tbody>@foreach($aspects as $aspect)@php($score=$aspectScores->get($aspect->id)) @php($pending=data_get($submission?->data, 'aspek.'.$aspect->id, []))<tr><td>{{ $aspect->nama_aspek }}</td><td><input type="number" name="aspek[{{ $aspect->id }}]" min="0" max="100" step="0.01" class="form-control" value="{{ old('aspek.'.$aspect->id, $pending['nilai'] ?? ($score?->status === 'final' ? $score->nilai : null)) }}" @disabled($score?->status === 'final' || $submission?->status === 'approved')></td></tr>@endforeach</tbody></table></div><div class="d-flex justify-content-end"><button class="btn btn-info" @disabled($submission?->status === 'approved')><i class="fas fa-paper-plane mr-1"></i>{{ $submission?->status === 'pending' ? 'Kirim Ulang Nilai' : 'Kirim untuk Approval' }}</button></div></form></div></div>
</div>
@endsection

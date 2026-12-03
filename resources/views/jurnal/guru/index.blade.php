@extends('adminlte::page')

@section('title', 'Penilaian Jurnal PKL')

@section('content_header')
    <h1 class="m-0">Penilaian Jurnal PKL</h1>
@endsection

@section('content')
<div class="container-fluid pt-3">
    @include('jurnal.partials.alerts')
    <div class="card">
        <div class="card-header">Siswa Bimbingan · {{ $period->nama }}</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Nama</th><th>NIS</th><th>Kelas</th><th>Status Pengajuan</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse($students as $siswa)
                        @php
                            $pendingByMonth = $pendingSubmissions->get($siswa->id, collect())->keyBy('bulan');
                            $scoresByMonth = $siswa->jurnalScores->keyBy('bulan');
                            $hasStatus = false;
                        @endphp
                        <tr>
                            <td>{{ $siswa->nama_siswa }}</td>
                            <td>{{ $siswa->nis }}</td>
                            <td>{{ $siswa->kelas->nama_kelas ?? '-' }}</td>
                            <td>
                                @foreach(\App\Services\JurnalAssessmentService::MONTHS as $month => $monthName)
                                    @if($pendingByMonth->has($month))
                                        @php($hasStatus = true)
                                        <span class="badge badge-warning mr-1 mb-1">{{ $monthName }}: Menunggu approval</span>
                                    @elseif($scoresByMonth->has($month))
                                        @php($hasStatus = true)
                                        @php($scoreStatus = $scoresByMonth->get($month)->status)
                                        <span class="badge badge-{{ $scoreStatus === 'final' ? 'success' : 'secondary' }} mr-1 mb-1">
                                            {{ $monthName }}: {{ $scoreStatus === 'final' ? 'Final' : 'Draft' }}
                                        </span>
                                    @endif
                                @endforeach
                                @unless($hasStatus)
                                    <span class="text-muted">Belum ada penilaian</span>
                                @endunless
                            </td>
                            <td>
                                <a class="btn btn-sm btn-primary" href="{{ route('jurnal.edit', $siswa) }}">Input / Approve Nilai</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada siswa bimbingan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">{{ $students->links() }}</div>
    </div>
</div>
@endsection

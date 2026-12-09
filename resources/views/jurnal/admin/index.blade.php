@extends('adminlte::page')

@section('title', 'Monitoring Nilai Jurnal')

@section('content_header')
    <div class="d-flex align-items-center justify-content-between flex-wrap">
        <div>
            <h1 class="m-0">Monitoring Nilai Jurnal</h1>
            <small class="text-muted">Pantau kelengkapan penilaian jurnal siswa · {{ $period->nama }}</small>
        </div>
        <span class="badge badge-primary px-3 py-2 mt-2 mt-md-0">{{ $students->count() }} siswa</span>
    </div>
@endsection

@section('content')
    <style>
        .journal-monitor-card { border: 0; border-radius: .75rem; box-shadow: 0 .15rem .8rem rgba(0,0,0,.07); }
        .journal-monitor-card .card-header { background: #fff; border-bottom: 1px solid #edf0f4; }
        #jurnalMonitoringTable th { white-space: nowrap; font-size: .76rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; }
        #jurnalMonitoringTable td { vertical-align: middle; }
        .student-name { font-weight: 600; color: #263238; }
        .metric { font-weight: 600; }
        .filter-label { font-size: .75rem; font-weight: 600; color: #6c757d; margin-bottom: .25rem; }
        .dataTables_wrapper .dataTables_filter input { border: 1px solid #ced4da; border-radius: .25rem; padding: .25rem .5rem; }
    </style>

    <div class="container-fluid pt-3">
        @include('jurnal.partials.alerts')

        <div class="row mb-3">
            <div class="col-md-4 mb-2 mb-md-0"><div class="card journal-monitor-card border-left-primary h-100"><div class="card-body py-3"><div class="text-muted small">Total ditampilkan</div><div class="h4 mb-0">{{ $students->count() }} siswa</div></div></div></div>
            <div class="col-md-4 mb-2 mb-md-0"><div class="card journal-monitor-card border-left-success h-100"><div class="card-body py-3"><div class="text-muted small">Status lengkap</div><div class="h4 mb-0 text-success" id="completeCount">-</div></div></div></div>
            <div class="col-md-4"><div class="card journal-monitor-card border-left-warning h-100"><div class="card-body py-3"><div class="text-muted small">Belum lengkap</div><div class="h4 mb-0 text-warning" id="incompleteCount">{{ $incompleteCount }}</div></div></div></div>
        </div>

        <div class="card journal-monitor-card">
            <div class="card-header py-3">
                <form method="GET" class="row align-items-end">
                    <div class="col-md-3 mb-2"><div class="filter-label">Kelas</div><select name="kelas_id" class="form-control form-control-sm"><option value="">Semua Kelas</option>@foreach($kelasList as $kelas)<option value="{{ $kelas->id }}" @selected(request('kelas_id') == $kelas->id)>{{ $kelas->nama_kelas }}</option>@endforeach</select></div>
                    <div class="col-md-3 mb-2"><div class="filter-label">Guru Pembimbing</div><select name="pembimbing_id" class="form-control form-control-sm"><option value="">Semua Guru</option>@foreach($pembimbingList as $p)<option value="{{ $p->id }}" @selected(request('pembimbing_id') == $p->id)>{{ $p->nama_pembimbing }}</option>@endforeach</select></div>
                    <div class="col-md-2 mb-2"><div class="filter-label">Bulan</div><select name="bulan" class="form-control form-control-sm">@foreach([9=>'September',10=>'Oktober',11=>'November'] as $m=>$label)<option value="{{ $m }}" @selected($month === $m)>{{ $label }}</option>@endforeach</select></div>
                    <div class="col-md-2 mb-2"><div class="filter-label">Status</div><select name="status" class="form-control form-control-sm"><option value="" @selected(!$status)>Semua Status</option><option value="lengkap" @selected($status === 'lengkap')>Lengkap</option><option value="belum_lengkap" @selected($status === 'belum_lengkap')>Belum Lengkap</option></select></div>
                    <div class="col-md-2 mb-2 d-flex"><button class="btn btn-primary btn-sm mr-2"><i class="fas fa-filter mr-1"></i>Filter</button><a href="{{ route('jurnal.export', request()->query()) }}" class="btn btn-success btn-sm" title="Export Excel"><i class="fas fa-file-excel"></i></a></div>
                </form>
            </div>
            <div class="card-body">
                <div class="alert alert-light border mb-3"><i class="fas fa-info-circle text-info mr-1"></i>Status kelengkapan dihitung dari seluruh aspek pada bulan <strong>{{ \\App\Services\JurnalAssessmentService::MONTHS[$month] }}</strong>.</div>
                <div class="table-responsive">
                    <table id="jurnalMonitoringTable" class="table table-hover table-striped w-100">
                        <thead><tr><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Guru Pembimbing</th><th>Kompetensi</th><th>Sikap</th><th>Rata-rata</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                        @foreach($students as $siswa)
                            @php
                                $kompetensi = $siswa->jurnalAspectScores->where('aspect.jenis', 'kompetensi');
                                $sikap = $siswa->jurnalAspectScores->where('aspect.jenis', 'sikap');
                                $all = $siswa->jurnalAspectScores->pluck('nilai')->filter(fn($v) => $v !== null);
                                $lengkap = $all->count() > 0 && $all->count() === $siswa->jurnalAspectScores->count();
                            @endphp
                            <tr>
                                <td class="student-name">{{ $siswa->nama_siswa }}</td><td>{{ $siswa->nis }}</td><td>{{ $siswa->kelas->nama_kelas ?? '-' }}</td><td>{{ $siswa->jurnalScores->first()?->pembimbing->nama_pembimbing ?? '-' }}</td>
                                <td class="metric">{{ $kompetensi->pluck('nilai')->filter(fn($v) => $v !== null)->isEmpty() ? '-' : round($kompetensi->pluck('nilai')->filter(fn($v) => $v !== null)->avg(), 2) }}</td><td class="metric">{{ $sikap->pluck('nilai')->filter(fn($v) => $v !== null)->isEmpty() ? '-' : round($sikap->pluck('nilai')->filter(fn($v) => $v !== null)->avg(), 2) }}</td><td class="metric">{{ $all->isEmpty() ? '-' : round($all->avg(), 2) }}</td>
                                <td data-status="{{ $lengkap ? 'lengkap' : 'belum_lengkap' }}"><span class="badge badge-{{ $lengkap ? 'success' : 'warning' }} px-2 py-1">{{ $lengkap ? 'Lengkap' : 'Belum Lengkap' }}</span></td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('jurnal.admin.show', [$siswa, 'bulan' => $month]) }}"><i class="fas fa-eye mr-1"></i>Detail</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('plugins.Datatables', true)
@section('js')
<script>
$(function () {
    const table = $('#jurnalMonitoringTable').DataTable({
        responsive: true,
        autoWidth: false,
        pageLength: 25,
        order: [[0, 'asc']],
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' }
    });
    $('#completeCount').text(table.rows().nodes().to$().find('[data-status="lengkap"]').length);
});
</script>
@endsection

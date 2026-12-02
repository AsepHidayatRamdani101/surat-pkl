@extends('adminlte::page')

@section('title', 'Nilai Akhir PKL')

@section('content_header')<h1 class="m-0">Nilai Akhir PKL</h1><small class="text-muted">Periode {{ $period->nama ?? $period->kode }}</small>@endsection

@section('content')
<style>
    .na-card { border: 0; border-radius: .65rem; box-shadow: 0 .15rem .75rem rgba(0,0,0,.07); }
    .na-card .table td, .na-card .table th { vertical-align: middle; }
    .badge-soft-success { color: #087443; background: #e3f7ed; }
    .badge-soft-warning { color: #92650b; background: #fff3cd; }
    .badge-soft-primary { color: #1d4ed8; background: #e8f0ff; }
</style>
<div class="container-fluid pt-3">
    @include('jurnal.partials.alerts')

    @if(!$preview)
        <div class="alert alert-warning"><i class="fas fa-exclamation-circle mr-1"></i>Bobot nilai akhir belum diatur oleh panitia untuk periode ini.</div>
    @else
        <div class="card na-card">
            <div class="card-header bg-primary text-white"><h5 class="mb-0"><i class="fas fa-calculator mr-2"></i>Rincian Nilai Akhir Saya</h5></div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <tbody>
                        <tr><th style="width:240px">Nilai Jurnal September</th><td>{{ $preview['september'] ?? '-' }}</td></tr>
                        <tr><th>Nilai Jurnal Oktober</th><td>{{ $preview['oktober'] ?? '-' }}</td></tr>
                        <tr><th>Nilai Jurnal November</th><td>{{ $preview['november'] ?? '-' }}</td></tr>
                        <tr><th>Rata-rata Jurnal (NJ)</th><td class="font-weight-bold">{{ $preview['rata_rata_jurnal'] ?? '-' }}</td></tr>
                        <tr><th>Nilai Sidang (NS)</th><td class="font-weight-bold">{{ $preview['nilai_sidang'] ?? '-' }}</td></tr>
                        <tr><th>Nilai Akhir (NA)</th><td class="font-weight-bold text-primary" style="font-size:1.1rem">{{ $result?->nilai_akhir ?? $preview['nilai_akhir'] ?? 'Belum lengkap' }}</td></tr>
                        <tr><th>Predikat</th><td class="font-weight-bold">{{ $preview['predikat'] ?? '-' }}</td></tr>
                        <tr><th>Status</th>
                            <td>
                                @php($status = $result?->status ?? $preview['status'])
                                @if($status === 'final')
                                    <span class="badge badge-soft-success px-2 py-1"><i class="fas fa-lock mr-1"></i>Final</span>
                                @elseif($status === 'lengkap')
                                    <span class="badge badge-soft-primary px-2 py-1"><i class="fas fa-check mr-1"></i>Lengkap</span>
                                @else
                                    <span class="badge badge-soft-warning px-2 py-1"><i class="fas fa-exclamation mr-1"></i>Belum Lengkap</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap">
                <span class="small text-muted">Nilai akhir dihitung dari rata-rata jurnal bulan September–November dan nilai sidang, sesuai bobot yang ditetapkan panitia.</span>
                @if(($result?->status ?? null) === 'final')
                    <a href="{{ route('sertifikat.pelaksanaan.cetak') }}" class="btn btn-sm btn-outline-success mt-2 mt-md-0"><i class="fas fa-certificate mr-1"></i>Lihat Sertifikat PKL</a>
                @endif
            </div>
        </div>

        <div class="card na-card mt-4">
            <div class="card-header bg-white"><h5 class="mb-1"><i class="fas fa-certificate text-primary mr-2"></i>Aspek Penilaian Sertifikat</h5><small class="text-muted">Nilai diambil otomatis dari rata-rata jurnal September–November dan nilai sidang.</small></div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th style="width:70px">No.</th><th>Aspek Penilaian</th><th class="text-center">Nilai</th><th>Predikat</th></tr></thead>
                    <tbody>
                    @forelse($certificateRows as $index => $row)
                        <tr><td>{{ $index + 1 }}</td><td class="font-weight-bold">{{ $row['aspek'] }}</td><td class="text-center">{{ $row['nilai'] ?? '-' }}</td><td>{{ $row['predikat'] ?? '-' }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Aspek penilaian sertifikat untuk jurusan belum diatur.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection

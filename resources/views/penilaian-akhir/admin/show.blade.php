@extends('adminlte::page')

@section('title', 'Detail Nilai Akhir Siswa')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Detail Nilai Akhir</h1>
            <small class="text-muted">{{ $siswa->nama_siswa }} · {{ $siswa->nis }} · {{ $siswa->kelas->nama_kelas ?? '-' }}</small>
        </div>
        <a href="{{ route('penilaian-akhir.index') }}" class="btn btn-light border mt-2 mt-md-0"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
    </div>
@endsection

@section('content')
<style>
    .na-card { border: 0; border-radius: .65rem; box-shadow: 0 .15rem .75rem rgba(0,0,0,.07); }
    .na-card .card-header { border-radius: .65rem .65rem 0 0; }
    .na-card .table th { border-top: 0; color: #6c757d; font-size: .78rem; text-transform: uppercase; }
    .na-card .table td { vertical-align: middle; }
    .badge-soft-success { color: #087443; background: #e3f7ed; }
    .badge-soft-warning { color: #92650b; background: #fff3cd; }
    .badge-soft-secondary { color: #495057; background: #edf0f2; }
    .badge-soft-primary { color: #1d4ed8; background: #e8f0ff; }
</style>

<div class="container-fluid pt-3">
    @include('jurnal.partials.alerts')

    @if(!$config)
        <div class="alert alert-warning"><i class="fas fa-exclamation-circle mr-1"></i>Bobot nilai akhir belum diatur untuk periode ini.</div>
    @endif

    <div class="row">
        <div class="col-lg-7 mb-4">
            <div class="card na-card">
                <div class="card-header bg-primary text-white"><h5 class="mb-0"><i class="fas fa-calculator mr-2"></i>Komponen Nilai</h5></div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <tbody>
                            <tr><th style="width:240px">Nilai Jurnal September</th><td>{{ $preview['september'] ?? '-' }}</td></tr>
                            <tr><th>Nilai Jurnal Oktober</th><td>{{ $preview['oktober'] ?? '-' }}</td></tr>
                            <tr><th>Nilai Jurnal November</th><td>{{ $preview['november'] ?? '-' }}</td></tr>
                            <tr><th>Rata-rata Jurnal (NJ)</th><td class="font-weight-bold">{{ $preview['rata_rata_jurnal'] ?? '-' }}</td></tr>
                            <tr><th>Nilai Sidang (NS)</th><td class="font-weight-bold">{{ $preview['nilai_sidang'] ?? '-' }} <small class="text-muted">({{ $preview['kriteria_dinilai'] ?? 0 }}/{{ $preview['total_kriteria'] ?? 0 }} kriteria dinilai)</small></td></tr>
                            <tr><th>Bobot Jurnal / Sidang</th><td>{{ $preview['bobot_jurnal'] ?? '-' }}% / {{ $preview['bobot_sidang'] ?? '-' }}%</td></tr>
                            <tr><th>Nilai Akhir (NA)</th><td class="font-weight-bold text-primary" style="font-size:1.1rem">{{ $preview['nilai_akhir'] ?? 'Belum lengkap' }}</td></tr>
                            <tr><th>Predikat</th><td class="font-weight-bold">{{ $preview['predikat'] ?? '-' }}</td></tr>
                            <tr><th>Status Kelengkapan</th>
                                <td>
                                    @php($status = $result?->status ?? $preview['status'] ?? null)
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
                <div class="card-footer bg-white d-flex flex-wrap">
                    <form class="mr-2 mb-2" method="POST" action="{{ route('penilaian-akhir.siswa.hitung', $siswa) }}">
                        @csrf
                        <button class="btn btn-outline-primary" @disabled(($result?->status ?? null) === 'final')><i class="fas fa-sync mr-1"></i>Hitung Ulang</button>
                    </form>
                    <form class="mb-2" method="POST" action="{{ route('penilaian-akhir.siswa.finalisasi', $siswa) }}" onsubmit="return confirm('Finalisasi nilai akhir siswa ini? Nilai tidak akan berubah meski bobot diubah di kemudian hari.')">
                        @csrf
                        <button class="btn btn-success" @disabled(($result?->status ?? null) !== 'lengkap')><i class="fas fa-lock mr-1"></i>Finalisasi Nilai Akhir</button>
                    </form>
                    @if(($result?->status ?? null) === 'final')
                        <a href="{{ route('sertifikat.admin.pelaksanaan.cetak', $siswa) }}" target="_blank" class="btn btn-outline-success mb-2 ml-2"><i class="fas fa-certificate mr-1"></i>Lihat Sertifikat</a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="card na-card">
                <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-history text-primary mr-2"></i>Riwayat Perubahan Nilai</h5></div>
                <div class="table-responsive" style="max-height:420px">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Waktu</th><th>Aksi</th><th>Oleh</th><th>NA Sesudah</th></tr></thead>
                        <tbody>
                        @forelse($audits as $audit)
                            <tr>
                                <td class="small">{{ $audit->created_at->format('d/m/Y H:i') }}</td>
                                <td class="small">{{ ucwords(str_replace('_', ' ', $audit->aksi)) }}</td>
                                <td class="small">{{ $audit->actor?->name ?? '-' }}</td>
                                <td class="small font-weight-bold">{{ $audit->sesudah['nilai_akhir'] ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada riwayat perubahan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card na-card mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-1"><i class="fas fa-certificate text-primary mr-2"></i>Aspek Penilaian Sertifikat</h5>
            <small class="text-muted">Nilai aspek diambil otomatis dari rata-rata jurnal September–November dan nilai sidang. Nilai Akhir (NA) hanya menjadi total nilai sertifikat.</small>
        </div>
        @if($certificateRows->isEmpty())
            <div class="card-body text-center text-muted py-4">
                <i class="fas fa-exclamation-circle mb-2 d-block"></i>Aspek penilaian sertifikat belum tersedia.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light"><tr><th style="width:70px">No.</th><th>Aspek Penilaian</th><th style="width:220px">Nilai</th><th style="width:220px">Predikat</th><th>Sumber</th></tr></thead>
                    <tbody>
                    @foreach($certificateRows as $index => $row)
                        <tr><td>{{ $index + 1 }}</td><td class="font-weight-bold">{{ $row['aspek'] }}</td><td>{{ $row['nilai'] ?? '-' }}</td><td>{{ $row['predikat'] ?? '-' }}</td><td class="small text-muted">{{ $row['sumber'] }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

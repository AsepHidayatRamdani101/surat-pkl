@extends('adminlte::page')

@section('title', 'Nilai Akhir PKL')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Nilai Akhir PKL</h1>
            <small class="text-muted">Integrasi nilai jurnal &amp; nilai sidang · Periode {{ $period->nama ?? $period->kode }}</small>
        </div>
    </div>
@endsection

@section('content')
<style>
    .na-card { border: 0; border-radius: .7rem; box-shadow: 0 .15rem .8rem rgba(0,0,0,.07); }
    .na-card .card-header { border: 0; border-radius: .7rem .7rem 0 0; }
    .na-stat { border: 0; border-radius: .7rem; overflow: hidden; box-shadow: 0 .15rem .8rem rgba(0,0,0,.06); }
    .na-stat .icon { font-size: 1.8rem; opacity: .25; }
    .na-table th { border-top: 0; color: #6c757d; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
    .na-table td { vertical-align: middle; white-space: nowrap; }
    .badge-soft-success { color: #087443; background: #e3f7ed; }
    .badge-soft-warning { color: #92650b; background: #fff3cd; }
    .badge-soft-danger { color: #a4161a; background: #fde2e4; }
    .badge-soft-secondary { color: #495057; background: #edf0f2; }
    .badge-soft-primary { color: #1d4ed8; background: #e8f0ff; }
</style>

<div class="container-fluid pt-3">
    @include('jurnal.partials.alerts')

    <div class="row mb-3">
        <div class="col-md col-6 mb-3">
            <div class="card na-stat bg-secondary text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Total Siswa</div><h3 class="mb-0">{{ $summary['total'] }}</h3></div><i class="fas fa-users icon"></i></div></div>
        </div>
        <div class="col-md col-6 mb-3">
            <div class="card na-stat bg-success text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Final</div><h3 class="mb-0">{{ $summary['final'] }}</h3></div><i class="fas fa-check-circle icon"></i></div></div>
        </div>
        <div class="col-md col-6 mb-3">
            <div class="card na-stat bg-primary text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Lengkap</div><h3 class="mb-0">{{ $summary['lengkap'] }}</h3></div><i class="fas fa-clipboard-check icon"></i></div></div>
        </div>
        <div class="col-md col-6 mb-3">
            <div class="card na-stat bg-warning text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Belum Lengkap</div><h3 class="mb-0">{{ $summary['tidak_lengkap'] }}</h3></div><i class="fas fa-exclamation-triangle icon"></i></div></div>
        </div>
        <div class="col-md col-6 mb-3">
            <div class="card na-stat bg-dark text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Belum Dihitung</div><h3 class="mb-0">{{ $summary['belum_dihitung'] }}</h3></div><i class="fas fa-hourglass-half icon"></i></div></div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-5 mb-4">
            <div class="card na-card h-100">
                <div class="card-header bg-white py-3"><h5 class="mb-0"><i class="fas fa-balance-scale text-primary mr-2"></i>Konfigurasi Bobot Nilai Akhir</h5></div>
                <div class="card-body">
                    @if($activeConfig)
                        <div class="alert alert-light border small mb-3">
                            Bobot aktif saat ini: <strong>versi {{ $activeConfig->versi }}</strong> ·
                            Jurnal <strong>{{ rtrim(rtrim(number_format($activeConfig->bobot_jurnal, 2), '0'), '.') }}%</strong> ·
                            Sidang <strong>{{ rtrim(rtrim(number_format($activeConfig->bobot_sidang, 2), '0'), '.') }}%</strong>
                        </div>
                    @else
                        <div class="alert alert-warning small mb-3"><i class="fas fa-exclamation-circle mr-1"></i>Bobot belum diatur untuk periode ini. Nilai akhir belum dapat dihitung.</div>
                    @endif

                    <form id="formBobot" method="POST" action="{{ route('penilaian-akhir.konfigurasi.store') }}">
                        @csrf
                        <div class="form-row">
                            <div class="col-6 form-group">
                                <label class="small font-weight-bold">Bobot Nilai Jurnal (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="bobot_jurnal" id="bobotJurnal" class="form-control" value="{{ old('bobot_jurnal', $activeConfig->bobot_jurnal ?? '') }}" required>
                            </div>
                            <div class="col-6 form-group">
                                <label class="small font-weight-bold">Bobot Nilai Sidang (%)</label>
                                <input type="number" step="0.01" min="0" max="100" name="bobot_sidang" id="bobotSidang" class="form-control" value="{{ old('bobot_sidang', $activeConfig->bobot_sidang ?? '') }}" required>
                            </div>
                        </div>
                        <div class="small text-muted mb-3">Total bobot harus tepat <strong>100%</strong>. Rumus: NA = (NJ × Bobot Jurnal) + (NS × Bobot Sidang), bobot dipakai dalam format desimal.</div>
                        <div id="bobotWarning" class="alert alert-danger small d-none"></div>
                        <div class="d-flex flex-wrap">
                            <button type="button" id="btnPreview" class="btn btn-outline-primary mr-2 mb-2"><i class="fas fa-eye mr-1"></i>Pratinjau Perhitungan</button>
                            <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-save mr-1"></i>Simpan &amp; Hitung Ulang</button>
                        </div>
                    </form>
                </div>
                @if($history->isNotEmpty())
                    <div class="card-footer bg-white">
                        <h6 class="small font-weight-bold text-muted mb-2">Riwayat Versi Bobot</h6>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Versi</th><th>Jurnal</th><th>Sidang</th><th>Status</th><th>Berlaku</th></tr></thead>
                                <tbody>
                                @foreach($history as $item)
                                    <tr>
                                        <td>{{ $item->versi }}</td>
                                        <td>{{ rtrim(rtrim(number_format($item->bobot_jurnal, 2), '0'), '.') }}%</td>
                                        <td>{{ rtrim(rtrim(number_format($item->bobot_sidang, 2), '0'), '.') }}%</td>
                                        <td>{!! $item->aktif ? '<span class="badge badge-soft-success">Aktif</span>' : '<span class="badge badge-soft-secondary">Nonaktif</span>' !!}</td>
                                        <td>{{ optional($item->berlaku_mulai)->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-7 mb-4">
            <div class="card na-card h-100 d-none" id="cardPreview">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-flask text-primary mr-2"></i>Pratinjau Perhitungan (belum disimpan)</h5>
                    <button type="button" class="btn btn-sm btn-light border" id="btnClosePreview"><i class="fas fa-times"></i></button>
                </div>
                <div class="table-responsive" style="max-height:420px">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Nama</th><th class="text-center">Sep</th><th class="text-center">Okt</th><th class="text-center">Nov</th><th class="text-center">NJ</th><th class="text-center">NS</th><th class="text-center">NA</th><th>Status</th></tr></thead>
                        <tbody id="previewBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card na-card mb-4">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div><h5 class="mb-1"><i class="fas fa-table text-primary mr-2"></i>Rekap Nilai Jurnal, Nilai Sidang &amp; Nilai Akhir</h5><small class="text-muted">NJ = rata-rata jurnal, NS = nilai sidang, NA = nilai akhir.</small></div>
                <div class="d-flex mt-2 mt-md-0">
                    <form method="GET" class="form-inline mr-2">
                        <select name="kelas_id" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            @foreach($kelasList as $kelas)
                                <option value="{{ $kelas->id }}" @selected(request('kelas_id') == $kelas->id)>{{ $kelas->nama_kelas }}</option>
                            @endforeach
                        </select>
                    </form>
                    <form method="POST" action="{{ route('penilaian-akhir.hitung-ulang') }}" onsubmit="return confirm('Hitung ulang seluruh nilai akhir siswa (nilai final tidak akan diubah)?')">
                        @csrf
                        <button class="btn btn-sm btn-outline-primary"><i class="fas fa-sync mr-1"></i>Hitung Ulang Semua</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover na-table mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="pl-4">No.</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th>
                        <th class="text-center">September</th><th class="text-center">Oktober</th><th class="text-center">November</th>
                        <th class="text-center">NJ</th><th class="text-center">NS</th><th class="text-center">Bobot J/S</th><th class="text-center">NA</th>
                        <th>Status</th><th class="text-right pr-4">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($students as $siswa)
                    @php($result = $siswa->sidangResults->first())
                    @php($snapshot = $result?->snapshot ?? [])
                    <tr>
                        <td class="pl-4 text-muted">{{ $loop->iteration + ($students->currentPage() - 1) * $students->perPage() }}</td>
                        <td>{{ $siswa->nis }}</td>
                        <td>{{ $siswa->nama_siswa }}</td>
                        <td>{{ $siswa->kelas->nama_kelas ?? '-' }}</td>
                        <td class="text-center">{{ $snapshot['september'] ?? '-' }}</td>
                        <td class="text-center">{{ $snapshot['oktober'] ?? '-' }}</td>
                        <td class="text-center">{{ $snapshot['november'] ?? '-' }}</td>
                        <td class="text-center font-weight-bold">{{ $result?->rata_rata_jurnal !== null ? number_format($result->rata_rata_jurnal, 2) : '-' }}</td>
                        <td class="text-center font-weight-bold">{{ $result?->nilai_sidang !== null ? number_format($result->nilai_sidang, 2) : '-' }}</td>
                        <td class="text-center">{{ $result ? rtrim(rtrim(number_format($result->bobot_jurnal,2),'0'),'.').'% / '.rtrim(rtrim(number_format($result->bobot_sidang,2),'0'),'.').'%' : '-' }}</td>
                        <td class="text-center"><span class="font-weight-bold {{ $result?->nilai_akhir !== null ? 'text-primary' : 'text-muted' }}">{{ $result?->nilai_akhir !== null ? number_format($result->nilai_akhir, 2) : '-' }}</span></td>
                        <td>
                            @php($status = $result?->status)
                            @if($status === 'final')
                                <span class="badge badge-soft-success px-2 py-1"><i class="fas fa-lock mr-1"></i>Final</span>
                            @elseif($status === 'lengkap')
                                <span class="badge badge-soft-primary px-2 py-1"><i class="fas fa-check mr-1"></i>Lengkap</span>
                            @elseif($status === 'tidak_lengkap')
                                <span class="badge badge-soft-warning px-2 py-1"><i class="fas fa-exclamation mr-1"></i>Belum Lengkap</span>
                            @else
                                <span class="badge badge-soft-secondary px-2 py-1"><i class="fas fa-minus mr-1"></i>Belum Dihitung</span>
                            @endif
                        </td>
                        <td class="text-right pr-4">
                            <a href="{{ route('penilaian-akhir.siswa.show', $siswa) }}" class="btn btn-sm btn-outline-secondary mr-1" title="Lihat detail"><i class="fas fa-eye"></i></a>
                            <form class="d-inline" method="POST" action="{{ route('penilaian-akhir.siswa.hitung', $siswa) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary" title="Hitung ulang" @disabled($status === 'final')><i class="fas fa-sync"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="text-center text-muted py-5"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>Belum ada data siswa.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $students->links() }}</div>
    </div>
</div>
@endsection

@push('js')
<script>
    (function () {
        const btnPreview = document.getElementById('btnPreview');
        const btnClose = document.getElementById('btnClosePreview');
        const cardPreview = document.getElementById('cardPreview');
        const previewBody = document.getElementById('previewBody');
        const warning = document.getElementById('bobotWarning');

        function statusBadge(status) {
            if (status === 'lengkap') return '<span class="badge badge-soft-primary">Lengkap</span>';
            return '<span class="badge badge-soft-warning">Belum Lengkap</span>';
        }

        btnPreview.addEventListener('click', function () {
            const bobotJurnal = document.getElementById('bobotJurnal').value;
            const bobotSidang = document.getElementById('bobotSidang').value;
            warning.classList.add('d-none');

            fetch('{{ route('penilaian-akhir.preview') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ bobot_jurnal: bobotJurnal, bobot_sidang: bobotSidang }),
            })
                .then(res => res.json().then(data => ({ status: res.status, data })))
                .then(({ status, data }) => {
                    if (status !== 200 || !data.success) {
                        warning.textContent = data.message || 'Gagal memuat pratinjau.';
                        warning.classList.remove('d-none');
                        return;
                    }
                    previewBody.innerHTML = data.data.map(row => `
                        <tr>
                            <td>${row.nama_siswa}</td>
                            <td class="text-center">${row.september ?? '-'}</td>
                            <td class="text-center">${row.oktober ?? '-'}</td>
                            <td class="text-center">${row.november ?? '-'}</td>
                            <td class="text-center font-weight-bold">${row.rata_rata_jurnal ?? '-'}</td>
                            <td class="text-center font-weight-bold">${row.nilai_sidang ?? '-'}</td>
                            <td class="text-center font-weight-bold">${row.nilai_akhir ?? '-'}</td>
                            <td>${statusBadge(row.status)}</td>
                        </tr>
                    `).join('');
                    cardPreview.classList.remove('d-none');
                })
                .catch(() => {
                    warning.textContent = 'Gagal memuat pratinjau.';
                    warning.classList.remove('d-none');
                });
        });

        btnClose.addEventListener('click', () => cardPreview.classList.add('d-none'));
    })();
</script>
@endpush

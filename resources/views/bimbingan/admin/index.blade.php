@extends('adminlte::page')

@section('title', 'Monitoring Bimbingan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Monitoring Bimbingan</h1>
            <small class="text-muted">{{ $period->nama }}</small>
        </div>
        <button type="button" class="btn btn-outline-success mt-2 mt-md-0" id="btnDokumenBimbingan">
            <i class="fas fa-file-pdf mr-1"></i>Dokumen Bimbingan
        </button>
    </div>
@endsection

@section('content')
    <div class="container-fluid pt-3">
        @include('bimbingan.partials.alerts')
        <div class="row mb-2">
            <div class="col-6 col-lg mb-3"><div class="summary-card summary-primary"><div><span>Total Slot</span><strong>{{ $monitoring['total_slot'] }}</strong></div><i class="fas fa-calendar-alt"></i></div></div>
            <div class="col-6 col-lg mb-3"><div class="summary-card summary-success"><div><span>Slot Terbuka</span><strong>{{ $monitoring['terbuka'] }}</strong></div><i class="fas fa-door-open"></i></div></div>
            <div class="col-6 col-lg mb-3"><div class="summary-card summary-warning"><div><span>Slot Penuh</span><strong>{{ $monitoring['penuh'] }}</strong></div><i class="fas fa-users"></i></div></div>
            <div class="col-6 col-lg mb-3"><div class="summary-card summary-info"><div><span>Siswa Terdaftar</span><strong>{{ $monitoring['peserta'] }}</strong></div><i class="fas fa-user-check"></i></div></div>
            <div class="col-6 col-lg mb-3"><div class="summary-card summary-danger"><div><span>Belum Mengikuti</span><strong>{{ $monitoring['belum'] }}</strong></div><i class="fas fa-user-clock"></i></div></div>
        </div>
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-0 pb-0">
                <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0"><i class="fas fa-calendar-check text-primary mr-1"></i>Jadwal Bimbingan</h5><small class="text-muted">Gunakan filter untuk mempersempit data</small></div>
                <form class="form-row align-items-end">
                    <div class="col-md-3 form-group mb-3">
                        <label class="small">Guru Pembimbing</label>
                        <select name="pembimbing_id" class="form-control form-control-sm">
                            <option value="">Semua Guru</option>
                            @foreach ($pembimbingList as $p)
                                <option value="{{ $p->id }}" @selected(request('pembimbing_id') == $p->id)>{{ $p->nama_pembimbing }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="small">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control form-control-sm" value="{{ request('tanggal') }}">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="small">Status</label>
                        <select name="status" class="form-control form-control-sm">
                            <option value="">Semua Status</option>
                            <option value="terbuka" @selected(request('status') === 'terbuka')>Terbuka</option>
                            <option value="penuh" @selected(request('status') === 'penuh')>Penuh</option>
                        </select>
                    </div>
                    <div class="col-md-auto form-group mb-3"><button class="btn btn-sm btn-primary"><i class="fas fa-filter mr-1"></i>Terapkan</button></div>
                    <div class="col-md-auto form-group mb-3"><a href="{{ route('bimbingan.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo mr-1"></i>Reset</a></div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="thead-light"><tr><th>Tanggal</th><th>Waktu</th><th>Guru</th><th style="min-width:150px">Keterisian</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($slots as $slot)
                                <tr>
                                    <td>{{ $slot->tanggal->translatedFormat('d F Y') }}</td>
                                    <td>{{ substr($slot->jam_mulai, 0, 5) }}–{{ substr($slot->jam_selesai, 0, 5) }}</td>
                                    <td>{{ $slot->pembimbing->nama_pembimbing }}</td>
                                    @php($terisi = $slot->bookings->whereIn('status', ['terpilih', 'selesai'])->count())
                                    @php($persen = $slot->kuota > 0 ? min(100, round($terisi / $slot->kuota * 100)) : 0)
                                    <td><div class="d-flex justify-content-between small mb-1"><span>{{ $terisi }} siswa</span><strong>{{ $slot->kuota }} kuota</strong></div><div class="progress progress-xs"><div class="progress-bar {{ $persen >= 100 ? 'bg-warning' : 'bg-primary' }}" style="width:{{ $persen }}%"></div></div></td>
                                    <td><span class="badge badge-{{ $slot->status === 'penuh' ? 'warning' : 'success' }} px-2 py-1">{{ ucfirst($slot->status) }}</span></td>
                                    <td class="text-center"><a href="{{ route('bimbingan.slot.students', $slot) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye mr-1"></i>Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5"><i class="far fa-calendar-times fa-2x d-block mb-2"></i>Belum ada jadwal yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">{{ $slots->links() }}</div>
        </div>

        <div class="card shadow-sm border-0 mt-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-user-clock text-warning mr-1"></i>Siswa Belum Mengikuti Bimbingan <span class="badge badge-warning ml-1">{{ $monitoring['belum'] }}</span></h5>
                @if ($monitoring['belum'] > $unattendedStudents->count())
                    <small class="text-muted">Menampilkan 50 siswa pertama</small>
                @endif
            </div>
            <div class="card-body"><div class="row">
                @forelse ($unattendedStudents as $siswa)
                    <div class="col-md-4 mb-2"><span class="font-weight-bold">{{ $siswa->nama_siswa }}</span><small class="d-block text-muted">{{ $siswa->nis }} · {{ $siswa->kelas->nama_kelas ?? '-' }}</small></div>
                @empty
                    <div class="col-12 text-muted">Semua siswa dengan assignment sudah memiliki pendaftaran.</div>
                @endforelse
            </div></div>
        </div>
    </div>

    <div class="modal fade" id="modalDokumenBimbingan" tabindex="-1">
        <div class="modal-dialog">
            <form id="formDokumenBimbingan" class="modal-content">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-file-pdf mr-1"></i>Download Dokumen Bimbingan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <div class="alert alert-info small">Dokumen dibuat per tanggal dan guru pembimbing.</div>
                    <div class="form-group"><label>Tanggal <span class="text-danger">*</span></label><input type="date" class="form-control" id="dokumenBimbinganTanggal" required></div>
                    <div class="form-group"><label>Guru Pembimbing <span class="text-danger">*</span></label><select class="form-control" id="dokumenBimbinganGuru" required><option value="">-- Pilih Guru --</option>@foreach ($pembimbingList as $p)<option value="{{ $p->id }}">{{ $p->nama_pembimbing }}</option>@endforeach</select></div>
                    <div class="form-group"><label>Tempat <span class="text-danger">*</span></label><input type="text" class="form-control" id="dokumenBimbinganTempat" value="SMKN 8 Garut" maxlength="150" required></div>
                    <div class="form-group mb-0"><label>Jenis Dokumen</label><select class="form-control" id="dokumenBimbinganJenis"><option value="berita-acara">Berita Acara Bimbingan</option><option value="hadir-pembimbing">Daftar Hadir Pembimbing</option><option value="hadir-siswa">Daftar Hadir Siswa</option></select></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button><button class="btn btn-success"><i class="fas fa-download mr-1"></i>Download PDF</button></div>
            </form>
        </div>
    </div>
@endsection

@section('css')
    <style>
        .summary-card { min-height: 96px; border-radius: .6rem; padding: 1rem; color: #fff; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 4px 12px rgba(0,0,0,.08); }
        .summary-card span { display: block; font-size: .78rem; opacity: .9; }
        .summary-card strong { display: block; font-size: 1.8rem; line-height: 1.15; margin-top: .2rem; }
        .summary-card i { font-size: 1.8rem; opacity: .65; }
        .summary-primary { background: linear-gradient(135deg,#4361ee,#3a0ca3); }
        .summary-success { background: linear-gradient(135deg,#20b486,#138a65); }
        .summary-warning { background: linear-gradient(135deg,#f6ad37,#d97706); }
        .summary-info { background: linear-gradient(135deg,#38a3db,#1976a3); }
        .summary-danger { background: linear-gradient(135deg,#ef6461,#c43d3a); }
        .progress-xs { height: 6px; border-radius: 8px; }
        .align-middle td { vertical-align: middle; }
        @media (max-width: 767.98px) { .summary-card { min-height: 82px; padding: .75rem; } .summary-card strong { font-size: 1.45rem; } }
    </style>
@endsection

@section('js')
    <script>
        $(function() {
            $('#btnDokumenBimbingan').on('click', function() {
                $('#dokumenBimbinganGuru').val(@json(request('pembimbing_id', '')));
                $('#dokumenBimbinganTanggal').val(@json(request('tanggal', '')));
                $('#modalDokumenBimbingan').modal('show');
            });
            $('#formDokumenBimbingan').on('submit', function(e) {
                e.preventDefault();
                const jenis = $('#dokumenBimbinganJenis').val();
                const tanggal = $('#dokumenBimbinganTanggal').val();
                const guru = $('#dokumenBimbinganGuru').val();
                const tempat = $('#dokumenBimbinganTempat').val();
                if (!jenis || !tanggal || !guru || !tempat) return;
                window.location.href = @json(url('/bimbingan/dokumen')) + '/' + encodeURIComponent(jenis)
                    + '?tanggal=' + encodeURIComponent(tanggal)
                    + '&pembimbing_id=' + encodeURIComponent(guru)
                    + '&tempat=' + encodeURIComponent(tempat);
            });
        });
    </script>
@endsection

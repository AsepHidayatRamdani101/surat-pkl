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
                <div class="table-responsive schedule-table-wrap">
                    <table class="table table-hover schedule-table mb-0">
                        <thead>
                            <tr>
                                <th class="date-column">Tanggal</th>
                                <th class="time-column">Waktu</th>
                                <th>Guru Pembimbing</th>
                                <th class="quota-column">Keterisian</th>
                                <th class="status-column">Status</th>
                                <th class="action-column text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($slots as $slot)
                                <tr>
                                    <td>
                                        <div class="date-display">
                                            <span class="date-number">{{ $slot->tanggal->format('d') }}</span>
                                            <span><strong>{{ $slot->tanggal->translatedFormat('F Y') }}</strong><small>{{ $slot->tanggal->translatedFormat('l') }}</small></span>
                                        </div>
                                    </td>
                                    <td><span class="time-display"><i class="far fa-clock"></i>{{ substr($slot->jam_mulai, 0, 5) }}–{{ substr($slot->jam_selesai, 0, 5) }}</span></td>
                                    <td><div class="teacher-display"><span class="teacher-icon"><i class="fas fa-user-tie"></i></span><span>{{ $slot->pembimbing->nama_pembimbing }}</span></div></td>
                                    @php($terisi = $slot->bookings->whereIn('status', ['terpilih', 'selesai'])->count())
                                    @php($persen = $slot->kuota > 0 ? min(100, round($terisi / $slot->kuota * 100)) : 0)
                                    <td><div class="d-flex justify-content-between quota-label mb-1"><span>{{ $terisi }} siswa</span><strong>{{ $terisi }}/{{ $slot->kuota }}</strong></div><div class="progress progress-xs"><div class="progress-bar {{ $persen >= 100 ? 'bg-warning' : 'bg-primary' }}" style="width:{{ $persen }}%"></div></div></td>
                                    <td><span class="status-badge status-{{ $slot->status === 'penuh' ? 'full' : 'open' }}"><i class="fas fa-circle"></i>{{ ucfirst($slot->status) }}</span></td>
                                    <td class="text-center"><a href="{{ route('bimbingan.slot.students', $slot) }}" class="btn btn-sm btn-outline-primary detail-button"><i class="fas fa-eye mr-1"></i>Detail</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-5"><i class="far fa-calendar-times fa-2x d-block mb-2"></i>Belum ada jadwal yang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($slots->total() > 0)
                <div class="card-footer bg-white pagination-footer">
                    <div class="pagination-summary">
                        Menampilkan <strong>{{ $slots->firstItem() }}–{{ $slots->lastItem() }}</strong> dari <strong>{{ $slots->total() }}</strong> jadwal
                    </div>
                    @if ($slots->hasPages())
                        <div class="pagination-links">{{ $slots->links('pagination::bootstrap-4') }}</div>
                    @endif
                </div>
            @endif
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
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button><button type="submit" name="output" value="print" class="btn btn-outline-primary"><i class="fas fa-print mr-1"></i>Print Langsung</button><button type="submit" name="output" value="download" class="btn btn-success"><i class="fas fa-download mr-1"></i>Download PDF</button></div>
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
        .schedule-table-wrap { border-top: 1px solid #edf0f3; }
        .schedule-table { min-width: 820px; color: #374151; }
        .schedule-table thead th { border-top: 0; border-bottom: 1px solid #dee2e6; background: #f8fafc; color: #64748b; font-size: .72rem; font-weight: 700; letter-spacing: .04em; padding: .8rem 1rem; text-transform: uppercase; white-space: nowrap; }
        .schedule-table tbody td { border-color: #edf0f3; padding: .85rem 1rem; vertical-align: middle; }
        .schedule-table tbody tr:hover { background: #f8fbff; }
        .date-column { width: 180px; }
        .time-column { width: 145px; }
        .quota-column { width: 190px; }
        .status-column { width: 105px; }
        .action-column { width: 95px; }
        .date-display, .teacher-display, .time-display { display: flex; align-items: center; }
        .date-number { align-items: center; background: #eaf0ff; border-radius: .45rem; color: #4361ee; display: flex; flex: 0 0 38px; font-size: 1rem; font-weight: 700; height: 38px; justify-content: center; margin-right: .65rem; }
        .date-display strong, .date-display small { display: block; line-height: 1.2; white-space: nowrap; }
        .date-display small { color: #84909c; font-size: .72rem; margin-top: .15rem; }
        .time-display { background: #f4f6f8; border-radius: 1rem; display: inline-flex; font-size: .8rem; padding: .35rem .6rem; white-space: nowrap; }
        .time-display i { color: #64748b; margin-right: .35rem; }
        .teacher-icon { align-items: center; background: #e8f7f1; border-radius: 50%; color: #169b70; display: flex; flex: 0 0 34px; height: 34px; justify-content: center; margin-right: .55rem; }
        .teacher-display > span:last-child { font-size: .84rem; font-weight: 600; line-height: 1.25; }
        .quota-label { color: #64748b; font-size: .72rem; }
        .progress-xs { height: 6px; border-radius: 8px; }
        .progress-xs .progress-bar { border-radius: 8px; }
        .status-badge { align-items: center; border-radius: 1rem; display: inline-flex; font-size: .72rem; font-weight: 600; padding: .35rem .6rem; white-space: nowrap; }
        .status-badge i { font-size: .42rem; margin-right: .4rem; }
        .status-open { background: #e8f7f1; color: #138a65; }
        .status-full { background: #fff3dc; color: #b56b00; }
        .detail-button { border-radius: .4rem; white-space: nowrap; }
        .pagination-footer { align-items: center; display: flex; justify-content: space-between; min-height: 66px; padding: .75rem 1rem; }
        .pagination-summary { color: #6c757d; font-size: .8rem; }
        .pagination-links nav, .pagination-links .pagination { margin: 0; }
        .pagination-links .page-link { border-color: #e1e6eb; color: #4361ee; min-width: 34px; padding: .38rem .62rem; text-align: center; }
        .pagination-links .page-item.active .page-link { background-color: #4361ee; border-color: #4361ee; }
        .pagination-links .page-item.disabled .page-link { color: #adb5bd; }
        @media (max-width: 767.98px) {
            .summary-card { min-height: 82px; padding: .75rem; }
            .summary-card strong { font-size: 1.45rem; }
            .pagination-footer { align-items: stretch; flex-direction: column; gap: .65rem; }
            .pagination-summary { text-align: center; }
            .pagination-links nav > div { justify-content: center !important; }
            .pagination-links .pagination { flex-wrap: wrap; justify-content: center; }
        }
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
                const output = e.originalEvent?.submitter?.value || 'download';
                if (!jenis || !tanggal || !guru || !tempat) return;
                const url = @json(url('/bimbingan/dokumen')) + '/' + encodeURIComponent(jenis)
                    + '?tanggal=' + encodeURIComponent(tanggal)
                    + '&pembimbing_id=' + encodeURIComponent(guru)
                    + '&tempat=' + encodeURIComponent(tempat)
                    + '&output=' + encodeURIComponent(output);
                if (output === 'print') window.open(url, '_blank');
                else window.location.href = url;
            });
        });
    </script>
@endsection

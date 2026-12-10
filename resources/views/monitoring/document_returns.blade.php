@extends('adminlte::page')

@section('title', 'Checklist Pengembalian Dokumen')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Checklist Pengembalian Dokumen</h1>
            <small class="text-muted">Monitoring kelengkapan pengembalian dokumen PKL</small>
        </div>
        <button type="button" class="btn btn-outline-secondary mt-2 mt-md-0 no-print" onclick="window.print()">
            <i class="fas fa-print mr-1"></i>Cetak Lembar
        </button>
    </div>
@endsection

@section('content')
    <div class="container-fluid pt-3">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible no-print"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
        @endif

        <div class="monitor-tabs no-print">
            <a href="{{ route('monitoring.document-returns', ['monitoring' => 1]) }}" class="monitor-tab {{ $monitoring === 1 ? 'active' : '' }}">
                <span class="tab-number">1</span><span><strong>Monitoring 1</strong><small>Laporan SPPD</small></span>
            </a>
            <a href="{{ route('monitoring.document-returns', ['monitoring' => 2]) }}" class="monitor-tab {{ $monitoring === 2 ? 'active' : '' }}">
                <span class="tab-number">2</span><span><strong>Monitoring 2</strong><small>Laporan SPPD dan Sertifikat</small></span>
            </a>
        </div>

        <div class="print-heading">
            <h3>LEMBAR CHECKLIST PENGEMBALIAN DOKUMEN MONITORING {{ $monitoring }}</h3>
            <p>{{ $monitoring === 1 ? 'Laporan SPPD' : 'Laporan SPPD dan Sertifikat' }}</p>
        </div>

        <div class="row summary-row no-print">
            <div class="col-md-4 mb-3"><div class="summary-box summary-blue"><i class="fas fa-users"></i><span>Total Penempatan<strong>{{ $summary['total'] }}</strong></span></div></div>
            <div class="col-md-4 mb-3"><div class="summary-box summary-green"><i class="fas fa-check-circle"></i><span>Dokumen Lengkap<strong>{{ $summary['lengkap'] }}</strong></span></div></div>
            <div class="col-md-4 mb-3"><div class="summary-box summary-orange"><i class="fas fa-hourglass-half"></i><span>Belum Lengkap<strong>{{ $summary['belum'] }}</strong></span></div></div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white no-print">
                <form method="GET" class="form-row align-items-end">
                    <input type="hidden" name="monitoring" value="{{ $monitoring }}">
                    <div class="col-lg-3 col-md-6 form-group mb-2"><label class="small">Cari Siswa</label><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Nama atau NIS"></div>
                    <div class="col-lg-2 col-md-6 form-group mb-2"><label class="small">Kelas</label><select name="kelas_id" class="form-control form-control-sm"><option value="">Semua Kelas</option>@foreach ($kelasList as $item)<option value="{{ $item->id }}" @selected(request('kelas_id') == $item->id)>{{ $item->nama_kelas }}</option>@endforeach</select></div>
                    <div class="col-lg-2 col-md-6 form-group mb-2"><label class="small">Pembimbing</label><select name="pembimbing_id" class="form-control form-control-sm"><option value="">Semua Pembimbing</option>@foreach ($pembimbingList as $item)<option value="{{ $item->id }}" @selected(request('pembimbing_id') == $item->id)>{{ $item->nama_pembimbing }}</option>@endforeach</select></div>
                    <div class="col-lg-2 col-md-6 form-group mb-2"><label class="small">Perusahaan</label><select name="perusahaan_id" class="form-control form-control-sm"><option value="">Semua Perusahaan</option>@foreach ($perusahaanList as $item)<option value="{{ $item->id }}" @selected(request('perusahaan_id') == $item->id)>{{ $item->nama_perusahaan }}</option>@endforeach</select></div>
                    <div class="col-lg-1 col-md-4 form-group mb-2"><label class="small">Status</label><select name="status" class="form-control form-control-sm"><option value="">Semua</option><option value="lengkap" @selected(request('status') === 'lengkap')>Lengkap</option><option value="belum" @selected(request('status') === 'belum')>Belum</option></select></div>
                    <div class="col-auto form-group mb-2"><button class="btn btn-sm btn-primary"><i class="fas fa-filter"></i></button></div>
                    <div class="col-auto form-group mb-2"><a href="{{ route('monitoring.document-returns', ['monitoring' => $monitoring]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo"></i></a></div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table checklist-table mb-0">
                        <thead><tr><th class="number-column">No</th><th>Siswa</th><th>Kelas</th><th>Tempat PKL</th><th>Pembimbing</th><th class="check-column">Laporan SPPD</th>@if ($monitoring === 2)<th class="check-column">Sertifikat</th>@endif<th>Tanggal Lengkap</th><th>Catatan</th><th class="action-column no-print">Aksi</th></tr></thead>
                        <tbody>
                            @forelse ($placements as $placement)
                                @php($checklist = $placement->documentReturnChecklist)
                                @php($sppdChecked = $monitoring === 1 ? $checklist?->monitoring_1_sppd : $checklist?->monitoring_2_sppd)
                                @php($receivedAt = $monitoring === 1 ? $checklist?->monitoring_1_received_at : $checklist?->monitoring_2_received_at)
                                <tr>
                                    <td class="text-center">{{ $placements->firstItem() + $loop->index }}</td>
                                    <td><strong>{{ $placement->siswa?->nama_siswa ?? '-' }}</strong><small class="d-block text-muted">NIS {{ $placement->siswa?->nis ?? '-' }}</small></td>
                                    <td>{{ $placement->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                                    <td>{{ $placement->perusahaan?->nama_perusahaan ?? '-' }}</td>
                                    <td>{{ $placement->pembimbing?->nama_pembimbing ?? '-' }}</td>
                                        <td class="text-center check-cell">
                                            <input type="hidden" name="monitoring_{{ $monitoring }}_sppd" value="0" form="checklist-{{ $placement->id }}">
                                            <input type="checkbox" name="monitoring_{{ $monitoring }}_sppd" value="1" class="document-check" form="checklist-{{ $placement->id }}" @checked($sppdChecked)>
                                            <span class="print-check">{{ $sppdChecked ? '✓' : '□' }}</span>
                                        </td>
                                        @if ($monitoring === 2)
                                            <td class="text-center check-cell"><input type="hidden" name="monitoring_2_sertifikat" value="0" form="checklist-{{ $placement->id }}"><input type="checkbox" name="monitoring_2_sertifikat" value="1" class="document-check" form="checklist-{{ $placement->id }}" @checked($checklist?->monitoring_2_sertifikat)><span class="print-check">{{ $checklist?->monitoring_2_sertifikat ? '✓' : '□' }}</span></td>
                                        @endif
                                        <td class="text-center"><span class="date-value">{{ $receivedAt?->format('d-m-Y') ?? '-' }}</span></td>
                                        <td><input type="text" name="catatan" value="{{ $checklist?->catatan }}" class="form-control form-control-sm note-input" maxlength="500" placeholder="Catatan" form="checklist-{{ $placement->id }}"><span class="print-note">{{ $checklist?->catatan ?: '-' }}</span></td>
                                        <td class="text-center no-print">
                                            <form id="checklist-{{ $placement->id }}" method="POST" action="{{ route('monitoring.document-returns.update', $placement) }}">
                                                @csrf @method('PUT')
                                                <input type="hidden" name="monitoring" value="{{ $monitoring }}">
                                                <button class="btn btn-sm btn-success" title="Simpan"><i class="fas fa-save"></i></button>
                                            </form>
                                        </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ $monitoring === 2 ? 10 : 9 }}" class="text-center text-muted py-5"><i class="fas fa-folder-open fa-2x d-block mb-2"></i>Data penempatan PKL tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($placements->hasPages())<div class="card-footer bg-white no-print">{{ $placements->links('pagination::bootstrap-4') }}</div>@endif
        </div>
    </div>
@endsection

@section('css')
    <style>
        .monitor-tabs { display: flex; gap: .8rem; margin-bottom: 1rem; }
        .monitor-tab { align-items: center; background: #fff; border: 1px solid #e1e6eb; border-radius: .6rem; color: #4b5563; display: flex; flex: 1; padding: .8rem 1rem; }
        .monitor-tab:hover { color: #4361ee; text-decoration: none; }
        .monitor-tab.active { border-color: #4361ee; box-shadow: 0 3px 10px rgba(67,97,238,.12); color: #334bc7; }
        .monitor-tab small, .monitor-tab strong { display: block; }
        .tab-number { align-items: center; background: #eaf0ff; border-radius: 50%; display: flex; flex: 0 0 38px; font-weight: 700; height: 38px; justify-content: center; margin-right: .7rem; }
        .summary-box { align-items: center; border-radius: .55rem; color: #fff; display: flex; min-height: 82px; padding: .9rem 1rem; }
        .summary-box i { font-size: 1.5rem; margin-right: .8rem; opacity: .8; }.summary-box span,.summary-box strong{display:block}.summary-box span{font-size:.78rem}.summary-box strong{font-size:1.5rem}.summary-blue{background:#4361ee}.summary-green{background:#20a779}.summary-orange{background:#e59019}
        .checklist-table { min-width: 1100px; }.checklist-table th{background:#f7f9fc;border-top:0;color:#64748b;font-size:.72rem;text-transform:uppercase;white-space:nowrap}.checklist-table td{font-size:.82rem;vertical-align:middle}.number-column{width:45px}.check-column{width:115px;text-align:center}.action-column{width:60px}.document-check{height:20px;width:20px}.print-check,.print-note,.print-heading{display:none}.note-input{min-width:130px}.pagination{margin-bottom:0}
        @media(max-width:767.98px){.monitor-tabs{flex-direction:column}}
        @media print {
            @page { size: landscape; margin: 10mm; }
            .main-header,.main-sidebar,.content-header,.main-footer,.no-print{display:none!important}.content-wrapper{margin:0!important}.content{padding:0!important}.container-fluid{padding:0!important}.card{box-shadow:none!important;border:0!important}.print-heading{display:block;text-align:center;margin-bottom:12px}.print-heading h3{font-size:15px;margin:0}.print-heading p{font-size:11px;margin:3px 0}.table-responsive{overflow:visible}.checklist-table{min-width:0;width:100%}.checklist-table th,.checklist-table td{border:1px solid #333!important;font-size:8px;padding:4px!important}.document-check,.note-input{display:none}.print-check,.print-note{display:inline}.print-check{font-size:14px}.date-value{white-space:nowrap}body{background:#fff}
        }
    </style>
@endsection

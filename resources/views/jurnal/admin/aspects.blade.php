@extends('adminlte::page')

@section('title', 'Aspek Penilaian Jurnal')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Aspek Penilaian Jurnal</h1>
            <small class="text-muted">Kelola aspek kompetensi berdasarkan jurusan dan aspek sikap siswa.</small>
        </div>
        <button type="button" class="btn btn-primary mt-2 mt-md-0" data-toggle="modal" data-target="#modalTambahAspek">
            <i class="fas fa-plus mr-1"></i>Tambah Aspek
        </button>
    </div>
@endsection

@section('content')
    <style>
        .aspect-card { border: 0; border-radius: .7rem; box-shadow: 0 .15rem .8rem rgba(0,0,0,.07); }
        .aspect-card .card-header { border: 0; border-radius: .7rem .7rem 0 0; }
        .stat-card { border: 0; border-radius: .7rem; overflow: hidden; box-shadow: 0 .15rem .8rem rgba(0,0,0,.06); }
        .stat-card .icon { font-size: 2rem; opacity: .22; }
        .aspect-table th { border-top: 0; color: #6c757d; font-size: .75rem; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
        .aspect-table td { vertical-align: middle; }
        .aspect-name-input { min-width: 260px; }
        .badge-soft-primary { color: #1d4ed8; background: #e8f0ff; }
        .badge-soft-success { color: #087443; background: #e3f7ed; }
        .badge-soft-secondary { color: #495057; background: #edf0f2; }
        .filter-label { font-size: .78rem; font-weight: 600; color: #6c757d; }
    </style>

    <div class="container-fluid pt-3">
        @include('jurnal.partials.alerts')

        @php
            $kompetensiCount = $aspects->where('jenis', 'kompetensi')->count();
            $sikapCount = $aspects->where('jenis', 'sikap')->count();
            $activeCount = $aspects->where('aktif', true)->count();
        @endphp

        <div class="row mb-3">
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card stat-card bg-primary text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Total Aspek</div><h2 class="mb-0">{{ $aspects->count() }}</h2></div><i class="fas fa-list-check icon"></i></div></div>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <div class="card stat-card bg-success text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Aspek Kompetensi</div><h2 class="mb-0">{{ $kompetensiCount }}</h2></div><i class="fas fa-tools icon"></i></div></div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card bg-info text-white h-100"><div class="card-body d-flex justify-content-between align-items-center"><div><div class="small text-uppercase">Aspek Sikap Aktif</div><h2 class="mb-0">{{ $sikapCount }} <small>/ {{ $activeCount }} aktif</small></h2></div><i class="fas fa-user-check icon"></i></div></div>
            </div>
        </div>

        <div class="card aspect-card mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div><h5 class="mb-1"><i class="fas fa-sliders-h text-primary mr-2"></i>Daftar Aspek Penilaian</h5><small class="text-muted">Edit langsung pada tabel, lalu tekan Simpan.</small></div>
                    <div class="d-flex mt-2 mt-md-0">
                        <select id="filterJenis" class="form-control form-control-sm mr-2"><option value="">Semua Jenis</option><option value="kompetensi">Kompetensi</option><option value="sikap">Sikap</option></select>
                        <select id="filterJurusan" class="form-control form-control-sm"><option value="">Semua Jurusan</option>@foreach($jurusanList as $jurusan)<option value="{{ $jurusan->id }}">{{ $jurusan->kode_jurusan ?: $jurusan->nama_jurusan }}</option>@endforeach</select>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover aspect-table mb-0" id="aspectTable">
                    <thead class="bg-light"><tr><th class="pl-4" style="width:70px">No.</th><th style="width:150px">Jenis</th><th style="width:180px">Jurusan</th><th>Nama Aspek</th><th style="width:90px">Urutan</th><th style="width:110px">Status</th><th class="text-right pr-4" style="width:180px">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($aspects as $aspect)
                        <tr data-jenis="{{ $aspect->jenis }}" data-jurusan="{{ $aspect->jurusan_id ?? '' }}">
                            <td class="pl-4 text-muted font-weight-bold">{{ $loop->iteration }}</td>
                            <td><span class="badge badge-soft-{{ $aspect->jenis === 'kompetensi' ? 'primary' : 'success' }} px-2 py-1"><i class="fas {{ $aspect->jenis === 'kompetensi' ? 'fa-tools' : 'fa-user-check' }} mr-1"></i>{{ ucfirst($aspect->jenis) }}</span></td>
                            <td><span class="badge badge-soft-secondary px-2 py-1">{{ $aspect->jurusan?->kode_jurusan ?: ($aspect->jurusan->nama_jurusan ?? 'Global / Semua Jurusan') }}</span></td>
                            <td>
                                <form id="edit-aspect-{{ $aspect->id }}" method="POST" action="{{ route('jurnal.aspects.update', $aspect) }}">@csrf @method('PUT')</form>
                                <input form="edit-aspect-{{ $aspect->id }}" name="nama_aspek" value="{{ $aspect->nama_aspek }}" class="form-control form-control-sm aspect-name-input">
                                <input form="edit-aspect-{{ $aspect->id }}" type="hidden" name="jenis" value="{{ $aspect->jenis }}">
                                <input form="edit-aspect-{{ $aspect->id }}" type="hidden" name="jurusan_id" value="{{ $aspect->jurusan_id }}">
                            </td>
                            <td><input form="edit-aspect-{{ $aspect->id }}" name="urutan" type="number" min="1" value="{{ $aspect->urutan }}" class="form-control form-control-sm text-center" style="width:75px"></td>
                            <td><div class="custom-control custom-switch"><input form="edit-aspect-{{ $aspect->id }}" type="hidden" name="aktif" value="0"><input form="edit-aspect-{{ $aspect->id }}" type="checkbox" name="aktif" value="1" class="custom-control-input" id="aktif-{{ $aspect->id }}" @checked($aspect->aktif)><label class="custom-control-label" for="aktif-{{ $aspect->id }}"></label></div></td>
                            <td class="text-right pr-4"><button form="edit-aspect-{{ $aspect->id }}" class="btn btn-sm btn-primary mr-1" title="Simpan perubahan" aria-label="Simpan perubahan"><i class="fas fa-save"></i></button><form class="d-inline" method="POST" action="{{ route('jurnal.aspects.destroy', $aspect) }}" onsubmit="return confirm('Hapus aspek ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" @disabled($aspect->scores()->exists()) title="{{ $aspect->scores()->exists() ? 'Aspek sudah digunakan' : 'Hapus aspek' }}" aria-label="Hapus aspek"><i class="fas fa-trash"></i></button></form></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5"><i class="fas fa-inbox fa-2x mb-2 d-block"></i>Belum ada aspek penilaian.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white text-muted small"><i class="fas fa-info-circle mr-1"></i>Aspek yang sudah digunakan tidak dapat dihapus. Gunakan status nonaktif jika tidak ingin menampilkannya pada form guru.</div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahAspek" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" action="{{ route('jurnal.aspects.store') }}" class="modal-content border-0 shadow">
                @csrf
                <div class="modal-header bg-primary text-white"><h5 class="modal-title"><i class="fas fa-plus-circle mr-2"></i>Tambah Aspek Penilaian</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
                <div class="modal-body">
                    <div class="alert alert-light border small"><i class="fas fa-lightbulb text-warning mr-1"></i>Pilih <strong>Sikap</strong> untuk aspek yang berlaku global. Pilih <strong>Kompetensi</strong> untuk aspek khusus jurusan.</div>
                    <div class="form-row"><div class="col-md-3 form-group"><label class="filter-label">Jenis</label><select name="jenis" id="jenisTambah" class="form-control" required><option value="kompetensi">Kompetensi</option><option value="sikap">Sikap</option></select></div><div class="col-md-4 form-group"><label class="filter-label">Jurusan</label><select name="jurusan_id" id="jurusanTambah" class="form-control"><option value="">Global / Semua Jurusan</option>@foreach($jurusanList as $jurusan)<option value="{{ $jurusan->id }}">{{ $jurusan->kode_jurusan ?: $jurusan->nama_jurusan }}</option>@endforeach</select></div><div class="col-md-3 form-group"><label class="filter-label">Urutan</label><input name="urutan" type="number" min="1" value="1" class="form-control" required></div><div class="col-md-12 form-group"><label class="filter-label">Nama Aspek</label><input name="nama_aspek" class="form-control" placeholder="Contoh: Disiplin waktu" required></div></div>
                </div>
                <div class="modal-footer bg-light"><button type="button" class="btn btn-light border" data-dismiss="modal">Batal</button><button class="btn btn-primary" title="Simpan aspek" aria-label="Simpan aspek"><i class="fas fa-save"></i></button></div>
            </form>
        </div>
    </div>
@endsection

@push('js')
<script>
    (function () {
        const jenis = document.getElementById('filterJenis');
        const jurusan = document.getElementById('filterJurusan');
        const rows = document.querySelectorAll('#aspectTable tbody tr[data-jenis]');
        function filterRows() {
            rows.forEach(row => {
                row.style.display = ((!jenis.value || row.dataset.jenis === jenis.value) && (!jurusan.value || row.dataset.jurusan === jurusan.value)) ? '' : 'none';
            });
        }
        jenis.addEventListener('change', filterRows); jurusan.addEventListener('change', filterRows);
        const jenisTambah = document.getElementById('jenisTambah');
        const jurusanTambah = document.getElementById('jurusanTambah');
        function toggleJurusan() { jurusanTambah.disabled = jenisTambah.value === 'sikap'; if (jenisTambah.value === 'sikap') jurusanTambah.value = ''; }
        jenisTambah.addEventListener('change', toggleJurusan); toggleJurusan();
    })();
</script>
@endpush

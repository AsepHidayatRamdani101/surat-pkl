@extends('adminlte::page')

@section('title', $dokumen['judul'])

@section('content_header')
    <div>
        <h1 class="m-0">{{ $dokumen['judul'] }}</h1>
        <small class="text-muted">Dokumen Sidang PKL</small>
    </div>
@endsection

@section('content')
    <div class="container-fluid pt-3">
        <div class="card document-card shadow-sm border-0">
            <div class="card-header bg-white document-header">
                <span class="document-icon"><i class="{{ $dokumen['ikon'] }}"></i></span>
                <div><h5 class="mb-1">{{ $dokumen['judul'] }}</h5><p class="mb-0 text-muted">{{ $dokumen['deskripsi'] }}</p></div>
            </div>
            <div class="card-body">
                <form method="GET" class="filter-card mb-3">
                    <div class="form-row align-items-end">
                        <div class="col-12 col-md-2 form-group mb-2">
                            <label for="tanggal_dari" class="small mb-1">Tanggal dari</label>
                            <input type="date" name="tanggal_dari" id="tanggal_dari" class="form-control form-control-sm" value="{{ $filters['tanggal_dari'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-2 form-group mb-2">
                            <label for="tanggal_sampai" class="small mb-1">Tanggal sampai</label>
                            <input type="date" name="tanggal_sampai" id="tanggal_sampai" class="form-control form-control-sm" value="{{ $filters['tanggal_sampai'] ?? '' }}">
                        </div>
                        <div class="col-12 col-md-3 form-group mb-2">
                            <label for="filter_ruangan" class="small mb-1">Ruangan</label>
                            <select name="ruangan_sidang_id" id="filter_ruangan" class="form-control form-control-sm">
                                <option value="">Semua Ruangan</option>
                                @foreach ($ruangan as $item)
                                    <option value="{{ $item->id }}" @selected((string) ($filters['ruangan_sidang_id'] ?? '') === (string) $item->id)>{{ $item->nama_ruangan }}{{ $item->lokasi ? ' — '.$item->lokasi : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-3 form-group mb-2">
                            <label for="filter_pembimbing" class="small mb-1">Pembimbing/Penguji</label>
                            <select name="pembimbing_id" id="filter_pembimbing" class="form-control form-control-sm">
                                <option value="">Semua Pembimbing/Penguji</option>
                                @foreach ($pembimbingList as $item)
                                    <option value="{{ $item->id }}" @selected((string) ($filters['pembimbing_id'] ?? '') === (string) $item->id)>{{ $item->nama_pembimbing }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-auto form-group mb-2">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter mr-1"></i>Filter</button>
                            <a href="{{ route('sidang.jadwal.dokumen.form', $jenis) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-undo mr-1"></i>Reset</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr><th>No</th><th>Tanggal</th><th>Ruangan</th><th>Pembimbing/Penguji</th><th class="text-center">Peserta</th><th class="text-center">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($dokumenRows as $row)
                                @php
                                    $parameterDokumen = ['tanggal' => $row->tanggal->format('Y-m-d'), 'ruangan_sidang_id' => $row->ruangan->id, 'pembimbing_id' => $row->pembimbing->id];
                                    $urlDokumen = route('sidang.jadwal.dokumen', $jenis) . '?' . http_build_query($parameterDokumen);
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $row->tanggal->locale('id')->translatedFormat('d F Y') }}</td>
                                    <td>{{ $row->ruangan->nama_ruangan }}{{ $row->ruangan->lokasi ? ' — '.$row->ruangan->lokasi : '' }}</td>
                                    <td>{{ $row->pembimbing->nama_pembimbing ?? '-' }}</td>
                                    <td class="text-center">{{ $row->jumlah_peserta }}</td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ $urlDokumen }}&output=print" target="_blank" class="btn btn-outline-primary btn-sm"><i class="fas fa-print mr-1"></i>Print</a>
                                        <a href="{{ $urlDokumen }}&output=download" class="btn btn-success btn-sm"><i class="fas fa-download mr-1"></i>Download</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-folder-open mr-1"></i>Belum ada jadwal sidang sesuai filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white">
                <a href="{{ route('sidang.jadwal') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left mr-1"></i>Kembali ke Jadwal Sidang</a>
            </div>
        </div>
    </div>
@endsection

@section('css')
    <style>
        .document-card { border-radius: .65rem; overflow: hidden; }
        .document-header { align-items: center; display: flex; padding: 1.15rem 1.25rem; }
        .document-icon { align-items: center; background: #eaf0ff; border-radius: .65rem; color: #4361ee; display: flex; flex: 0 0 52px; font-size: 1.35rem; height: 52px; justify-content: center; margin-right: .9rem; }
        .document-header p { font-size: .82rem; }
        .filter-card { background: #f8f9fa; border: 1px solid #e5e7eb; border-radius: .5rem; padding: .85rem; }
        .table td, .table th { vertical-align: middle; }
    </style>
@endsection

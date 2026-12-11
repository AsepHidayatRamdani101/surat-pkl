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
        <div class="row justify-content-center">
            <div class="col-lg-7 col-xl-6">
                <div class="card document-card shadow-sm border-0">
                    <div class="card-header bg-white document-header">
                        <span class="document-icon"><i class="{{ $dokumen['ikon'] }}"></i></span>
                        <div><h5 class="mb-1">{{ $dokumen['judul'] }}</h5><p class="mb-0 text-muted">{{ $dokumen['deskripsi'] }}</p></div>
                    </div>
                    <form method="GET" action="{{ route('sidang.jadwal.dokumen', $jenis) }}">
                        <div class="card-body">
                            <div class="alert alert-light border"><i class="fas fa-info-circle text-primary mr-1"></i> Pilih tanggal dan ruangan yang telah memiliki jadwal sidang.</div>
                            <div class="form-group">
                                <label for="tanggal">Tanggal Sidang <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', request('tanggal')) }}" required>
                                @error('tanggal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group mb-0">
                                <label for="ruangan_sidang_id">Ruangan <span class="text-danger">*</span></label>
                                <select name="ruangan_sidang_id" id="ruangan_sidang_id" class="form-control @error('ruangan_sidang_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Ruangan --</option>
                                    @foreach ($ruangan as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('ruangan_sidang_id', request('ruangan_sidang_id')) === (string) $item->id)>{{ $item->nama_ruangan }}{{ $item->lokasi ? ' — '.$item->lokasi : '' }}</option>
                                    @endforeach
                                </select>
                                @error('ruangan_sidang_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="card-footer bg-white d-flex justify-content-between">
                            <a href="{{ route('sidang.jadwal') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
                            <div>
                                <button type="submit" name="output" value="print" formtarget="_blank" class="btn btn-outline-primary mr-1"><i class="fas fa-print mr-1"></i>Print Langsung</button>
                                <button type="submit" name="output" value="download" class="btn btn-success"><i class="fas fa-file-pdf mr-1"></i>Download PDF</button>
                            </div>
                        </div>
                    </form>
                </div>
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
    </style>
@endsection

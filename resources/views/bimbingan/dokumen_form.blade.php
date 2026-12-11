@extends('adminlte::page')

@section('title', $dokumen['judul'])

@section('content_header')
    <div>
        <h1 class="m-0">{{ $dokumen['judul'] }}</h1>
        <small class="text-muted">Dokumen Bimbingan PKL</small>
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
                    <form method="GET" action="{{ route('bimbingan.dokumen', $jenis) }}">
                        <div class="card-body">
                            <div class="alert alert-light border"><i class="fas fa-info-circle text-success mr-1"></i> Pilih tanggal dan guru yang telah memiliki jadwal bimbingan.</div>
                            <div class="form-group">
                                <label for="tanggal">Tanggal Bimbingan <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" id="tanggal" class="form-control @error('tanggal') is-invalid @enderror" value="{{ old('tanggal', request('tanggal')) }}" required>
                                @error('tanggal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group">
                                <label for="pembimbing_id">Guru Pembimbing <span class="text-danger">*</span></label>
                                <select name="pembimbing_id" id="pembimbing_id" class="form-control @error('pembimbing_id') is-invalid @enderror" required>
                                    <option value="">-- Pilih Guru Pembimbing --</option>
                                    @foreach ($pembimbingList as $item)
                                        <option value="{{ $item->id }}" @selected((string) old('pembimbing_id', request('pembimbing_id')) === (string) $item->id)>{{ $item->nama_pembimbing }}</option>
                                    @endforeach
                                </select>
                                @error('pembimbing_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-group mb-0">
                                <label for="tempat">Tempat <span class="text-danger">*</span></label>
                                <input type="text" name="tempat" id="tempat" class="form-control @error('tempat') is-invalid @enderror" value="{{ old('tempat', request('tempat', 'SMKN 8 Garut')) }}" maxlength="150" required>
                                @error('tempat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="card-footer bg-white d-flex justify-content-between">
                            <a href="{{ route('bimbingan.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i>Kembali</a>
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
        .document-icon { align-items: center; background: #e8f7f1; border-radius: .65rem; color: #169b70; display: flex; flex: 0 0 52px; font-size: 1.35rem; height: 52px; justify-content: center; margin-right: .9rem; }
        .document-header p { font-size: .82rem; }
    </style>
@endsection

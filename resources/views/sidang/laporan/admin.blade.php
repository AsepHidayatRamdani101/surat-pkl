@extends('adminlte::page')

@section('title', 'Monitoring Laporan Sidang')

@section('content')
    <div class="container-fluid pt-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert">&times;</button>
                {{ session('success') }}
            </div>
        @endif

        <div class="card sidang-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <span class="card-title-icon"><i class="fas fa-file-alt"></i></span>
                    <div>
                        <h4 class="mb-0">Monitoring Laporan Sidang</h4>
                        <small>Daftar berkas laporan PKL yang telah diupload siswa</small>
                    </div>
                </div>
                <span class="badge badge-primary px-3 py-2">{{ $laporan->count() }} berkas</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Siswa</th>
                                <th>Kelas</th>
                                <th>Judul Laporan</th>
                                <th>Format</th>
                                <th>Upload Terakhir</th>
                                <th class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($laporan as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="font-weight-bold">{{ $item->siswa?->nama_siswa ?? '-' }}</td>
                                    <td>{{ $item->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                                    <td>
                                        {{ $item->judul }}
                                        @if ($item->keterangan)
                                            <small class="d-block text-muted">{{ $item->keterangan }}</small>
                                        @endif
                                    </td>
                                    <td><span class="badge badge-{{ $item->tipe_file === 'pdf' ? 'danger' : 'warning' }}">{{ strtoupper($item->tipe_file) }}</span></td>
                                    <td>{{ $item->updated_at?->locale('id')->translatedFormat('d F Y H:i') }}</td>
                                    <td class="text-center text-nowrap">
                                        <a href="{{ route('sidang.laporan.admin.download', $item) }}" class="btn btn-sm btn-outline-primary" title="Download">
                                            <i class="fas fa-download mr-1"></i> Download
                                        </a>
                                        @if ($canDelete)
                                            <form action="{{ route('sidang.laporan.admin.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus laporan {{ addslashes($item->siswa?->nama_siswa ?? 'siswa') }}? Berkas tidak dapat dikembalikan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                    <i class="fas fa-trash mr-1"></i> Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada siswa yang mengupload laporan sidang.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')
    @include('sidang.partials.table_styles')
@endsection

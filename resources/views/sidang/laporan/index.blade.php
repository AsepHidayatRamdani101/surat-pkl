@extends('adminlte::page')

@section('title', 'Upload Laporan PKL')

@section('content')
    <div class="container pt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        {{ session('success') }}
                    </div>
                @endif

                <div class="card sidang-card">
                    <div class="card-header d-flex align-items-center">
                        <span class="card-title-icon"><i class="fas fa-file-upload"></i></span>
                        <div>
                            <h4>Upload Laporan PKL untuk Sidang</h4>
                            <small>Unggah laporan PKL Anda dalam format PDF atau PPT</small>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($laporan)
                            <div class="alert alert-info">
                                <i class="fas fa-file-{{ $laporan->tipe_file === 'pdf' ? 'pdf' : 'powerpoint' }} mr-1"></i>
                                Laporan sudah diupload: <strong>{{ $laporan->judul }}</strong>
                                ({{ strtoupper($laporan->tipe_file) }},
                                {{ $laporan->updated_at->locale('id')->translatedFormat('d F Y H:i') }})
                                <div class="mt-3">
                                    <a href="{{ route('sidang.laporan.download') }}" class="btn btn-sm btn-outline-primary mr-1">
                                        <i class="fas fa-download mr-1"></i> Download
                                    </a>
                                    <a href="{{ route('sidang.laporan.presentasi') }}" target="_blank"
                                        class="btn btn-sm btn-success">
                                        <i class="fas fa-play mr-1"></i> Presentasikan
                                    </a>
                                </div>
                                <div class="mt-2 text-muted">Upload ulang untuk mengganti berkas lama.</div>
                            </div>
                        @endif

                        <form id="formUploadLaporan" method="POST" action="{{ route('sidang.laporan.store') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label>Judul Laporan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('judul') is-invalid @enderror"
                                    name="judul" value="{{ old('judul', $laporan->judul ?? '') }}" required>
                                @error('judul')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>Berkas Laporan (PDF / PPT) <span class="text-danger">*</span></label>
                                <input type="file" id="fileLaporan" class="form-control-file @error('file') is-invalid @enderror"
                                    name="file" accept=".pdf,.ppt,.pptx" required>
                                <small class="form-text text-muted">Format: PDF, PPT, atau PPTX. Maksimal 20 MB.</small>
                                @error('file')
                                    <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="form-group">
                                <label>Keterangan</label>
                                <textarea class="form-control" name="keterangan" rows="2">{{ old('keterangan', $laporan->keterangan ?? '') }}</textarea>
                            </div>
                            <div id="uploadProgressWrap" class="d-none mb-3">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span id="uploadProgressLabel">Menyiapkan upload...</span>
                                    <span id="uploadProgressPercent">0%</span>
                                </div>
                                <div class="progress" style="height: 18px;">
                                    <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%;">0%</div>
                                </div>
                            </div>
                            <button type="submit" id="btnUploadLaporan" class="btn btn-primary">
                                <i class="fas fa-upload mr-1"></i>
                                {{ $laporan ? 'Upload Ulang Laporan' : 'Upload Laporan' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')
    @include('sidang.partials.table_styles')
@endsection

@section('js')
    @include('sweetalert::alert')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(function () {
            const form = document.getElementById('formUploadLaporan');
            const fileInput = document.getElementById('fileLaporan');
            const button = $('#btnUploadLaporan');
            const progressWrap = $('#uploadProgressWrap');
            const progressBar = $('#uploadProgressBar');
            const progressLabel = $('#uploadProgressLabel');
             const progressPercent = $('#uploadProgressPercent');
             const maxBytes = 20 * 1024 * 1024;
             let uploadFinished = false;
             const uploadButtonText = '<i class="fas fa-upload mr-1"></i> {{ $laporan ? 'Upload Ulang Laporan' : 'Upload Laporan' }}';

             function resetUploadUi() {
                 button.prop('disabled', false).html(uploadButtonText);
             }

             function reloadAfterSuccess() {
                 form.reset();
                 window.location.reload();
             }

            function showError(message) {
                Swal.fire({ icon: 'error', title: 'Upload gagal', text: message });
            }

            function validationMessage(xhr) {
                 let response = xhr.responseJSON || {};
                 if (!Object.keys(response).length && xhr.responseText) {
                     try { response = JSON.parse(xhr.responseText); } catch (error) { /* gunakan pesan umum */ }
                 }
                if (response.errors) {
                    return Object.values(response.errors).flat().join('\n');
                }
                return response.message || 'Berkas tidak dapat diupload. Silakan coba lagi.';
            }

            $('#formUploadLaporan').on('submit', function (event) {
                event.preventDefault();

                const file = fileInput.files[0];
                if (!file) {
                    showError('Silakan pilih berkas laporan terlebih dahulu.');
                    return;
                }
                if (file.size > maxBytes) {
                    showError('Ukuran berkas melebihi batas maksimal 20 MB.');
                    return;
                }

                const xhr = new XMLHttpRequest();
                const formData = new FormData(form);
                progressWrap.removeClass('d-none');
                progressBar.css('width', '0%').text('0%');
                progressPercent.text('0%');
                progressLabel.text('Mengupload berkas...');
                button.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengupload...');

                 xhr.open('POST', form.action, true);
                 xhr.timeout = 120000;
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.upload.addEventListener('progress', function (progressEvent) {
                    if (!progressEvent.lengthComputable) return;
                    const percent = Math.round((progressEvent.loaded / progressEvent.total) * 100);
                    progressBar.css('width', percent + '%').text(percent + '%');
                    progressPercent.text(percent + '%');
                    progressLabel.text(percent >= 100 ? 'Memproses berkas...' : 'Mengupload berkas...');
                });
                 xhr.onload = function () {
                     if (uploadFinished) return;
                     if (xhr.status >= 200 && xhr.status < 300) {
                         uploadFinished = true;
                         // Request sudah diterima dan disimpan server. Pastikan UI
                         // menampilkan selesai meskipun event progress terakhir
                         // belum sempat mencapai 100%.
                         progressBar.removeClass('progress-bar-animated').addClass('bg-success').css('width', '100%').text('100%');
                         progressPercent.text('100%');
                         progressLabel.text('Upload berhasil. Memuat ulang halaman...');
                         const successPopup = (window.Swal && typeof window.Swal.fire === 'function')
                             ? window.Swal.fire({
                             icon: 'success',
                             title: 'Upload Berhasil',
                             text: 'Laporan PKL berhasil diupload.',
                             timer: 1800,
                             timerProgressBar: true,
                             showConfirmButton: false,
                             allowOutsideClick: false,
                         })
                             : Promise.resolve();
                         successPopup.then(reloadAfterSuccess);
                     } else {
                         resetUploadUi();
                         progressWrap.addClass('d-none');
                         showError(validationMessage(xhr));
                     }
                 };
                 xhr.onerror = function () {
                     if (uploadFinished) return;
                     resetUploadUi();
                     progressWrap.addClass('d-none');
                     showError('Koneksi terputus saat mengupload. Periksa jaringan dan coba kembali.');
                 };
                 xhr.ontimeout = function () {
                     if (uploadFinished) return;
                     resetUploadUi();
                     progressWrap.addClass('d-none');
                     showError('Upload membutuhkan waktu terlalu lama. Periksa koneksi dan coba kembali.');
                 };
                 xhr.onabort = function () {
                     if (uploadFinished) return;
                     resetUploadUi();
                     progressWrap.addClass('d-none');
                     showError('Upload dibatalkan. Silakan coba kembali.');
                 };
                xhr.send(formData);
            });
        });
    </script>
@endsection

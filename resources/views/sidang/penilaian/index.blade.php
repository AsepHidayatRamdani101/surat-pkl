@extends('adminlte::page')

@section('title', 'Penilaian Sidang PKL')

@section('content')
    <div class="container-fluid pt-4">
        <div class="card sidang-card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center my-1">
                    <span class="card-title-icon"><i class="fas fa-star"></i></span>
                    <div>
                        <h4>Penilaian Sidang PKL</h4>
                        <small>
                            @if ($role === 'panitia')
                                Input nilai per kriteria & generate sertifikat hasil sidang
                            @else
                                Input nilai sidang siswa bimbingan Anda sesuai kriteria
                            @endif
                        </small>
                    </div>
                </div>
                @if ($role === 'panitia')
                    <div class="my-1">
                        <button class="btn btn-success" id="btnGenerateSertifikat" disabled>
                            <i class="fas fa-certificate mr-1"></i> Generate Sertifikat Terpilih
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-body">
                @if ($kriteriaList->isEmpty())
                    <div class="alert alert-warning mb-0">
                        Belum ada kriteria sidang. Hubungi admin/panitia untuk menginput kriteria penilaian.
                    </div>
                @else
                    <div class="row mb-3" id="monitoringCards">
                        <div class="col-6 col-lg mb-2"><div class="monitor-card border-primary"><span>Total Siswa</span><strong id="monitorTotal">0</strong><i class="fas fa-users text-primary"></i></div></div>
                        <div class="col-6 col-lg mb-2"><div class="monitor-card border-info"><span>Sudah Upload Laporan</span><strong id="monitorLaporan">0</strong><i class="fas fa-file-upload text-info"></i></div></div>
                        <div class="col-6 col-lg mb-2"><div class="monitor-card border-success"><span>Nilai Lengkap</span><strong id="monitorLengkap">0</strong><i class="fas fa-check-circle text-success"></i></div></div>
                        <div class="col-6 col-lg mb-2"><div class="monitor-card border-warning"><span>Belum Lengkap</span><strong id="monitorBelum">0</strong><i class="fas fa-hourglass-half text-warning"></i></div></div>
                        <div class="col-6 col-lg mb-2"><div class="monitor-card border-purple"><span>Sertifikat Terbit</span><strong id="monitorSertifikat">0</strong><i class="fas fa-certificate text-purple"></i></div></div>
                    </div>
                    <div class="filter-penilaian mb-3">
                        <div class="form-row align-items-end">
                            <div class="col-md-3 form-group mb-2">
                                <label class="small mb-1">Cari Siswa</label>
                                <input type="text" class="form-control form-control-sm" id="filterNama" placeholder="Nama siswa...">
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <label class="small mb-1">Kelas</label>
                                <select class="form-control form-control-sm" id="filterKelas"><option value="">Semua Kelas</option></select>
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <label class="small mb-1">Laporan</label>
                                <select class="form-control form-control-sm" id="filterLaporan"><option value="">Semua</option><option value="ada">Sudah Upload</option><option value="belum">Belum Upload</option></select>
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <label class="small mb-1">Progres Nilai</label>
                                <select class="form-control form-control-sm" id="filterProgres"><option value="">Semua</option><option value="lengkap">Lengkap</option><option value="sebagian">Sebagian</option><option value="belum">Belum Dinilai</option></select>
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <label class="small mb-1">Sertifikat</label>
                                <select class="form-control form-control-sm" id="filterSertifikat"><option value="">Semua</option><option value="ada">Sudah Terbit</option><option value="belum">Belum Terbit</option></select>
                            </div>
                            <div class="col-md-auto form-group mb-2"><button type="button" class="btn btn-outline-secondary btn-sm" id="resetFilter"><i class="fas fa-undo mr-1"></i>Reset</button></div>
                        </div>
                        <small class="text-muted">Data monitoring diperbarui otomatis setelah nilai disimpan atau sertifikat dibuat. <strong id="monitorFiltered">Menampilkan semua siswa.</strong></small>
                    </div>
                    <table class="table table-striped table-hover" id="penilaianTable" style="width: 100%;">
                        <thead>
                            <tr>
                                @if ($role === 'panitia')
                                    <th style="width: 34px;" class="text-center">
                                        <input type="checkbox" id="checkAll">
                                    </th>
                                @endif
                                <th style="width: 50px;">No</th>
                                <th>Siswa</th>
                                <th>Kelas</th>
                                <th>Laporan</th>
                                <th style="width: 140px;">Progres Nilai</th>
                                <th style="width: 140px;">Nilai Akhir</th>
                                <th style="width: 130px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                    </table>
                @endif
            </div>
        </div>

        {{-- Modal input nilai --}}
        <div class="modal fade" id="modalNilai" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="nilaiModalTitle">Input Nilai Sidang</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="nilaiSiswaId">
                        <div id="laporanInfo" class="mb-3"></div>
                        <div id="statistikSiswa" class="row mb-3"></div>
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th style="width: 22%;">Kriteria</th>
                                    <th style="width: 8%;" class="text-center">Bobot</th>
                                    <th>Rubrik</th>
                                    <th style="width: 12%;">Nilai (0-100)</th>
                                    <th style="width: 25%;">Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($kriteriaList as $kriteria)
                                    <tr>
                                        <td>
                                            <strong>{{ $kriteria->nama_kriteria }}</strong>
                                            @if ($kriteria->deskripsi)
                                                <br><small class="text-muted">{{ $kriteria->deskripsi }}</small>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge badge-soft-primary px-2 py-1">{{ $kriteria->bobot }}%</span>
                                        </td>
                                        <td>
                                            @if ($kriteria->rubriks->isNotEmpty())
                                                @foreach ($kriteria->rubriks as $rubrik)
                                                    <span class="badge badge-rubrik" title="{{ $rubrik->deskripsi }}">
                                                        {{ $rubrik->label }}
                                                        <span class="text-muted">{{ $rubrik->nilai_min }}&ndash;{{ $rubrik->nilai_max }}</span>
                                                    </span>
                                                @endforeach
                                            @else
                                                <small class="text-muted">-</small>
                                            @endif
                                        </td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm nilai-input"
                                                data-kriteria="{{ $kriteria->id }}" min="0" max="100"
                                                step="0.01">
                                        </td>
                                        <td>
                                            <select class="form-control form-control-sm catatan-input"
                                                data-kriteria="{{ $kriteria->id }}">
                                                <option value="">-- Pilih catatan --</option>
                                                <option value="Sangat baik, menguasai materi dan menjawab dengan meyakinkan.">Sangat baik — menguasai materi</option>
                                                <option value="Baik, penyampaian jelas dan jawaban sesuai.">Baik — jelas dan sesuai</option>
                                                <option value="Cukup baik, tetapi masih perlu sedikit peningkatan.">Cukup — perlu sedikit peningkatan</option>
                                                <option value="Pemahaman materi masih perlu ditingkatkan.">Perlu meningkatkan pemahaman</option>
                                                <option value="Penyampaian dan ketepatan jawaban perlu diperbaiki.">Perlu memperbaiki penyampaian</option>
                                                <option value="Perlu bimbingan dan perbaikan lebih lanjut.">Perlu bimbingan lebih lanjut</option>
                                                <option value="Tidak ada catatan.">Tidak ada catatan</option>
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="text-right">
                            <span class="badge badge-pill badge-soft-primary py-2 px-3" style="font-size: 14px;">
                                Perkiraan Nilai Akhir: <strong id="previewNilaiAkhir">-</strong>
                            </span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-primary" id="btnSimpanNilai">
                            <i class="fas fa-save mr-1"></i> Simpan Nilai
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')
    @include('sidang.partials.table_styles')
    <style>
        .monitor-card { position: relative; min-height: 92px; padding: .8rem 3rem .7rem .85rem; border: 1px solid #e4e7eb; border-left-width: 4px; border-radius: .45rem; background: #fff; }
        .monitor-card span { display: block; color: #6c757d; font-size: .78rem; line-height: 1.2; }
        .monitor-card strong { display: block; font-size: 1.65rem; margin-top: .25rem; }
        .monitor-card i { position: absolute; right: .85rem; top: 50%; transform: translateY(-50%); font-size: 1.4rem; opacity: .8; }
        .border-purple { border-left-color: #6f42c1 !important; }
        .text-purple { color: #6f42c1 !important; }
        .filter-penilaian { background: #f8f9fa; border: 1px solid #e3e6ea; border-radius: .45rem; padding: .75rem .85rem .35rem; }
    </style>
@endsection

@section('js')
    @include('sidang.partials.table_scripts')
    <script>
        $(document).ready(function() {
            const isPanitia = @json($role === 'panitia');
            const bobotMap = @json($kriteriaList->pluck('bobot', 'id'));
            let dataCache = [];
            let kelasLoaded = false;

            if (!$('#penilaianTable').length) return;

            const nilaiLengkap = row => row.total_kriteria > 0 && row.kriteria_dinilai >= row.total_kriteria;
            const updateMonitoring = rows => {
                $('#monitorTotal').text(rows.length);
                $('#monitorLaporan').text(rows.filter(row => !!row.laporan).length);
                $('#monitorLengkap').text(rows.filter(nilaiLengkap).length);
                $('#monitorBelum').text(rows.filter(row => !nilaiLengkap(row)).length);
                $('#monitorSertifikat').text(rows.filter(row => !!row.sertifikat).length);
            };

            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex, row) {
                if (settings.nTable.id !== 'penilaianTable' || !row) return true;
                const kelas = $('#filterKelas').val();
                const laporan = $('#filterLaporan').val();
                const progres = $('#filterProgres').val();
                const sertifikat = $('#filterSertifikat').val();
                if (kelas && row.kelas !== kelas) return false;
                if (laporan === 'ada' && !row.laporan) return false;
                if (laporan === 'belum' && row.laporan) return false;
                if (progres === 'lengkap' && !nilaiLengkap(row)) return false;
                if (progres === 'sebagian' && !(row.kriteria_dinilai > 0 && !nilaiLengkap(row))) return false;
                if (progres === 'belum' && row.kriteria_dinilai > 0) return false;
                if (sertifikat === 'ada' && !row.sertifikat) return false;
                if (sertifikat === 'belum' && row.sertifikat) return false;
                return true;
            });

            const columns = [];
            if (isPanitia) {
                columns.push({
                    data: 'id',
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: id => `<input type="checkbox" class="check-siswa" value="${id}">`
                });
            }
            columns.push(
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    render: (data, type, row, meta) => meta.row + 1
                },
                {
                    data: 'nama_siswa',
                    render: nama => `<strong>${escapeHtml(nama)}</strong>`
                },
                { data: 'kelas', defaultContent: '-' },
                {
                    data: 'laporan',
                    orderable: false,
                    render: laporan => laporan
                        ? `<a href="${laporan.url}" target="_blank">
                            <i class="fas fa-file-${laporan.tipe_file === 'pdf' ? 'pdf text-danger' : 'powerpoint text-warning'} mr-1"></i>
                            ${escapeHtml(laporan.judul)}</a>`
                        : '<span class="text-muted">Belum upload</span>'
                },
                {
                    data: null,
                    orderable: false,
                    render: row => {
                        const lengkap = row.total_kriteria > 0 && row.kriteria_dinilai >= row.total_kriteria;
                        return `${row.kriteria_dinilai}/${row.total_kriteria} kriteria
                            ${lengkap ? '<i class="fas fa-check-circle text-success ml-1"></i>' : ''}`;
                    }
                },
                {
                    data: null,
                    orderable: false,
                    render: row => `${row.nilai_akhir !== null ? `<strong>${row.nilai_akhir}</strong>` : '-'}
                        ${row.sertifikat ? '<span class="badge badge-soft-success ml-1 px-2 py-1">Sertifikat</span>' : ''}`
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: 'text-center',
                    render: row => aksiButtons([
                        `<button type="button" class="btn btn-outline-primary btn-sm btnNilai" title="Input nilai"
                            data-id="${row.id}" style="width: auto; padding-left: 10px; padding-right: 10px;">
                            <i class="fas fa-pen mr-1"></i> Nilai</button>`,
                        ...(row.sertifikat && isPanitia ? [
                            `<a class="btn btn-outline-success btn-sm" title="Lihat sertifikat"
                                href="{{ url('sidang/sertifikat/cetak') }}/${row.id}" target="_blank">
                                <i class="fas fa-certificate"></i></a>`,
                            `<a class="btn btn-success btn-sm" title="Download sertifikat"
                                href="{{ url('sidang/sertifikat/download') }}/${row.id}">
                                <i class="fas fa-download"></i></a>`
                        ] : []),
                    ])
                }
            );

             const table = $('#penilaianTable').DataTable({
                 processing: true,
                 dom: 'lrtip',
                ajax: {
                    url: '{{ route('sidang.penilaian.data') }}',
                     dataSrc: function(response) {
                         dataCache = response.data || [];
                         updateMonitoring(dataCache);
                         if (!kelasLoaded) {
                             [...new Set(dataCache.map(row => row.kelas).filter(Boolean))].sort().forEach(kelas => {
                                 $('#filterKelas').append($('<option>', { value: kelas, text: kelas }));
                             });
                             kelasLoaded = true;
                         }
                         return dataCache;
                     }
                },
                ordering: false,
                columns: columns,
                 drawCallback: function() {
                     $('#checkAll').prop('checked', false);
                     $('#btnGenerateSertifikat').prop('disabled', true);
                     const api = this.api();
                     const tampil = api.rows({ search: 'applied' }).count();
                     $('#monitorFiltered').text(tampil === dataCache.length
                         ? 'Menampilkan semua siswa.'
                         : `Menampilkan ${tampil} dari ${dataCache.length} siswa.`);
                 }
             });

            $('#filterNama').on('input', function() { table.search(this.value).draw(); });
            $('#filterKelas, #filterLaporan, #filterProgres, #filterSertifikat').on('change', function() { table.draw(); });
            $('#resetFilter').on('click', function() {
                $('#filterNama').val('');
                $('#filterKelas, #filterLaporan, #filterProgres, #filterSertifikat').val('');
                table.search('').draw();
            });

            function hitungPreview() {
                let jumlah = 0, totalBobot = 0;
                $('.nilai-input').each(function() {
                    const nilai = parseFloat($(this).val());
                    if (isNaN(nilai)) return;
                    const bobot = parseInt(bobotMap[$(this).data('kriteria')]) || 0;
                    jumlah += nilai * bobot;
                    totalBobot += bobot;
                });
                $('#previewNilaiAkhir').text(totalBobot > 0 ? (jumlah / totalBobot).toFixed(2) : '-');
            }

            $(document).on('input', '.nilai-input', hitungPreview);

             $(document).on('click', '.btnNilai', function() {
                const row = dataCache.find(item => item.id === $(this).data('id'));
                if (!row) return;

                $('#nilaiSiswaId').val(row.id);
                $('#nilaiModalTitle').text(`Input Nilai Sidang — ${row.nama_siswa}`);
                 $('#laporanInfo').html(row.laporan
                    ? `<div class="alert alert-light border mb-0 py-2">
                        <i class="fas fa-file-${row.laporan.tipe_file === 'pdf' ? 'pdf text-danger' : 'powerpoint text-warning'} mr-1"></i>
                        Laporan: <a href="${row.laporan.url}" target="_blank">${escapeHtml(row.laporan.judul)}</a></div>`
                     : '<div class="alert alert-warning mb-0 py-2">Siswa belum mengupload laporan PKL.</div>');

                 const stats = row.statistik || {};
                 const pembekalan = stats.pembekalan || {};
                 const pelaksanaan = stats.pelaksanaan || {};
                 const statCard = (title, icon, color, items) => `
                     <div class="col-md-6 mb-2">
                         <div class="border rounded p-2 h-100">
                             <div class="font-weight-bold text-${color} mb-2"><i class="fas fa-${icon} mr-1"></i>${title}</div>
                             <div class="row small">
                                 ${items.map(item => `<div class="col-6 mb-1"><span class="text-muted">${item[0]}</span><br><strong>${item[1]}</strong></div>`).join('')}
                             </div>
                         </div>
                     </div>`;
                 $('#statistikSiswa').html(
                     statCard('Pembekalan PKL', 'book-open', 'primary', [
                         ['Hadir', pembekalan.hadir ?? 0], ['Izin / Sakit / Alpa', `${pembekalan.izin ?? 0} / ${pembekalan.sakit ?? 0} / ${pembekalan.alpa ?? 0}`],
                         ['Tugas dinilai', pembekalan.tugas_dinilai ?? 0], ['Rata-rata tugas', pembekalan.tugas_rata ?? '-'], ['Sikap terakhir', pembekalan.sikap ?? '-']
                      ]) +
                      statCard('Pelaksanaan PKL', 'briefcase', 'success', [
                          ['Hadir (selfie datang)', pelaksanaan.hadir ?? 0], ['Selfie pulang', pelaksanaan.pulang ?? 0],
                          ['Terlambat', pelaksanaan.terlambat ?? 0],
                          ['Resume bulanan', pelaksanaan.resume ?? 0], ['Upload jurnal/absensi', pelaksanaan.jurnal ?? 0], ['Rata-rata praktik', pelaksanaan.nilai_praktik ?? '-']
                      ])
                 );

                 $('.nilai-input').val('');
                 $('.catatan-input').each(function() {
                     $(this).find('option[data-custom="1"]').remove();
                     $(this).val('');
                 });
                 Object.entries(row.nilai || {}).forEach(([kriteriaId, item]) => {
                     $(`.nilai-input[data-kriteria="${kriteriaId}"]`).val(item.nilai);
                     const catatanSelect = $(`.catatan-input[data-kriteria="${kriteriaId}"]`);
                     const catatan = item.catatan ?? '';
                     if (catatan && !catatanSelect.find('option').filter(function() { return this.value === catatan; }).length) {
                         catatanSelect.append($('<option>', {
                             value: catatan,
                             text: catatan,
                             'data-custom': '1',
                         }));
                     }
                     catatanSelect.val(catatan);
                 });
                hitungPreview();
                $('#modalNilai').modal('show');
            });

            $('#btnSimpanNilai').on('click', function() {
                const nilai = [];
                $('.nilai-input').each(function() {
                    const value = $(this).val();
                    if (value === '') return;
                    const kriteriaId = $(this).data('kriteria');
                    nilai.push({
                        kriteria_sidang_id: kriteriaId,
                        nilai: value,
                        catatan: $(`.catatan-input[data-kriteria="${kriteriaId}"]`).val() || null,
                    });
                });

                if (!nilai.length) {
                    Swal.fire('Perhatian', 'Isi minimal satu nilai kriteria.', 'warning');
                    return;
                }

                $.post('{{ route('sidang.penilaian.store') }}', {
                        siswa_id: $('#nilaiSiswaId').val(),
                        nilai: nilai,
                    })
                    .done(() => {
                        $('#modalNilai').modal('hide');
                        table.ajax.reload(null, false);
                        Swal.fire('Berhasil', 'Nilai sidang tersimpan.', 'success');
                    })
                    .fail(xhr => Swal.fire('Gagal',
                        xhr.responseJSON?.message || 'Nilai tidak dapat disimpan.', 'error'));
            });

            if (isPanitia) {
                $(document).on('change', '#checkAll', function() {
                    $('.check-siswa').prop('checked', this.checked).trigger('change');
                });

                $(document).on('change', '.check-siswa', function() {
                    $('#btnGenerateSertifikat').prop('disabled', !$('.check-siswa:checked').length);
                });

                $('#btnGenerateSertifikat').on('click', function() {
                    const ids = $('.check-siswa:checked').map(function() { return $(this).val(); }).get();
                    if (!ids.length) return;

                    Swal.fire({
                        title: `Generate sertifikat untuk ${ids.length} siswa?`,
                        text: 'Hanya siswa dengan nilai lengkap di semua kriteria yang diproses.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, generate',
                        cancelButtonText: 'Batal'
                    }).then(result => {
                        if (!result.isConfirmed) return;
                        $.post('{{ route('sidang.sertifikat.generate') }}', { siswa_ids: ids })
                            .done(response => {
                                table.ajax.reload(null, false);
                                Swal.fire('Selesai', response.message, 'success');
                            })
                            .fail(xhr => Swal.fire('Gagal',
                                xhr.responseJSON?.message || 'Sertifikat tidak dapat digenerate.', 'error'));
                    });
                });
            }
        });
    </script>
@endsection

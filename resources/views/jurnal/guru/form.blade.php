@extends('adminlte::page')

@section('title', 'Input Nilai Jurnal')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Penilaian Jurnal PKL</h1>
            <small class="text-muted">{{ $siswa->nama_siswa }} · {{ $siswa->nis }} · {{ $siswa->kelas->nama_kelas ?? '-' }}</small>
        </div>
        <span class="badge badge-primary px-3 py-2 mt-2 mt-md-0">
            {{ [9 => 'September', 10 => 'Oktober', 11 => 'November'][$month] }} 2026
        </span>
    </div>
@endsection

@section('content')
    <style>
        .jurnal-card { border: 0; border-radius: .65rem; box-shadow: 0 .15rem .75rem rgba(0,0,0,.07); }
        .jurnal-card .card-header { border: 0; border-radius: .65rem .65rem 0 0; }
        .jurnal-card .table { margin-bottom: 0; }
        .jurnal-card .table th { border-top: 0; font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; white-space: nowrap; }
        .jurnal-card .table td { vertical-align: middle; }
        .nilai-input { width: 120px; margin: 0 auto; text-align: center; font-weight: 600; }
        .catatan-input { min-width: 260px; }
        .aspect-number { width: 30px; height: 30px; line-height: 30px; border-radius: 50%; background: #eef4ff; color: #2463eb; text-align: center; font-weight: 700; }
        .table-striped tbody tr:nth-of-type(odd) { background-color: rgba(0,0,0,.018); }
    </style>

    <div class="container-fluid pt-3">
        @include('jurnal.partials.alerts')

        @if(!$canInputDirect && !$hasExistingData && !$submission)
            <div class="alert alert-info"><i class="fas fa-info-circle mr-1"></i>Anda dapat melihat jurnal siswa. Untuk membuat nilai tanpa menunggu pengajuan siswa, admin harus mengaktifkan izin input langsung untuk akun Anda.</div>
        @elseif(!$canInputDirect)
            <div class="alert alert-secondary"><i class="fas fa-user-edit mr-1"></i>Anda dapat mengedit data jurnal yang sudah ada dan memproses pengajuan siswa. Input langsung tanpa pengajuan memerlukan izin admin.</div>
        @endif

        @if($submission?->status === 'pending')
            <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap">
                <div class="w-100 mb-2"><i class="fas fa-clock mr-1"></i>Siswa mengirim nilai bulan ini pada {{ optional($submission->dikirim_at)->format('d/m/Y H:i') }}. Periksa nilai di bawah, lalu setujui agar masuk ke jurnal resmi.</div>
                <form method="POST" action="{{ route('jurnal.approve', $siswa) }}" class="w-100 approval-form">@csrf<input type="hidden" name="bulan" value="{{ $month }}"><label class="font-weight-bold mb-1">Catatan keseluruhan guru</label><textarea name="catatan" id="approval-catatan" rows="2" class="form-control mb-2" maxlength="5000" placeholder="Tulis catatan umum untuk jurnal bulan ini...">{{ old('catatan') }}</textarea><div class="mb-2"><span class="small text-muted mr-2">Catatan cepat:</span><button type="button" class="btn btn-sm btn-outline-secondary mr-1 mb-1 quick-note" data-target="approval-catatan" data-note="Pelaksanaan jurnal dan sikap kerja sangat baik.">Sangat baik</button><button type="button" class="btn btn-sm btn-outline-secondary mr-1 mb-1 quick-note" data-target="approval-catatan" data-note="Pelaksanaan jurnal sudah baik dan konsisten.">Baik</button><button type="button" class="btn btn-sm btn-outline-secondary mr-1 mb-1 quick-note" data-target="approval-catatan" data-note="Nilai jurnal sudah diperiksa dan dapat dilanjutkan.">Sudah diperiksa</button><button type="button" class="btn btn-sm btn-outline-secondary mb-1 quick-note" data-target="approval-catatan" data-note="Pertahankan kedisiplinan dan tingkatkan konsistensi pelaksanaan jurnal.">Perlu ditingkatkan</button></div><button type="submit" class="btn btn-success approval-submit"><i class="fas fa-check mr-1"></i>Approve Nilai Siswa</button></form>
            </div>
        @elseif($submission?->status === 'approved')
            <div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i>Pengajuan siswa untuk bulan ini sudah disetujui dan masuk ke jurnal resmi.</div>
        @endif

        <form method="GET" action="{{ route('jurnal.edit', $siswa) }}" class="mb-3">
            <div class="card jurnal-card">
                <div class="card-body py-3 d-flex align-items-center flex-wrap">
                    <label class="font-weight-bold mr-3 mb-2 mb-md-0">Bulan penilaian</label>
                    <select name="bulan" class="form-control" style="max-width: 220px" onchange="this.form.submit()">
                        @foreach([9 => 'September', 10 => 'Oktober', 11 => 'November'] as $m => $label)
                            <option value="{{ $m }}" @selected($month === $m)>{{ $label }} 2026</option>
                        @endforeach
                    </select>
                    <span class="text-muted small ml-md-3 mt-2 mt-md-0">Pilih bulan untuk mengisi seluruh aspek penilaian.</span>
                </div>
            </div>
        </form>

        <form method="POST" action="{{ route('jurnal.save', $siswa) }}">
            @csrf
            <input type="hidden" name="bulan" value="{{ $month }}">

            @foreach(['kompetensi' => ['title' => 'Penilaian Kompetensi', 'icon' => 'fa-tools', 'color' => 'primary'], 'sikap' => ['title' => 'Penilaian Sikap', 'icon' => 'fa-user-check', 'color' => 'success']] as $jenis => $config)
                <div class="card jurnal-card mb-4">
                    <div class="card-header bg-{{ $config['color'] }} text-white py-3">
                        <h5 class="mb-0"><i class="fas {{ $config['icon'] }} mr-2"></i>{{ $config['title'] }}</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th class="pl-4" style="width: 55px">No.</th>
                                    <th>Aspek Penilaian</th>
                                    <th class="text-center" style="width: 160px">Nilai (0–100)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($aspects->where('jenis', $jenis) as $aspect)
                                    @php($aspectScore = $aspectScores[$aspect->id])
                                    @php($submittedAspect = data_get($submission?->data, 'aspek.'.$aspect->id, []))
                                    <tr>
                                        <td class="pl-4"><div class="aspect-number">{{ $loop->iteration }}</div></td>
                                        <td class="font-weight-600">{{ $aspect->nama_aspek }}</td>
                                        <td>
                                            <input type="number" name="aspek[{{ $aspect->id }}]" min="0" max="100" step="0.01" class="form-control nilai-input" placeholder="-" value="{{ old('aspek.'.$aspect->id, $submittedAspect['nilai'] ?? $aspectScore->nilai) }}" @disabled(!$canEditCurrent)>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-4">Belum ada aspek {{ $jenis }} aktif.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="card jurnal-card mb-4">
                <div class="card-body">
                    <label class="font-weight-bold">Catatan keseluruhan bulan ini <span class="text-muted font-weight-normal">(opsional)</span></label>
                    <textarea name="catatan" id="catatan-umum" rows="3" class="form-control" placeholder="Tulis catatan umum penilaian..." @disabled(!$canEditCurrent)>{{ old('catatan', $scores->firstWhere('bulan', $month)?->catatan) }}</textarea>
                    <div class="mt-2"><span class="small text-muted mr-2">Catatan cepat:</span><button type="button" class="btn btn-sm btn-outline-secondary mr-1 mb-1 quick-note" data-target="catatan-umum" data-note="Pelaksanaan jurnal dan sikap kerja sangat baik.">Sangat baik</button><button type="button" class="btn btn-sm btn-outline-secondary mr-1 mb-1 quick-note" data-target="catatan-umum" data-note="Pelaksanaan jurnal sudah baik dan konsisten.">Baik</button><button type="button" class="btn btn-sm btn-outline-secondary mr-1 mb-1 quick-note" data-target="catatan-umum" data-note="Nilai jurnal sudah diperiksa dan dapat dilanjutkan.">Sudah diperiksa</button><button type="button" class="btn btn-sm btn-outline-secondary mb-1 quick-note" data-target="catatan-umum" data-note="Pertahankan kedisiplinan dan tingkatkan konsistensi pelaksanaan jurnal.">Perlu ditingkatkan</button></div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-4 flex-wrap">
                <a href="{{ route('jurnal.index') }}" class="btn btn-light border mr-2 mb-2">Batal</a>
                <button name="aksi" value="draft" class="btn btn-outline-primary mr-2 mb-2" @disabled(!$canEditCurrent)><i class="fas fa-save mr-1"></i>Simpan Draft</button>
                <button name="aksi" value="finalize" class="btn btn-primary mb-2" @disabled(!$canEditCurrent)><i class="fas fa-lock mr-1"></i>Finalisasi Nilai</button>
            </div>
        </form>
    </div>
    <script>
        document.querySelectorAll('.quick-note').forEach(function (button) {
            button.addEventListener('click', function () {
                var target = document.getElementById(button.dataset.target);
                if (target) target.value = button.dataset.note;
            });
        });
        document.querySelectorAll('.approval-form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var submit = form.querySelector('.approval-submit');
                if (submit) {
                    submit.disabled = true;
                    submit.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Memproses...';
                }
            });
        });
    </script>
@endsection

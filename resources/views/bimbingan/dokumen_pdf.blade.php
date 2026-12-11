<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        @page { margin: 14mm 15mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11px; color: #111; }
        .header { text-align: center; border-bottom: 3px double #111; padding-bottom: 8px; margin-bottom: 16px; }
        .header h2, .header h3 { margin: 2px 0; }
        .header h2 { font-size: 16px; } .header h3 { font-size: 14px; }
        .title { text-align: center; font-size: 15px; font-weight: bold; text-decoration: underline; margin: 18px 0 14px; }
        .meta, .signatures { width: 100%; border-collapse: collapse; }
        .meta { margin-bottom: 14px; } .meta td { padding: 3px 2px; vertical-align: top; }
        .meta .label { width: 125px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data th, table.data td { border: 1px solid #222; padding: 6px 5px; vertical-align: middle; }
        table.data th { background: #e9eef5; text-align: center; }
        .center { text-align: center; } .signature-cell { height: 31px; }
        .statement { line-height: 1.65; text-align: justify; margin: 12px 0; }
        .signature-section { margin-top: 24px; page-break-inside: avoid; }
        .signatures { table-layout: fixed; }
        .signatures td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 8px; }
        .signature-pre, .signature-role { font-size: 10.5px; line-height: 1.25; text-align: center; }
        .signature-pre { height: 17px; }
        .signature-role { height: 18px; }
        .signature-space { height: 52px; } .small { font-size: 9px; }
        .signature-name { display: block; margin: 0; padding: 0; font-size: 10px; font-weight: bold; line-height: 1.15; text-decoration: underline; overflow-wrap: break-word; }
        .signature-nip { margin: 0; padding: 0; font-size: 9px; line-height: 1.15; white-space: nowrap; }
    </style>
</head>
<body>
    @include('partials.kop_surat_default', [
        'kopLogo' => public_path('LogoJabar.png'),
        'kopCenterWithPage' => true,
        'kopOuterStyle' => 'margin-top: 0;',
        'kopLogoWidth' => 82,
        'kopHrStyle' => 'margin-top: 8px; border: 1px solid #111827;',
    ])
    <div class="title">{{ strtoupper($judul) }}</div>
    <table class="meta">
        <tr><td class="label">Hari/Tanggal</td><td>: {{ $tanggal->locale('id')->translatedFormat('l, d F Y') }}</td></tr>
        <tr><td class="label">Guru Pembimbing</td><td>: {{ $pembimbing->nama_pembimbing }}</td></tr>
        <tr><td class="label">Tempat</td><td>: {{ $tempat }}</td></tr>
        <tr><td class="label">Waktu</td><td>: {{ substr((string) $slots->first()->jam_mulai, 0, 5) }}–{{ substr((string) $slots->last()->jam_selesai, 0, 5) }} WIB</td></tr>
        <tr><td class="label">Jumlah Siswa</td><td>: {{ $bookings->count() }} siswa</td></tr>
    </table>

    @if ($jenis === 'berita-acara')
        <p class="statement">Pada hari ini telah dilaksanakan kegiatan Bimbingan Praktik Kerja Lapangan (PKL) oleh
            <strong>{{ $pembimbing->nama_pembimbing }}</strong> di {{ $tempat }}. Kegiatan berlangsung sesuai jadwal
            dengan peserta sebagaimana tercantum di bawah ini.</p>
        <table class="data">
            <thead><tr><th style="width:5%">No</th><th style="width:16%">Waktu</th><th>Nama Siswa</th><th style="width:18%">Kelas</th><th style="width:28%">Catatan Kegiatan</th></tr></thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr><td class="center">{{ $loop->iteration }}</td><td class="center">{{ substr((string) $booking->slot_jam_mulai, 0, 5) }}–{{ substr((string) $booking->slot_jam_selesai, 0, 5) }}</td><td>{{ $booking->siswa?->nama_siswa ?? '-' }}</td><td class="center">{{ $booking->siswa?->kelas?->nama_kelas ?? '-' }}</td><td></td></tr>
                @empty
                    <tr><td colspan="5" class="center">Belum ada siswa terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="statement">Demikian berita acara ini dibuat dengan sebenarnya untuk digunakan sebagaimana mestinya.</p>
    @elseif ($jenis === 'hadir-pembimbing')
        <table class="data">
            <thead><tr><th style="width:6%">No</th><th>Nama Pembimbing</th><th style="width:25%">NIP</th><th style="width:22%">Jabatan</th><th style="width:20%">Tanda Tangan</th></tr></thead>
            <tbody>
                <tr><td class="center signature-cell">1</td><td>{{ $pembimbing->nama_pembimbing }}</td><td class="center">{{ $pembimbing->nip_pembimbing ?: '-' }}</td><td>{{ $pembimbing->jabatan_pembimbing ?: 'Guru Pembimbing PKL' }}</td><td></td></tr>
                @for ($i = 2; $i <= 5; $i++)<tr><td class="center signature-cell">{{ $i }}</td><td></td><td></td><td></td><td></td></tr>@endfor
            </tbody>
        </table>
    @else
        <table class="data">
            <thead><tr><th style="width:5%">No</th><th style="width:15%">Waktu</th><th style="width:15%">NIS</th><th>Nama Siswa</th><th style="width:16%">Kelas</th><th style="width:20%">Tanda Tangan</th></tr></thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr><td class="center signature-cell">{{ $loop->iteration }}</td><td class="center">{{ substr((string) $booking->slot_jam_mulai, 0, 5) }}–{{ substr((string) $booking->slot_jam_selesai, 0, 5) }}</td><td class="center">{{ $booking->siswa?->nis ?? '-' }}</td><td>{{ $booking->siswa?->nama_siswa ?? '-' }}</td><td class="center">{{ $booking->siswa?->kelas?->nama_kelas ?? '-' }}</td><td></td></tr>
                @empty
                    <tr><td colspan="6" class="center">Belum ada siswa terdaftar.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="signature-section">
        <table class="signatures"><tr>
            <td>
                <div class="signature-pre">Mengetahui,</div>
                <div class="signature-role">Kepala SMK Negeri 8 Garut</div>
                <div class="signature-space"></div>
                <span class="signature-name">{{ $sekolah?->nama_kepala_sekolah ?? '........................................' }}</span>
                <div class="signature-nip">NIP. {{ $sekolah?->nip_kepala_sekolah ?? '........................................' }}</div>
            </td>
            <td>
                <div class="signature-pre">&nbsp;</div>
                <div class="signature-role">Guru Pembimbing PKL</div>
                <div class="signature-space"></div>
                <span class="signature-name">{{ $pembimbing->nama_pembimbing }}</span>
                <div class="signature-nip">NIP. {{ $pembimbing->nip_pembimbing ?: '........................................' }}</div>
            </td>
            <td>
                <div class="signature-pre">Garut, {{ $tanggal->locale('id')->translatedFormat('d F Y') }}</div>
                <div class="signature-role">Panitia PKL</div>
                <div class="signature-space"></div>
                <span class="signature-name">........................................</span>
                <div class="signature-nip">NIP. ........................................</div>
            </td>
        </tr></table>
    </div>
</body>
</html>

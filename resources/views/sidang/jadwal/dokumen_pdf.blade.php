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
        .header h2 { font-size: 16px; }
        .header h3 { font-size: 14px; }
        .title { text-align: center; font-size: 15px; font-weight: bold; text-decoration: underline; margin: 18px 0 14px; }
        .meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta td { padding: 3px 2px; vertical-align: top; }
        .meta .label { width: 115px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data th, table.data td { border: 1px solid #222; padding: 6px 5px; vertical-align: middle; }
        table.data th { background: #e9eef5; text-align: center; font-weight: bold; }
        .center { text-align: center; }
        .signature-cell { height: 31px; }
        .statement { line-height: 1.65; text-align: justify; margin: 12px 0; }
        .signature-section { margin-top: 24px; page-break-inside: avoid; }
        .signatures { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .signatures td { width: 33.33%; text-align: center; vertical-align: top; padding: 0 8px; }
        .signature-pre, .signature-role { font-size: 10.5px; line-height: 1.25; text-align: center; }
        .signature-pre { height: 17px; }
        .signature-role { height: 18px; }
        .signature-space { height: 52px; }
        .signature-name { display: block; margin: 0; padding: 0; font-size: 10px; font-weight: bold; line-height: 1.15; text-decoration: underline; overflow-wrap: break-word; }
        .signature-nip { margin: 0; padding: 0; font-size: 9px; line-height: 1.15; white-space: nowrap; }
        .small { font-size: 9px; }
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
        <tr><td class="label">Ruangan</td><td>: {{ $ruangan->nama_ruangan }}{{ $ruangan->lokasi ? ' — ' . $ruangan->lokasi : '' }}</td></tr>
        <tr><td class="label">Waktu</td><td>: {{ substr((string) $jadwal->first()->jam_mulai, 0, 5) }}–{{ substr((string) $jadwal->last()->jam_selesai, 0, 5) }} WIB</td></tr>
        <tr><td class="label">Jumlah Peserta</td><td>: {{ $jadwal->count() }} siswa</td></tr>
    </table>

    @if ($jenis === 'berita-acara')
        <p class="statement">
            Pada hari ini, {{ $tanggal->locale('id')->translatedFormat('l') }}, tanggal
            {{ $tanggal->locale('id')->translatedFormat('d F Y') }}, telah dilaksanakan Sidang Praktik Kerja
            Lapangan (PKL) di {{ $ruangan->nama_ruangan }}. Pelaksanaan sidang berlangsung sesuai jadwal
            dengan peserta dan penguji sebagaimana tercantum di bawah ini.
        </p>
        <table class="data">
            <thead><tr><th style="width: 5%">No</th><th style="width: 15%">Waktu</th><th>Nama Siswa</th><th style="width: 17%">Kelas</th><th style="width: 26%">Penguji</th></tr></thead>
            <tbody>
                @foreach ($jadwal as $item)
                    <tr>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td class="center">{{ substr((string) $item->jam_mulai, 0, 5) }}–{{ substr((string) $item->jam_selesai, 0, 5) }}</td>
                        <td>{{ $item->siswa?->nama_siswa ?? '-' }}</td>
                        <td class="center">{{ $item->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $item->pembimbing?->nama_pembimbing ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="statement">Demikian berita acara ini dibuat dengan sebenarnya untuk dapat digunakan sebagaimana mestinya.</p>
    @elseif ($jenis === 'hadir-penguji')
        <table class="data">
            <thead><tr><th style="width: 6%">No</th><th>Nama Penguji</th><th style="width: 24%">NIP</th><th style="width: 22%">Jabatan</th><th style="width: 20%">Tanda Tangan</th></tr></thead>
            <tbody>
                @foreach ($penguji as $item)
                    <tr>
                        <td class="center signature-cell">{{ $loop->iteration }}</td>
                        <td>{{ $item->nama_pembimbing }}</td>
                        <td class="center">{{ $item->nip_pembimbing ?: '-' }}</td>
                        <td>{{ $item->jabatan_pembimbing ?: 'Penguji Sidang' }}</td>
                        <td></td>
                    </tr>
                @endforeach
                @for ($i = $penguji->count(); $i < 5; $i++)
                    <tr><td class="center signature-cell">{{ $i + 1 }}</td><td></td><td></td><td></td><td></td></tr>
                @endfor
            </tbody>
        </table>
    @else
        <table class="data">
            <thead><tr><th style="width: 5%">No</th><th style="width: 13%">Waktu</th><th style="width: 15%">NIS</th><th>Nama Siswa</th><th style="width: 15%">Kelas</th><th style="width: 20%">Tanda Tangan</th></tr></thead>
            <tbody>
                @foreach ($jadwal as $item)
                    <tr>
                        <td class="center signature-cell">{{ $loop->iteration }}</td>
                        <td class="center">{{ substr((string) $item->jam_mulai, 0, 5) }}–{{ substr((string) $item->jam_selesai, 0, 5) }}</td>
                        <td class="center">{{ $item->siswa?->nis ?? '-' }}</td>
                        <td>{{ $item->siswa?->nama_siswa ?? '-' }}</td>
                        <td class="center">{{ $item->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                        <td></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="signature-section">
        <table class="signatures">
            <tr>
                <td>
                    <div class="signature-pre">Mengetahui,</div>
                    <div class="signature-role">Kepala SMK Negeri 8 Garut</div>
                    <div class="signature-space"></div>
                    <span class="signature-name">{{ $sekolah?->nama_kepala_sekolah ?? '........................................' }}</span>
                    <div class="signature-nip">NIP. {{ $sekolah?->nip_kepala_sekolah ?? '........................................' }}</div>
                </td>
                <td>
                    <div class="signature-pre">&nbsp;</div>
                    <div class="signature-role">Penguji Sidang PKL</div>
                    <div class="signature-space"></div>
                    <span class="signature-name">{{ $penguji->first()?->nama_pembimbing ?? '........................................' }}</span>
                    <div class="signature-nip">NIP. {{ $penguji->first()?->nip_pembimbing ?: '........................................' }}</div>
                </td>
                <td>
                    <div class="signature-pre">Garut, {{ $tanggal->locale('id')->translatedFormat('d F Y') }}</div>
                    <div class="signature-role">Panitia Sidang PKL</div>
                    <div class="signature-space"></div>
                    <span class="signature-name">........................................</span>
                    <div class="signature-nip">NIP. ........................................</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>

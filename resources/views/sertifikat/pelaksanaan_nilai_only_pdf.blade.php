<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nilai Sertifikat PKL</title>
    <style>
        @foreach (($customFontFaces ?? []) as $fontFace)
            @font-face { font-family: '{{ $fontFace['name'] }}'; src: url('{{ $fontFace['src'] }}'); font-style: normal; font-weight: 100 900; }
        @endforeach
        @page { size: A4 landscape; margin: 0; }
        html, body { margin: 0; padding: 0; width: 297mm; height: 210mm; background: transparent; }
        .value-only { position: absolute; left: 0; width: 100%; text-align: center; white-space: nowrap; }
    </style>
</head>
<body>
    @php
        $layout = $designLayout ?? [];
        $periodLayout = $layout['pkl_period'] ?? ['y' => 63, 'size' => 13, 'font' => ($fontFamily ?? 'Georgia, serif'), 'weight' => 400, 'italic' => false, 'color' => '#1f2937'];
        // Nilai ditempatkan tepat di bawah teks periode PKL pada halaman depan.
        // Tidak ada background, border, identitas, atau elemen tanda tangan yang dicetak.
        $valueTop = (float) ($periodLayout['y'] ?? 63) + 4.2;
        $valueSize = $periodLayout['size'] ?? 13;
        $valueFont = $periodLayout['font'] ?? ($fontFamily ?? 'Georgia, serif');
        $valueWeight = $periodLayout['weight'] ?? 400;
        $valueStyle = !empty($periodLayout['italic']) ? 'italic' : 'normal';
        $valueColor = $periodLayout['color'] ?? '#1f2937';
        $nilai = (float) $sertifikatSidang->nilai_akhir;
        $nilai = fmod($nilai, 1) === 0.0 ? (int) $nilai : rtrim(rtrim(number_format($nilai, 2, '.', ''), '0'), '.');
    @endphp
    <div class="value-only" style="top:{{ $valueTop }}%;font-size:{{ $valueSize }}px;font-family:{!! $valueFont !!};font-weight:{{ $valueWeight }};font-style:{{ $valueStyle }};color:{{ $valueColor }};">
        Nilai Akhir: {{ $nilai }} &nbsp;&mdash;&nbsp; Predikat: {{ $sertifikatSidang->predikat }}
    </div>
</body>
</html>

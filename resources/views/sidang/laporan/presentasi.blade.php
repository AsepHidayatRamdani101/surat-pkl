<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Presentasi — {{ $laporan->judul }}</title>
    <style>
        html, body, .stage { height: 100%; width: 100%; margin: 0; }
        body { overflow: hidden; background: #030712; font-family: Arial, sans-serif; }
        .stage { position: relative; display: flex; align-items: center; justify-content: center; }
        .document { width: 100%; height: 100%; border: 0; background: #111827; }
        .toolbar { position: fixed; z-index: 5; left: 0; right: 0; bottom: 0; display: flex; align-items: center; gap: 10px; padding: 14px 20px; color: white; background: linear-gradient(transparent, rgba(0,0,0,.9)); opacity: 0; transform: translateY(12px); transition: .2s; pointer-events: none; }
        .stage:hover .toolbar, .toolbar:focus-within, body.controls .toolbar { opacity: 1; transform: translateY(0); pointer-events: auto; }
        .title { flex: 1; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: 18px; text-shadow: 0 1px 3px #000; }
        .button { color: white; background: rgba(37,99,235,.9); padding: 10px 14px; border-radius: 6px; text-decoration: none; border: 0; cursor: pointer; font-size: 14px; }
        .button:hover { background: #3b82f6; }
        .hint { position: fixed; top: 18px; left: 50%; transform: translateX(-50%); color: #d1d5db; background: rgba(0,0,0,.55); padding: 8px 14px; border-radius: 20px; opacity: 1; transition: opacity .5s; pointer-events: none; }
        body.controls .hint { opacity: 0; }
    </style>
</head>
<body onclick="showControls()" onmousemove="showControls()">
    <main class="stage" id="stage">
        @if ($extension === 'pdf')
            <iframe class="document" src="{{ $fileUrl }}#toolbar=0&navpanes=0&view=FitH" allowfullscreen title="Presentasi {{ $laporan->judul }}"></iframe>
        @else
            <iframe class="document" src="{{ $officeViewerUrl }}" allowfullscreen title="Presentasi {{ $laporan->judul }}"></iframe>
        @endif
    </main>
    <div class="hint">Klik untuk menampilkan kontrol · Tekan F untuk layar penuh · Esc untuk keluar</div>
    <div class="toolbar" onclick="event.stopPropagation()">
        <strong class="title">{{ $laporan->judul }}</strong>
        <a class="button" href="{{ route('sidang.laporan.download') }}">Download</a>
        <button class="button" type="button" onclick="toggleFullscreen()">⛶ Layar Penuh</button>
    </div>
    <script>
        let controlsTimer;
        function showControls() {
            document.body.classList.add('controls');
            clearTimeout(controlsTimer);
            controlsTimer = setTimeout(() => document.body.classList.remove('controls'), 2500);
        }
        function toggleFullscreen() {
            if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
            else document.exitFullscreen?.();
        }
        document.addEventListener('keydown', event => {
            if (event.key.toLowerCase() === 'f') toggleFullscreen();
            if (event.key === 'Escape') document.body.classList.remove('controls');
            showControls();
        });
        showControls();
    </script>
</body>
</html>

<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Imprimir documentos emitidos</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #fff; }
        .documento { width: 100%; height: 100vh; border: 0; display: block; page-break-after: always; }
        .documento:last-child { page-break-after: auto; }
        .controles { position: fixed; z-index: 20; right: 16px; bottom: 16px; }
        .controles button { border: 0; border-radius: 6px; background: #1f2937; color: #fff; padding: 10px 14px; cursor: pointer; }
        @media print {
            .controles { display: none; }
            html, body { background: #fff; }
        }
    </style>
</head>
<body>
    @foreach ($documentos as $documento)
        <iframe class="documento" title="{{ $documento['titulo'] }}" src="{{ $documento['url'] }}"></iframe>
    @endforeach

    <div class="controles">
        <button type="button" onclick="window.print()">Abrir impressão</button>
    </div>

    <script>
        window.addEventListener('load', () => {
            window.setTimeout(() => window.print(), 1200);
        });
    </script>
</body>
</html>

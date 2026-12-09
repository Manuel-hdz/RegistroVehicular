<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas de almacén</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 10mm; color: #111; }
        .toolbar { margin-bottom: 10px; }
        .sheet { display: grid; grid-template-columns: repeat(3, 62mm); gap: 4mm; }
        .label { border: 1px dashed #999; height: 32mm; padding: 2mm 3mm; box-sizing: border-box; overflow: hidden; page-break-inside: avoid; display: flex; flex-direction: column; justify-content: space-between; }
        .name { font-size: 9pt; font-weight: bold; line-height: 1.15; max-height: 2.4em; overflow: hidden; }
        .meta { font-size: 7.5pt; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        svg { width: 100%; height: 15mm; }
        @media print { .toolbar { display: none; } .label { border-color: #ddd; } body { margin: 5mm; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Imprimir</button>
        {{ $labels->count() }} etiquetas
    </div>
    <div class="sheet">
        @foreach($labels as $label)
            <div class="label">
                <div class="name">{{ $label['name'] }}</div>
                <svg class="barcode" data-code="{{ $label['code'] }}"></svg>
                <div class="meta">{{ $label['clave'] }}{{ $label['unit'] ? ' · '.$label['unit'] : '' }}{{ $label['characteristics'] ? ' · '.$label['characteristics'] : '' }}</div>
            </div>
        @endforeach
    </div>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
    <script>
        document.querySelectorAll('svg.barcode').forEach(function (svg) {
            try {
                JsBarcode(svg, svg.dataset.code, { format: 'CODE128', displayValue: true, fontSize: 12, height: 40, margin: 0 });
            } catch (error) {
                svg.outerHTML = '<div class="meta">Código no válido: ' + svg.dataset.code + '</div>';
            }
        });
    </script>
</body>
</html>

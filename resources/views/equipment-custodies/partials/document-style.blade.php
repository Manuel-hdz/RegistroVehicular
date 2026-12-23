    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 10pt; background: #f3f4f6; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; text-align: center; }
        .sheet { max-width: 190mm; margin: 6mm auto; background: #fff; padding: 8mm; box-sizing: border-box; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #2f7a3a; padding-bottom: 3mm; margin-bottom: 4mm; }
        .head img { height: 16mm; }
        .head strong { font-size: 11pt; letter-spacing: .05em; color: #2f7a3a; }
        h1 { font-size: 13pt; text-align: center; margin: 0 0 3mm; letter-spacing: .06em; }
        h2 { font-size: 10pt; margin: 5mm 0 2mm; background: #eef5ef; padding: 1.5mm 2mm; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 2mm; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 2mm 6mm; }
        .grid span { color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
        th { background: #f1f5f1; font-size: 8.5pt; }
        ol { margin: 2mm 0; padding-left: 6mm; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 12mm; margin-top: 10mm; text-align: center; font-size: 9pt; }
        .signs .box { height: 24mm; display: flex; align-items: flex-end; justify-content: center; }
        .signs .box img { max-height: 24mm; max-width: 100%; }
        .signs .line { border-top: 1px solid #111; padding-top: 1mm; }
        .foot { margin-top: 8mm; border-top: 1px solid #ccc; padding-top: 2mm; font-size: 8pt; color: #555; text-align: center; }
        .sign-panel { max-width: 190mm; margin: 0 auto 8mm; background: #fff; padding: 6mm 8mm; box-sizing: border-box; border-top: 4px solid #2f7a3a; }
        .pad { width: 100%; height: 180px; border: 1px dashed #777; border-radius: 6px; touch-action: none; background: #fff; display: block; }
        .btn { padding: 10px 18px; border: 0; border-radius: 6px; background: #2f7a3a; color: #fff; font-size: 11pt; cursor: pointer; }
        .btn.light { background: #e5e7eb; color: #111; }
        .alert { padding: 3mm; border-radius: 4px; margin-bottom: 3mm; }
        .ok { background: #dcfce7; } .err { background: #fee2e2; }
        @media print { body { background: #fff; } .toolbar, .sign-panel { display: none; } .sheet { margin: 0 auto; padding: 0; } }
    </style>

@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Cargar concentrado</h2>
            <p>{{ $cut ? 'Último cargado: minuta del '.\Illuminate\Support\Carbon::parse($cut)->format('d/m/Y').'.' : 'Todavía no se carga ninguno.' }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('commitments.preview') }}" enctype="multipart/form-data" class="panel-soft" style="margin-bottom:16px;">
        @csrf
        <h3 class="section-title"><i class="bi bi-upload"></i> 1. Subir el Excel del día</h3>
        <p>El <em>Concentrado_compromisos_…xlsx</em> más reciente. Primero verás qué cambia; nada se guarda hasta que confirmes.</p>
        <label for="file">Archivo .xlsx *</label>
        <input type="file" id="file" name="file" accept=".xlsx" required>
        <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-primary" type="submit">Revisar cambios</button></div>
    </form>
    @if($canDownload)
        <div class="panel-soft">
            <h3 class="section-title"><i class="bi bi-download"></i> 2. Descargar para la siguiente minuta</h3>
            <p>Es el último Excel cargado, con el semáforo y los avances que las áreas capturaron aquí (en <em>Notas de esta semana</em>). Úsalo como «última minuta» en ChatGPT. No borres las marcas como <em>(S123)</em>: con ellas el sistema sabe que ese avance ya está en el Excel.</p>
            <a class="btn btn-secondary" href="{{ route('commitments.download') }}" style="width:auto;"><i class="bi bi-download"></i> Descargar Excel</a>
        </div>
    @endif
</div>
@endsection

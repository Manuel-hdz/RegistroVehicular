@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Documentación de procesos</h2>
            <p>Procesos documentados contra los que se estima que tiene cada departamento.</p>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Departamento</th><th>Avance</th><th>Por documentar</th><th>Documentados y total estimado</th></tr></thead>
            <tbody>
                @forelse($processes as $p)
                    <tr>
                        <td>{{ $p->department }}</td>
                        <td>{{ round($p->documented / $p->total * 100) }}%</td>
                        <td>{{ $p->total - $p->documented }}</td>
                        <td>
                            <form method="POST" action="{{ route('process-documentations.update', $p) }}" style="display:flex; gap:6px; align-items:center;">
                                @csrf @method('PUT')
                                <input type="number" name="documented" min="0" max="999" value="{{ $p->documented }}" aria-label="Documentados de {{ $p->department }}" style="width:80px;" required> de
                                <input type="number" name="total" min="1" max="999" value="{{ $p->total }}" aria-label="Total estimado de {{ $p->department }}" style="width:80px;" required>
                                <button class="btn btn-secondary" type="submit" style="width:auto;">Guardar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin departamentos.</td></tr>
                @endforelse
            </tbody>
            @if($processes->sum('total') > 0)
                <tfoot><tr><th>Avance general</th><th>{{ round($processes->sum('documented') / $processes->sum('total') * 100) }}%</th><th>{{ $processes->sum('total') - $processes->sum('documented') }}</th><th>{{ $processes->sum('documented') }} de {{ $processes->sum('total') }}</th></tr></tfoot>
            @endif
        </table>
    </div>

    <form method="POST" action="{{ route('process-documentations.store') }}" class="panel-soft" style="margin-top:16px;">
        @csrf
        <h3 class="section-title"><i class="bi bi-plus-square"></i> Agregar departamento</h3>
        <div class="form-grid">
            <div><label for="department">Departamento *</label><input id="department" name="department" maxlength="60" required></div>
            <div><label for="documented">Documentados *</label><input type="number" id="documented" name="documented" min="0" max="999" value="0" required></div>
            <div><label for="total">Total estimado *</label><input type="number" id="total" name="total" min="1" max="999" value="10" required></div>
        </div>
        <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Agregar</button></div>
    </form>
</div>
@endsection

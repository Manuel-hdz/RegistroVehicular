@extends('layouts.app')

@php($max = \App\Models\SupplierEvaluation::MAX_POINTS)

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">Evaluación de proveedor</h2>
            <p style="margin:0;"><strong>{{ $supplier->business_name }}</strong> · <code>{{ $supplier->rfc }}</code></p>
        </div>
        <a href="{{ route('suppliers.index', ['search' => $supplier->rfc, 'activo' => 'todos']) }}" class="btn btn-secondary">Volver a proveedores</a>
    </div>
</div>

@if($canManage)
    <form method="POST" action="{{ route('suppliers.evaluations.store', $supplier) }}" class="card" style="margin-top:12px;" id="evaluation-form">
        @csrf
        <h3 style="margin-top:0;">Nueva evaluación</h3>
        <div class="grid grid-3">
            <div>
                <label for="period_start">Periodo evaluado: inicio</label>
                <input id="period_start" type="date" name="period_start" value="{{ old('period_start', now()->subDays(30)->toDateString()) }}" required>
            </div>
            <div>
                <label for="period_end">Fin</label>
                <input id="period_end" type="date" name="period_end" value="{{ old('period_end', now()->toDateString()) }}" required>
            </div>
        </div>

        <div class="grid grid-3" style="margin-top:12px;">
            @foreach(\App\Models\SupplierEvaluation::CRITERIA as $field => [$title, $options])
                <fieldset style="border:1px solid #e5e7eb; border-radius:8px; padding:10px;">
                    <legend style="font-size:1rem; font-weight:600; padding:0 4px; width:auto; float:none; margin:0;">{{ $title }}</legend>
                    @foreach($options as $points => $label)
                        <label style="display:flex; gap:8px; align-items:flex-start; font-weight:normal; margin:4px 0;">
                            <input type="radio" name="{{ $field }}" value="{{ $points }}" required @checked((string) old($field) === (string) $points) style="margin-top:3px;">
                            <span>{{ $label }} <span style="color:#6b7280; white-space:nowrap;">· {{ $points }} pts</span></span>
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>

        <div style="margin-top:12px;">
            <label for="comments">Comentarios</label>
            <textarea id="comments" name="comments" rows="2" maxlength="2000">{{ old('comments') }}</textarea>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:12px; flex-wrap:wrap;">
            <strong>Total: <span id="evaluation-total">0</span> de {{ $max }} puntos</strong>
            <button class="btn btn-primary" type="submit">Guardar evaluación</button>
        </div>
    </form>
    <script>
        (() => {
            const form = document.getElementById('evaluation-form');
            const update = () => document.getElementById('evaluation-total').textContent =
                [...form.querySelectorAll('input[type=radio]:checked')].reduce((sum, input) => sum + Number(input.value), 0);
            form.addEventListener('change', update);
            update();
        })();
    </script>
@endif

<div class="card" style="margin-top:12px;">
    <h3 style="margin-top:0;">Historial</h3>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Periodo</th>
                    <th>Tiempo de entrega</th>
                    <th>Producto / servicio</th>
                    <th>Certificado</th>
                    <th>Total</th>
                    <th>Comentarios</th>
                    <th>Evaluó</th>
                </tr>
            </thead>
            <tbody>
                @forelse($evaluations as $evaluation)
                    <tr>
                        <td>{{ $evaluation->evaluated_on->format('d/m/Y') }}</td>
                        <td>
                            @if($evaluation->period_start)
                                {{ $evaluation->period_start->format('d/m/Y') }} al {{ $evaluation->period_end?->format('d/m/Y') }}
                            @else
                                <span style="color:#6b7280;">Sin periodo</span>
                            @endif
                        </td>
                        <td>{{ $evaluation->delivery_points }} · {{ $evaluation->label('delivery_points') }}</td>
                        <td>{{ $evaluation->quality_points }} · {{ $evaluation->label('quality_points') }}</td>
                        <td>{{ $evaluation->certificate_points }} · {{ $evaluation->label('certificate_points') }}</td>
                        <td><strong>{{ $evaluation->total_points }}</strong> / {{ $max }}</td>
                        <td style="max-width:280px;">{{ $evaluation->comments }}</td>
                        <td>{{ $evaluation->evaluatedBy?->name ?? ($evaluation->legacy_source === 'sisad' ? 'SISAD' : '') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center; color:#6b7280;">Este proveedor no tiene evaluaciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

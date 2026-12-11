@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Códigos de falla</h2>
            <p>Cada orden correctiva se cierra con su problema, causa y solución. Con eso salen el Pareto de fallas y los indicadores. Un código en uso no se borra: se desactiva.</p>
        </div>
    </div>

    @if($canEdit)
        <form method="POST" action="{{ route('failure-codes.store') }}" class="filter-bar">
            @csrf
            <div>
                <label for="kind">Tipo</label>
                <select id="kind" name="kind" required>@foreach(\App\Models\FailureCode::KINDS as $key => $label)<option value="{{ $key }}" @selected(old('kind') === $key)>{{ $label }}</option>@endforeach</select>
            </div>
            <div class="filter-wide"><label for="name">Nombre</label><input id="name" name="name" value="{{ old('name') }}" maxlength="80" required placeholder="FALLA DE TURBO"></div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Agregar</button></div>
        </form>
    @endif

    <div class="grid" style="grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:16px;">
        @foreach(\App\Models\FailureCode::KINDS as $kind => $label)
            <section>
                <h3 class="section-title">{{ $label }}s</h3>
                <table class="table table-sm align-middle" style="width:100%;">
                    <tbody>
                        @forelse($codes->get($kind, []) as $code)
                            <tr @unless($code->active) style="opacity:.55;" @endunless>
                                <td>{{ $code->name }}@unless($code->active) <span class="pill pill-warn">Inactivo</span>@endunless</td>
                                <td style="text-align:right;" class="text-soft">{{ $code->usageCount() }}</td>
                                @if($canEdit)
                                    <td class="table-actions">
                                        <form method="POST" action="{{ route('failure-codes.toggle', $code) }}">@csrf @method('PATCH')
                                            <button class="btn btn-sm btn-link" type="submit">{{ $code->active ? 'Desactivar' : 'Activar' }}</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td class="empty-row">Sin códigos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>
</div>
@endsection

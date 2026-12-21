@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head"><div><h2>Minutas</h2><p>Reunión diaria. Llegan con cada carga del concentrado.</p></div></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Reunión</th><th>Resumen</th><th>Compromisos nuevos</th><th></th></tr></thead>
            <tbody>
                @forelse($minutes as $m)
                    <tr>
                        <td>{{ $m->meeting_on->format('d/m/Y') }}</td><td>{{ Str::limit($m->lines[0]['t'] ?? '', 140) }}</td><td>{{ count($m->codes) }}</td>
                        <td class="table-actions"><a href="{{ route('commitments.minute', $m) }}">Abrir</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin minutas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $minutes->links() }}</div>
</div>
@endsection

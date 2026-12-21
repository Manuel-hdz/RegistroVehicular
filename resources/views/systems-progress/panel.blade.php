{{-- Avances de un reporte. Recibe: $title, $report, $action (ruta) y $startedOn (fecha del reporte). --}}
<div class="card" style="margin-bottom:16px;">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Avances de {{ $title }}</h3>
    @forelse($report->progressNotes as $n)
        <div style="padding:8px 0; border-bottom:1px solid #e5e7eb;">
            <strong>{{ $n->noted_on->format('d/m/Y') }}</strong> <span class="pill">{{ $n->status }}</span> <small class="text-muted">{{ $n->user?->name }}</small>
            <div style="white-space:pre-line;">{{ $n->note }}</div>
        </div>
    @empty
        <p>Sin avances.</p>
    @endforelse

    @if($report->isClosed())
        <p style="margin:12px 0 0;">Este reporte está cerrado ({{ mb_strtolower($report->status) }}). Para reabrirlo, cambia su estado abajo y guarda.</p>
    @else
        <form method="POST" action="{{ $action }}" class="panel-soft" style="margin-top:16px;">
            @csrf
            <input type="hidden" name="complete" value="0">
            <div class="form-grid">
                <div style="grid-column:1 / -1;"><label for="note">Avance</label><textarea id="note" name="note" rows="2" maxlength="5000" placeholder="Qué se hizo o qué falta" required>{{ old('note') }}</textarea></div>
                <div><label for="noted_on">Fecha</label><input type="date" id="noted_on" name="noted_on" value="{{ old('noted_on', today()->toDateString()) }}" min="{{ $startedOn->toDateString() }}" max="{{ today()->toDateString() }}"></div>
                <div>
                    <label for="new_status">Queda en estado</label>
                    <select id="new_status" name="new_status">
                        @foreach($report::openStatuses() as $o)<option @selected(old('new_status', $report->status) === $o)>{{ $o }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-secondary" type="submit" onclick="this.form.elements.complete.value = 1; this.form.elements.note.required = false;"><i class="bi bi-check2-circle"></i> Marcar {{ mb_strtolower($report::COMPLETED) }}</button>
                <button class="btn btn-primary" type="submit" onclick="this.form.elements.complete.value = 0; this.form.elements.note.required = true;"><i class="bi bi-plus-lg"></i> Registrar avance</button>
            </div>
        </form>
    @endif
</div>

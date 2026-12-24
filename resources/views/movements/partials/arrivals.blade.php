{{-- Visitas dentro y entradas recientes sin salida previa: $visitsInside, $recentArrivals. --}}
<div class="card">
    <h3 class="section-title"><i class="bi bi-person-badge"></i> Visitas dentro ({{ $visitsInside->count() }})</h3>
    <div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead><tr><th>Vehículo</th><th>Empresa</th><th>Conductor</th><th>Visita a</th><th>Entrada</th><th></th></tr></thead>
        <tbody>
            @forelse($visitsInside as $a)
                <tr>
                    <td>{{ $a->vehicleLabel() }} @include('movements.partials.arrival-photo')</td>
                    <td>{{ $a->company }}</td>
                    <td>{{ $a->driver_name }}</td>
                    <td>{{ $a->visiting }}<br><small class="form-hint">{{ $a->purpose }}</small></td>
                    <td>{{ $a->arrived_at->format('Y-m-d H:i') }}
                        @if($a->isOverdue())<span class="pill-danger">{{ (int) $a->arrived_at->diffInHours(now()) }} h dentro</span>@endif
                        @include('movements.partials.late', ['m' => $a, 'side' => 'in'])</td>
                    <td>
                        <div class="table-actions" style="justify-content:flex-start;">
                            <form method="POST" action="{{ route('vehicle-arrivals.leave', $a) }}">
                                @csrf
                                @method('PUT')
                                <button class="btn btn-warning" type="submit">Registrar salida</button>
                                <details style="margin-top:6px;">
                                    <summary class="form-hint" style="cursor:pointer;">Salió a otra hora</summary>
                                    <input type="datetime-local" name="left_at" aria-label="Hora de salida de {{ $a->plate }}">
                                </details>
                            </form>
                            @include('partials.delete-record', ['deletableRecord' => $a])
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Sin visitas dentro</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-box-arrow-in-left"></i> Entradas sin salida previa, recientes</h3>
    <div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead><tr><th>Tipo</th><th>Vehículo</th><th>Viene de</th><th>Conductor</th><th>Motivo</th><th>Entrada</th><th>Salida</th>@if(auth()->user()?->canDeleteAnyRecord())<th>Acciones</th>@endif</tr></thead>
        <tbody>
            @forelse($recentArrivals as $a)
                <tr>
                    <td>{{ \App\Models\VehicleArrival::KINDS[$a->kind] }}</td>
                    <td>{{ $a->vehicleLabel() }} @include('movements.partials.arrival-photo')
                        @if($a->odometer_in !== null)<br><small class="form-hint">{{ number_format($a->odometer_in) }} km · {{ $a->fuel_in }}%</small>@endif
                        @foreach($a->issues_in ?? [] as $issue)<span class="pill-danger">{{ \App\Models\Movement::INSPECTION_ITEMS[$issue] ?? $issue }}</span> @endforeach</td>
                    <td>{{ $a->originLabel() }}</td>
                    <td>{{ $a->driver_name }}</td>
                    <td>{{ $a->purpose }}@if($a->notes)<br><small class="form-hint">{{ $a->notes }}</small>@endif</td>
                    <td>{{ $a->arrived_at->format('Y-m-d H:i') }} @include('movements.partials.late', ['m' => $a, 'side' => 'in'])</td>
                    <td>{{ $a->left_at?->format('Y-m-d H:i') ?? '—' }} @include('movements.partials.late', ['m' => $a, 'side' => 'out'])</td>
                    @if(auth()->user()?->canDeleteAnyRecord())<td>@include('partials.delete-record', ['deletableRecord' => $a])</td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()?->canDeleteAnyRecord() ? 8 : 7 }}">Sin entradas de este tipo</td></tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>

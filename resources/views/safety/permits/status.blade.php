@if($permit->isExpired())<span class="pill pill-danger">Vencido sin cerrar</span>
@else<span class="pill {{ ['borrador' => 'pill-warn', 'autorizado' => 'pill-ok', 'cerrado' => 'pill-info', 'cancelado' => 'pill-danger'][$permit->status] }}">{{ \App\Models\WorkPermit::STATUSES[$permit->status] }}</span>@endif

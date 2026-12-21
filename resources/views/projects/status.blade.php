<span class="pill {{ ['En curso' => 'pill-info', 'Terminado' => 'pill-ok'][$project->status] ?? 'pill-warn' }}">{{ $project->status }}</span>
@if($project->overdue())<span class="pill pill-danger">Vencido</span>@endif

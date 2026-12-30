<span class="pill {{ ['borrador' => 'pill-warn', 'cerrada' => 'pill-ok', 'pagada' => 'pill-ok'][$run->status] }}">{{ \App\Models\PayrollRun::STATUSES[$run->status] }}</span>

<?php

namespace App\Http\Controllers;

use App\Models\Commitment;
use App\Models\CommitmentMinute;
use App\Models\User;
use App\Services\CommitmentWorkbook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Compromisos de la reunión diaria. Cada quien ve los de su área o los que tiene asignados (ver Commitment::scopeVisibleTo). */
class CommitmentController extends Controller
{
    /** Último Excel cargado: base de la descarga. */
    private const CURRENT = 'commitments/concentrado.xlsx';

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless(Commitment::hasAccess($user), 403);

        $status = $request->string('estado')->toString();
        $scope = fn () => Commitment::visibleTo($user)
            ->when($request->filled('area'), fn ($q) => $q->where('department', $request->string('area')))
            ->when($request->filled('unidad'), fn ($q) => $q->inUnit($request->string('unidad')));

        return view('commitments.index', [
            'commitments' => $scope()->with('assignee:id,name')->withCount('notes')
                ->when($request->filled('buscar'), function ($q) use ($request) {
                    $like = '%'.$request->string('buscar')->trim().'%';
                    $q->where(fn ($w) => $w->where('code', $request->string('buscar')->trim())->orWhere('title', 'like', $like)->orWhere('responsible', 'like', $like));
                })
                ->when($request->boolean('mios'), fn ($q) => $q->where('assigned_to', $user->id))
                ->when($status === '', fn ($q) => $q->open())
                ->when(in_array($status, Commitment::STATUSES, true), fn ($q) => $q->where('status', $status))
                ->when($status === 'vencidos', fn ($q) => $q->overdue())
                ->when($status === 'sin_fecha', fn ($q) => $q->open()->whereNull('due_on'))
                ->orderByRaw("CASE status WHEN 'Rojo' THEN 0 WHEN 'Amarillo' THEN 1 ELSE 2 END")
                ->orderByRaw('CASE WHEN due_on IS NULL THEN 1 ELSE 0 END')->orderBy('due_on')->orderByDesc('number')
                ->paginate(25)->withQueryString(),
            'tiles' => [
                'Abiertos' => [$scope()->open()->count(), ''],
                'Rojos' => [$scope()->where('status', Commitment::RED)->count(), Commitment::RED],
                'Vencidos' => [$scope()->overdue()->count(), 'vencidos'],
                'Sin fecha límite' => [$scope()->open()->whereNull('due_on')->count(), 'sin_fecha'],
            ],
            'areas' => Commitment::visibleTo($user)->distinct()->orderBy('department')->pluck('department'),
            'cut' => CommitmentMinute::max('meeting_on'),
        ]);
    }

    public function show(Request $request, Commitment $commitment): View
    {
        $this->authorizeView($request, $commitment);

        return view('commitments.show', [
            'commitment' => $commitment->load(['notes.user:id,name', 'assignee:id,name']),
            'users' => $commitment->managedBy($request->user()) ? User::where('active', true)->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    /** Avance, semáforo, fecha límite o asignado; cada cambio queda en la historia. */
    public function update(Request $request, Commitment $commitment): RedirectResponse
    {
        $this->authorizeView($request, $commitment);
        $user = $request->user();
        abort_unless($commitment->updatableBy($user), 403);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'required', Rule::in(Commitment::STATUSES)],
            'due_on' => ['sometimes', 'nullable', 'date'],
            'assigned_to' => ['sometimes', 'nullable', Rule::exists('users', 'id')->where('active', true)],
        ], [], ['note' => 'avance', 'status' => 'semáforo', 'due_on' => 'fecha límite', 'assigned_to' => 'asignado']);
        if (! $commitment->managedBy($user)) {
            unset($data['due_on'], $data['assigned_to']);
        }

        DB::transaction(function () use ($commitment, $data, $user) {
            $commitment = Commitment::lockForUpdate()->findOrFail($commitment->id);
            $commitment->fill(collect($data)->except('note')->all());
            $changes = [];
            if ($commitment->isDirty('due_on')) {
                $changes[] = $commitment->due_on ? 'Fecha límite: '.$commitment->due_on->format('d/m/Y').'.' : 'Sin fecha límite.';
            }
            if ($commitment->isDirty('assigned_to')) {
                $changes[] = $commitment->assigned_to ? 'Asignado a '.User::find($commitment->assigned_to)->name.'.' : 'Sin asignar.';
            }
            if ($commitment->isDirty('status')) {
                $changes[] = 'Pasa a '.mb_strtolower($commitment->status).'.';
                $commitment->closed_on = $commitment->status === Commitment::DONE ? today() : null;
            }
            $note = trim(($data['note'] ?? '').' '.implode(' ', $changes));
            if ($note === '') {
                throw ValidationException::withMessages(['note' => 'Escribe un avance o cambia el semáforo, la fecha o el asignado.']);
            }
            $commitment->save();
            $commitment->notes()->create(['note' => $note, 'status' => $commitment->status, 'user_id' => $user->id]);
        });

        return back()->with('status', 'Compromiso '.$commitment->code.' actualizado.');
    }

    public function minutes(): View
    {
        return view('commitments.minutes', ['minutes' => CommitmentMinute::orderByDesc('meeting_on')->paginate(30)]);
    }

    public function minute(CommitmentMinute $minute): View
    {
        return view('commitments.minute', ['minute' => $minute, 'commitments' => Commitment::whereIn('code', $minute->codes)->orderBy('number')->get()]);
    }

    public function import(): View
    {
        return view('commitments.import', ['cut' => CommitmentMinute::max('meeting_on'), 'canDownload' => Storage::disk('local')->exists(self::CURRENT)]);
    }

    /** Muestra qué cambiaría; nada se guarda hasta confirmar. */
    public function preview(Request $request, CommitmentWorkbook $workbook): View|RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'extensions:xlsx', 'max:15360']]);
        try {
            $book = $workbook->read($request->file('file')->getRealPath());
        } catch (RuntimeException $e) {
            return $this->failed($e);
        }
        $request->file('file')->storeAs('commitments', $this->pending($request, false), 'local');

        return view('commitments.preview', ['cut' => $book['cut'], 'total' => count($book['rows']), 'minutes' => count($book['minutes']), 'diff' => $workbook->compare($book)]);
    }

    public function store(Request $request, CommitmentWorkbook $workbook): RedirectResponse
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($this->pending($request))) {
            return redirect()->route('commitments.import')->withErrors(['file' => 'Vuelve a elegir el archivo.']);
        }
        try {
            $diff = $workbook->apply($workbook->read($disk->path($this->pending($request))));
        } catch (RuntimeException $e) {
            $disk->delete($this->pending($request));

            return $this->failed($e);
        }
        $disk->delete(self::CURRENT);
        $disk->move($this->pending($request), self::CURRENT);

        return redirect()->route('commitments.index')->with('status', 'Concentrado cargado: '.count($diff['new']).' nuevos, '.count($diff['updated']).' actualizados y '.count($diff['closed']).' cerrados.');
    }

    public function download(CommitmentWorkbook $workbook): BinaryFileResponse|RedirectResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists(self::CURRENT), 404);
        $copy = tempnam(sys_get_temp_dir(), 'comp');
        copy($disk->path(self::CURRENT), $copy);
        try {
            $workbook->export($copy);
        } catch (RuntimeException $e) {
            @unlink($copy);

            return $this->failed($e);
        }

        return response()->download($copy, 'Concentrado_compromisos_'.today()->toDateString().'_sistema.xlsx')->deleteFileAfterSend();
    }

    private function authorizeView(Request $request, Commitment $commitment): void
    {
        abort_unless(Commitment::visibleTo($request->user())->whereKey($commitment->id)->exists(), 403);
    }

    private function pending(Request $request, bool $folder = true): string
    {
        return ($folder ? 'commitments/' : '').'pendiente-'.$request->user()->id.'.xlsx';
    }

    private function failed(RuntimeException $e): RedirectResponse
    {
        // Un error de base de datos también es RuntimeException: ese no se muestra al usuario.
        throw_if($e instanceof \PDOException, $e);

        return redirect()->route('commitments.import')->withErrors(['file' => 'No se cargó nada. '.$e->getMessage()]);
    }
}

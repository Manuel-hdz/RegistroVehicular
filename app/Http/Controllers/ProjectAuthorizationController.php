<?php

namespace App\Http\Controllers;

use App\Mail\ProjectAuthorizationMail;
use App\Models\Project;
use App\Models\ProjectAuthorization;
use App\Support\AuthorizationForm;
use App\Support\Signature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Origen de un proyecto a partir del formato de autorización, que se firma por correo. */
class ProjectAuthorizationController extends Controller
{
    // Microsoft Graph rechaza correos de más de 4 MB y el adjunto se codifica dos veces: entre los dos archivos caben 2 MB.
    private const JUSTIFICATION_RULES = ['nullable', 'file', 'extensions:docx,pdf', 'max:1536'];

    private const FILE_MESSAGES = [
        'format.extensions' => 'El formato debe ser un documento de Word (.docx).',
        'format.max' => 'El formato pesa demasiado para enviarse por correo (máximo 512 KB).',
        'justification.extensions' => 'La justificación debe ser Word (.docx) o PDF.',
        'justification.max' => 'La justificación pesa demasiado para enviarse por correo (máximo 1.5 MB).',
    ];

    /** Crea el proyecto con el formato; en uno no autorizado carga el formato corregido. */
    public function store(Request $request, ?Project $project = null): RedirectResponse
    {
        abort_if($project && $project->status !== Project::REJECTED, 404);
        $data = $request->validate([
            'format' => ['required', 'file', 'extensions:docx', 'max:512'],
            'justification' => self::JUSTIFICATION_RULES,
            'approver_email' => ['required', 'email', 'max:190'],
        ], self::FILE_MESSAGES);

        try {
            $fields = AuthorizationForm::read($request->file('format')->getRealPath());
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['format' => 'No se cargó. '.$e->getMessage()]);
        }

        $name = trim(mb_substr(Str::squish(AuthorizationForm::value($fields, 'Concepto')), 0, 120));
        if (Project::where('name', $name)->when($project, fn ($q) => $q->whereKeyNot($project->id))->exists()) {
            return back()->withInput()->withErrors(['format' => "Ya existe el proyecto «{$name}». Si no fue autorizado, ábrelo y carga ahí el formato corregido."]);
        }

        $authorization = DB::transaction(function () use ($request, $project, $fields, $name, $data) {
            $values = [
                'name' => $name,
                'description' => mb_substr(AuthorizationForm::value($fields, 'Justificación'), 0, 2000),
                'responsible' => mb_substr(AuthorizationForm::value($fields, 'Nombre'), 0, 120),
                'status' => Project::PENDING,
            ];
            $project ? $project->update($values) : $project = Project::create($values + ['user_id' => $request->user()->id]);

            return $project->authorizations()->create([
                'fields' => $fields,
                'document_path' => $request->file('format')->storeAs('projects/formats', Str::uuid().'.docx', 'local'),
                'approver_email' => $data['approver_email'],
                'sign_token' => Str::random(48),
                'user_id' => $request->user()->id,
            ] + $this->justificationValues($request));
        });

        return redirect()->route('projects.show', $authorization->project)->with('status', 'Proyecto registrado. '.$this->send($authorization));
    }

    /** Corrige el correo, agrega o cambia la justificación, o repite el envío; el enlace anterior deja de servir. */
    public function resend(Request $request, Project $project, ProjectAuthorization $authorization): RedirectResponse
    {
        $data = $request->validate([
            'approver_email' => ['required', 'email', 'max:190'],
            'justification' => self::JUSTIFICATION_RULES,
        ], self::FILE_MESSAGES);
        $file = $this->justificationValues($request);
        $updated = $project->authorizations()->whereKey($authorization->id)->whereNull('signed_at')
            ->update(['approver_email' => $data['approver_email'], 'sign_token' => Str::random(48), 'sent_at' => null] + $file);
        if ($file) {
            // Sobra el archivo anterior o, si ya se había firmado, el recién subido.
            Storage::disk('local')->delete(array_filter([$updated ? $authorization->justification_path : $file['justification_path']]));
        }

        return back()->with('status', $updated ? $this->send($authorization->refresh()) : 'Esta solicitud ya fue resuelta.');
    }

    public function format(Project $project, ProjectAuthorization $authorization): StreamedResponse
    {
        return Storage::disk('local')->download($authorization->document_path, 'formato-'.Str::slug($authorization->folio()).'.docx');
    }

    public function justification(Project $project, ProjectAuthorization $authorization): StreamedResponse
    {
        abort_unless($authorization->justification_path, 404);

        return Storage::disk('local')->download($authorization->justification_path, $authorization->justificationName());
    }

    public function document(Project $project, ProjectAuthorization $authorization): View|Response
    {
        return $this->page($authorization, false);
    }

    /** Página pública: quien autoriza abre el enlace del correo, revisa la solicitud y firma su resolución. */
    public function signForm(string $token): View|Response
    {
        return $this->page(ProjectAuthorization::where('sign_token', $token)->firstOrFail(), true);
    }

    public function sign(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(ProjectAuthorization::DECISIONS)],
            'observations' => ['nullable', 'string', 'max:2000', 'required_unless:decision,Autorizado'],
            'signer_name' => ['required', 'string', 'max:120'],
            'signature' => ['required', 'string', 'max:500000'],
        ], [
            'decision.required' => 'Elige si autorizas o no la solicitud.',
            'observations.required_unless' => 'Escribe en observaciones los cambios o el motivo del rechazo.',
            'signature.required' => 'Dibuja tu firma antes de enviar.',
        ]);

        $path = Signature::store($data['signature'], 'projects/signatures', 'autoriza');
        if (! $path) {
            return back()->withInput($request->except('signature'))->withErrors(['signature' => 'No se pudo leer la firma, vuelve a dibujarla.']);
        }

        // Con bloqueo: dos envíos a la vez no pueden dejar dos resoluciones distintas.
        $authorization = DB::transaction(function () use ($request, $token, $data, $path) {
            $authorization = ProjectAuthorization::where('sign_token', $token)->lockForUpdate()->firstOrFail();
            if ($authorization->signed_at) {
                return null;
            }
            $authorization->fill([
                'decision' => $data['decision'], 'observations' => $data['observations'] ?? null, 'signer_name' => $data['signer_name'],
                'signature_path' => $path, 'signed_at' => now(), 'signed_ip' => $request->ip(),
                'signed_document_path' => 'projects/signed/autorizacion-'.Str::uuid().'.html',
            ]);
            // Copia fija del documento tal como quedó al firmar.
            Storage::disk('local')->put($authorization->signed_document_path, view('projects.authorization', ['authorization' => $authorization, 'signing' => false])->render());
            $authorization->save();
            $authorization->project->update(['status' => $data['decision'] === ProjectAuthorization::REJECTED ? Project::REJECTED : Project::ACTIVE]);

            return $authorization;
        });

        if (! $authorization) {
            Storage::disk('local')->delete($path);
        } else {
            $applicant = $authorization->field('Correo');
            try {
                Mail::to(filter_var($applicant, FILTER_VALIDATE_EMAIL) ?: config('mail.from.address'))->send(new ProjectAuthorizationMail($authorization));
            } catch (\Throwable $exception) {
                report($exception); // la resolución ya quedó guardada; solo falló el aviso
            }
        }

        return redirect()->route('projects.authorize', $token);
    }

    private function page(ProjectAuthorization $authorization, bool $public): View|Response
    {
        if ($authorization->signed_at && Storage::disk('local')->exists($authorization->signed_document_path)) {
            return response(Storage::disk('local')->get($authorization->signed_document_path), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        return view('projects.authorization', ['authorization' => $authorization, 'signing' => $public && ! $authorization->signed_at]);
    }

    private function justificationValues(Request $request): array
    {
        $file = $request->file('justification');

        return $file ? ['justification_path' => $file->storeAs('projects/justifications', Str::uuid().'.'.strtolower($file->getClientOriginalExtension()), 'local')] : [];
    }

    private function send(ProjectAuthorization $authorization): string
    {
        try {
            Mail::to($authorization->approver_email)->send(new ProjectAuthorizationMail($authorization));
            $authorization->update(['sent_at' => now()]);

            return 'Solicitud enviada a firma a '.$authorization->approver_email.'.';
        } catch (\Throwable $exception) {
            report($exception);

            return 'No se pudo enviar el correo a '.$authorization->approver_email.'; revísalo y usa «Reenviar».';
        }
    }
}

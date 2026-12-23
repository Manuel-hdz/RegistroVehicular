<?php

namespace App\Models;

use App\Support\AuthorizationForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Solicitud de autorización de un proyecto: datos del formato, a quién se envió y su resolución firmada. */
class ProjectAuthorization extends Model
{
    public const REJECTED = 'No autorizado';

    public const DECISIONS = ['Autorizado', 'Autorizado con cambios', self::REJECTED];

    protected $fillable = ['fields', 'document_path', 'justification_path', 'approver_email', 'sign_token', 'sent_at', 'decision', 'observations',
        'signer_name', 'signature_path', 'signed_at', 'signed_ip', 'signed_document_path', 'user_id'];

    protected $casts = ['fields' => 'array', 'sent_at' => 'datetime', 'signed_at' => 'datetime'];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function field(string $label): ?string
    {
        return AuthorizationForm::value($this->fields, $label);
    }

    /** El del formato; si trae la línea sin llenar (SIS-AUT-____) se completa con el número de solicitud. */
    public function folio(): string
    {
        return preg_replace('/_+/', str_pad((string) $this->id, 4, '0', STR_PAD_LEFT), $this->field('Folio') ?: 'SIS-AUT-_');
    }

    public function justificationName(): ?string
    {
        return $this->justification_path
            ? 'justificacion-'.Str::slug($this->folio()).'.'.pathinfo($this->justification_path, PATHINFO_EXTENSION)
            : null;
    }
}

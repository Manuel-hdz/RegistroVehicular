<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Permiso para trabajos de riesgo: se elabora, se autoriza con la lista de verificación completa y se cierra al terminar. */
class WorkPermit extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'PT';

    public const DRAFT = 'borrador';

    public const AUTHORIZED = 'autorizado';

    public const CLOSED = 'cerrado';

    public const CANCELLED = 'cancelado';

    public const STATUSES = [self::DRAFT => 'Por autorizar', self::AUTHORIZED => 'Autorizado', self::CLOSED => 'Cerrado', self::CANCELLED => 'Cancelado'];

    public const TYPES = [
        'alturas' => 'Alturas',
        'flama' => 'Flama abierta, corte y soldadura',
        'confinado' => 'Espacios confinados',
        'electrico' => 'Eléctrico',
        'maniobra' => 'Maniobras e izaje',
        'otro' => 'Otro trabajo peligroso',
    ];

    /** Trabajos que SISAD prohibía realizar a una sola persona. */
    public const NOT_ALONE = ['confinado', 'electrico'];

    public const ANSWERS = ['si' => 'Sí', 'na' => 'No aplica', 'no' => 'No'];

    /** Puntos por revisar. "general" va en todos; los demás, según el tipo de trabajo. */
    public const CHECKLIST = [
        'general' => [
            'El personal porta el equipo de protección básico obligatorio.',
            'Equipo y herramienta en buen estado.',
            'Zona de trabajo delimitada con cinta de precaución y señales de los riesgos.',
            'No hay acceso para personal ajeno al trabajo.',
            'Se avisó al supervisor del área afectada y al personal cercano.',
            'El supervisor del trabajo (o del contratista) estará presente todo el tiempo.',
            'El sitio está limpio y ordenado.',
        ],
        'alturas' => [
            'Ropa de manga larga con reflejante, casco con barbiquejo, guantes, lentes y arnés de cuerpo completo.',
            'Arnés, línea de vida con amortiguador, polea retráctil o línea de restricción en buen estado (sin soga de nylon).',
            'Punto de anclaje seguro, bien ubicado y con la resistencia requerida.',
            'Los mosquetones están enganchados a la argolla del arnés y a una estructura fija.',
            'Se tomaron precauciones por líneas eléctricas energizadas cercanas.',
            'Escalera en buen estado, amarrada y con inclinación 4 a 1.',
            'Andamios en buen estado, amarrados, con anclaje externo y plataforma fija.',
            'No hay herramienta ni material que pueda caer.',
            'No se usa montacargas para elevar personas.',
            'El departamento médico autorizó al personal para trabajar en alturas.',
        ],
        'flama' => [
            'Se retiró o cubrió el material combustible e inflamable alrededor.',
            'Extintor cargado y al alcance.',
            'Hay una persona vigilando el fuego durante el trabajo y después de terminar.',
            'Cilindros verticales, sujetos y con válvulas, mangueras y arrestadores en buen estado.',
            'Careta, peto, mangas, guantes y polainas de soldador.',
            'El área está ventilada.',
            'Tanques y tuberías vacíos, limpios y sin vapores.',
        ],
        'confinado' => [
            'Se ventiló el área antes de iniciar.',
            'Se midió y hay oxígeno suficiente.',
            'La atmósfera no es explosiva ni tóxica y no hay material combustible.',
            'No se usarán solventes para limpieza.',
            'Hay una persona afuera en comunicación todo el tiempo.',
            'El personal usa arnés y cable de seguridad sujeto al exterior.',
        ],
        'electrico' => [
            'El equipo está desenergizado y se comprobó la ausencia de tensión.',
            'Candado y tarjeta de seguridad colocados, o fusibles retirados.',
            'No hay instalaciones provisionales.',
            'Extintor de polvo químico seco al alcance.',
            'Casco, guantes y calzado dieléctricos, y lentes de seguridad.',
        ],
        'maniobra' => [
            'El operador de la grúa o montacargas tiene su licencia vigente.',
            'El personal conoce el código de señales y tiene experiencia.',
            'La carga no excede la capacidad máxima del equipo.',
            'Se desalojó el área y se retiró o protegió lo que pueda dañarse.',
            'No se dejarán cargas suspendidas sin operador.',
            'Los apoyos descansan en piso firme y nivelado.',
            'Casco, lentes, guantes y calzado con casquillo.',
        ],
        'otro' => [
            'Se identificaron los riesgos y las medidas de control, y están descritos en este permiso.',
        ],
    ];

    protected $fillable = ['folio', 'status', 'types', 'place', 'description', 'supervisor', 'contractor', 'workers', 'checklist', 'starts_at', 'ends_at',
        'notes', 'user_id', 'authorized_by', 'authorized_at', 'signature_path', 'closed_at', 'closing_notes', 'closing_photo_path'];

    protected $casts = ['types' => 'array', 'workers' => 'array', 'checklist' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime',
        'authorized_at' => 'datetime', 'closed_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function authorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::AUTHORIZED)->where('ends_at', '>=', now());
    }

    /** Autorizados cuyo horario terminó sin que nadie los cerrara. */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', self::AUTHORIZED)->where('ends_at', '<', now());
    }

    public function isExpired(): bool
    {
        return $this->status === self::AUTHORIZED && $this->ends_at->isPast();
    }

    public function typeLabels(): string
    {
        return implode(', ', array_map(fn ($type) => self::TYPES[$type] ?? $type, $this->types));
    }

    /** Motivos por los que todavía no se puede autorizar. */
    public function blockers(): array
    {
        $count = fn (string $answer) => count(array_filter($this->checklist, fn ($point) => $point['answer'] === $answer));

        return array_values(array_filter([
            $count('') ? 'Faltan '.$count('').' puntos por contestar.' : null,
            $count('no') ? $count('no').' puntos no se cumplen. Corrígelos antes de autorizar.' : null,
            $this->ends_at->isPast() ? 'El horario del permiso ya terminó.' : null,
            count($this->workers) < 2 && array_intersect(self::NOT_ALONE, $this->types) ? 'En espacios confinados y trabajo eléctrico deben ser al menos dos personas.' : null,
        ]));
    }
}

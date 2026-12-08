<?php

namespace App\Services\Sisad;

use App\Models\CostCenter;
use App\Models\User;
use App\Services\SystemAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea en este sistema los usuarios exportados de SISAD.
 *
 * - Nunca trae contraseñas: cada usuario recibe una aleatoria que nadie conoce y queda
 *   marcado para cambiarla. Sistemas le asigna una temporal desde Configuración → Usuarios.
 * - No modifica usuarios que ya existen: si el nombre de usuario ya está ocupado lo reporta.
 * - Es repetible: un usuario ya importado se reconoce por legacy_source + legacy_username.
 */
class SisadUserImporter
{
    public const STATUS_CREATED = 'nuevo';
    public const STATUS_ALREADY_IMPORTED = 'ya importado';
    public const STATUS_CONFLICT = 'conflicto';
    public const STATUS_INVALID = 'invalido';

    /**
     * @param  array<int, array<string, mixed>>  $records  Filas de la exportación (clave "users").
     * @return array{rows: array<int, array<string, mixed>>, summary: array<string, int>, unmapped_departments: array<string, int>}
     */
    public function import(array $records, bool $apply): array
    {
        $config = config('sisad.users');
        $source = $config['source'];
        $rows = [];
        $unmapped = [];

        $work = function () use ($records, $apply, $config, $source, &$rows, &$unmapped): void {
            $defaultCostCenterId = CostCenter::where('code', $config['default_cost_center_code'])->value('id');
            $seen = [];

            foreach ($records as $record) {
                $username = trim((string) ($record['usuario'] ?? ''));
                $legacyDepartment = trim((string) ($record['depto'] ?? ''));
                $department = $this->mapDepartment($legacyDepartment, $config['departments']);
                $role = $config['roles'][$this->normalize((string) ($record['tipo_usuario'] ?? ''))] ?? $config['default_role'];
                $active = $this->normalize((string) ($record['activo'] ?? '')) === 'si';
                $name = trim((string) ($record['nombre'] ?? '')) ?: $username;

                $row = [
                    'usuario' => $username,
                    'nombre' => $name,
                    'depto_sisad' => $legacyDepartment,
                    'departamento' => $department ?? '(sin asignar)',
                    'rol' => $role,
                    'activo' => $active ? 'si' : 'no',
                ];

                if ($username === '' || mb_strlen($username) > 50 || isset($seen[mb_strtolower($username)])) {
                    $rows[] = $row + ['estado' => self::STATUS_INVALID, 'detalle' => 'Usuario vacío, muy largo o repetido en el archivo.'];
                    continue;
                }
                $seen[mb_strtolower($username)] = true;

                if (User::where('legacy_source', $source)->where('legacy_username', $username)->exists()) {
                    $rows[] = $row + ['estado' => self::STATUS_ALREADY_IMPORTED, 'detalle' => ''];
                    continue;
                }

                if (User::whereRaw('LOWER(username) = ?', [mb_strtolower($username)])->exists()) {
                    $rows[] = $row + ['estado' => self::STATUS_CONFLICT, 'detalle' => 'Ya existe un usuario con ese nombre en este sistema; revisar a mano.'];
                    continue;
                }

                if ($department === null && $legacyDepartment !== '') {
                    $unmapped[$legacyDepartment] = ($unmapped[$legacyDepartment] ?? 0) + 1;
                }

                if ($apply) {
                    $user = User::create([
                        'name' => Str::limit($name, 150, ''),
                        'username' => $username,
                        // Contraseña aleatoria que nadie conoce: sin acceso hasta que Sistemas asigne una temporal.
                        'password' => Str::random(64),
                        'must_change_password' => true,
                        'role' => $role,
                        'department' => $department,
                        'module_permissions' => [],
                        'active' => $active,
                        'legacy_source' => $source,
                        'legacy_username' => $username,
                        'legacy_department' => $legacyDepartment !== '' ? Str::limit($legacyDepartment, 60, '') : null,
                        'legacy_imported_at' => now(),
                    ]);
                    if ($defaultCostCenterId) {
                        $user->costCenters()->sync([(int) $defaultCostCenterId]);
                    }
                }

                $rows[] = $row + ['estado' => self::STATUS_CREATED, 'detalle' => $department === null ? 'Departamento sin equivalencia.' : ''];
            }
        };

        if ($apply) {
            DB::transaction($work);
        } else {
            $work();
        }

        $summary = array_fill_keys([self::STATUS_CREATED, self::STATUS_ALREADY_IMPORTED, self::STATUS_CONFLICT, self::STATUS_INVALID], 0);
        foreach ($rows as $row) {
            $summary[$row['estado']]++;
        }

        if ($apply && $summary[self::STATUS_CREATED] > 0) {
            app(SystemAudit::class)->record('imported', 'Importación de usuarios desde SISAD.', [
                'subject_type' => 'users',
                'metadata' => ['summary' => $summary, 'unmapped_departments' => $unmapped],
            ]);
        }

        return ['rows' => $rows, 'summary' => $summary, 'unmapped_departments' => $unmapped];
    }

    private function mapDepartment(string $legacyDepartment, array $map): ?string
    {
        return $map[$this->normalize($legacyDepartment)] ?? null;
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(Str::ascii(trim($value)), 'UTF-8');

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }
}

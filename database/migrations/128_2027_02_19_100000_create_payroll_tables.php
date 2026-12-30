<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Nóminas de RH. Solo crea tablas nuevas; se publica antes que el código que las usa. */
return new class extends Migration
{
    public function up(): void
    {
        // Valores que cambian cada año (UMA, salario mínimo, subsidio) y políticas de la empresa, por fecha de vigencia.
        Schema::create('payroll_parameters', function (Blueprint $table) {
            $table->id();
            $table->date('effective_on')->unique();
            $table->decimal('uma', 10, 2);
            $table->decimal('minimum_wage', 10, 2);
            $table->decimal('subsidy_percent', 6, 3);
            $table->decimal('subsidy_limit', 12, 2);
            $table->decimal('risk_premium', 8, 5)->nullable();
            $table->decimal('state_tax_percent', 6, 3)->nullable();
            $table->decimal('vacation_bonus_percent', 6, 2)->default(25);
            $table->decimal('aguinaldo_days', 6, 2)->default(15);
            $table->boolean('seventh_day')->default(true);
            $table->decimal('overtime_day_hours', 4, 2)->nullable();
            $table->timestamps();
        });
        Schema::create('payroll_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->unique()->constrained('personnels')->cascadeOnDelete();
            $table->boolean('included')->default(true);
            $table->string('frequency', 12)->default('semanal');
            $table->string('payment_mode', 20)->default('banco');
            $table->decimal('payment_value', 12, 2)->nullable();
            $table->decimal('registered_sbc', 10, 2)->nullable();
            $table->string('infonavit_type', 12)->nullable();
            $table->decimal('infonavit_value', 12, 4)->nullable();
            $table->decimal('alimony_percent', 5, 2)->nullable();
            $table->timestamps();
        });
        Schema::create('payroll_concepts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('kind', 12);
            $table->string('sat_code', 5)->nullable();
            $table->boolean('taxable')->default(true);
            $table->boolean('integrates')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('payroll_recurrings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->foreignId('payroll_concept_id')->constrained('payroll_concepts');
            $table->decimal('amount', 12, 2);
            $table->decimal('total', 12, 2)->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->string('type', 12)->default('ordinaria');
            $table->string('frequency', 12)->nullable();
            $table->string('unit', 120)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->date('pay_on');
            $table->string('status', 12)->default('borrador');
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'pay_on']);
        });
        // Guarda copia de los datos del trabajador: un cambio posterior de sueldo o puesto no altera nóminas pasadas.
        Schema::create('payroll_slips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('employee_number', 50)->nullable();
            $table->string('name', 200);
            $table->string('position', 150)->nullable();
            $table->string('department', 150)->nullable();
            $table->string('unit', 150)->nullable();
            $table->string('rfc', 20)->nullable();
            $table->string('nss', 20)->nullable();
            $table->string('account_number', 50)->nullable();
            $table->decimal('daily_salary', 10, 2)->default(0);
            $table->decimal('sbc', 10, 2)->default(0);
            $table->decimal('days_paid', 7, 3)->default(0);
            $table->text('inputs')->nullable();
            $table->decimal('gross', 12, 2)->default(0);
            $table->decimal('taxable', 12, 2)->default(0);
            $table->decimal('isr', 12, 2)->default(0);
            $table->decimal('subsidy', 12, 2)->default(0);
            $table->decimal('imss', 12, 2)->default(0);
            $table->decimal('deductions', 12, 2)->default(0);
            $table->decimal('net', 12, 2)->default(0);
            $table->decimal('bank_amount', 12, 2)->default(0);
            $table->decimal('cash_amount', 12, 2)->default(0);
            $table->decimal('employer_cost', 12, 2)->default(0);
            $table->text('employer_detail')->nullable();
            $table->text('warnings')->nullable();
            $table->timestamps();
            $table->unique(['payroll_run_id', 'personnel_id']);
        });
        Schema::create('payroll_slip_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_slip_id')->constrained('payroll_slips')->cascadeOnDelete();
            $table->string('code', 30);
            $table->foreignId('payroll_concept_id')->nullable()->constrained('payroll_concepts');
            $table->foreignId('payroll_recurring_id')->nullable()->constrained('payroll_recurrings')->nullOnDelete();
            $table->string('name', 100);
            $table->string('kind', 12);
            $table->string('sat_code', 5)->nullable();
            $table->string('source', 12)->default('auto');
            $table->decimal('quantity', 9, 3)->nullable();
            $table->decimal('amount', 12, 2);
            $table->decimal('taxable', 12, 2)->default(0);
            $table->decimal('exempt', 12, 2)->default(0);
            $table->timestamps();
            $table->index(['code', 'payroll_slip_id']);
        });

        $now = now();
        $base = ['uma' => 117.31, 'created_at' => $now, 'updated_at' => $now];
        DB::table('payroll_parameters')->insert([
            $base + ['effective_on' => '2026-02-01', 'minimum_wage' => 315.04, 'subsidy_percent' => 15.02, 'subsidy_limit' => 11492.66],
            // Enero 2027: 17.82 % sobre la UMA de 2026 (DOF 28/12/2026). Desde el 1 de febrero es 17.13 % sobre la UMA nueva, que se captura en pantalla.
            $base + ['effective_on' => '2027-01-01', 'minimum_wage' => 348.12, 'subsidy_percent' => 17.82, 'subsidy_limit' => 12699.39],
        ]);
        DB::table('payroll_concepts')->insert(array_map(fn ($c) => ['name' => $c[0], 'kind' => $c[1], 'sat_code' => $c[2], 'taxable' => $c[3],
            'integrates' => $c[4], 'active' => true, 'created_at' => $now, 'updated_at' => $now], [
                ['Bono de productividad', 'percepcion', '038', true, true],
                ['Premio de puntualidad', 'percepcion', '010', true, false],
                ['Premio de asistencia', 'percepcion', '049', true, false],
                ['Bonificación', 'percepcion', '038', true, true],
                ['Préstamo de la empresa', 'deduccion', '004', false, false],
                ['FONACOT', 'deduccion', '011', false, false],
                ['Comedor', 'deduccion', '004', false, false],
                ['Anticipo de salario', 'deduccion', '012', false, false],
                ['Otro descuento', 'deduccion', '004', false, false],
            ]));
    }

    public function down(): void
    {
        foreach (['payroll_slip_lines', 'payroll_slips', 'payroll_runs', 'payroll_recurrings', 'payroll_concepts', 'payroll_profiles', 'payroll_parameters'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

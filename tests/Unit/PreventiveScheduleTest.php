<?php

namespace Tests\Unit;

use App\Models\MaintenancePlan;
use App\Models\PreventiveService;
use App\Services\PreventiveSchedule;
use PHPUnit\Framework\TestCase;

class PreventiveScheduleTest extends TestCase
{
    private function plans(int ...$steps)
    {
        return collect($steps)->map(fn ($step) => new MaintenancePlan(['code' => 'G'.$step, 'name' => 'Gama '.$step, 'family' => 'X', 'step' => $step]));
    }

    private function last(float $reading): PreventiveService
    {
        return new PreventiveService(['reading' => $reading]);
    }

    public function test_rotation_status_and_early_service(): void
    {
        $plans = $this->plans(250, 500, 750, 1000);

        $due = PreventiveSchedule::due($plans, 1240, $this->last(1003));
        $this->assertSame([1250, 'G250', 10.0, 'proximo'], [$due['next'], $due['plan']->code, $due['remaining'], $due['status']]);

        $this->assertSame('G500', PreventiveSchedule::due($plans, 1400, $this->last(1250))['plan']->code); // 1500 → 500
        $this->assertSame('G1000', PreventiveSchedule::due($plans, 1900, $this->last(1750))['plan']->code); // 2000 → 1000
        $this->assertSame(1500, PreventiveSchedule::due($plans, 1245, $this->last(1240))['next']); // hecho antes: cuenta como el de 1250
        $this->assertSame('vencido', PreventiveSchedule::due($plans, 1290, $this->last(1000))['status']);
        $this->assertSame('al_dia', PreventiveSchedule::due($plans, 1100, $this->last(1000))['status']);
        $this->assertSame('sin_lectura', PreventiveSchedule::due($plans, null, null)['status']);

        $noService = PreventiveSchedule::due($plans, 1310, null);
        $this->assertSame([1500, 'G500'], [$noService['next'], $noService['plan']->code]);

        $scoop = $this->plans(50, 250, 500);
        $this->assertSame('G50', PreventiveSchedule::due($scoop, 290, $this->last(250))['plan']->code); // 300 → 50
        $this->assertSame('G500', PreventiveSchedule::due($scoop, 490, $this->last(450))['plan']->code);
    }
}

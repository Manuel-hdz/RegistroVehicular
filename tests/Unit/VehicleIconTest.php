<?php

namespace Tests\Unit;

use App\Models\Vehicle;
use PHPUnit\Framework\TestCase;

class VehicleIconTest extends TestCase
{
    public function test_icon_follows_family_and_captured_type_wins(): void
    {
        $this->assertSame('perforacion', (new Vehicle(['family' => ' jumbos ']))->iconType());
        $this->assertSame('otro', (new Vehicle(['family' => 'CONTROLES']))->iconType());
        $this->assertSame('auto', (new Vehicle())->iconType());
        $this->assertSame('pickup', (new Vehicle(['family' => 'SCOOP', 'vtype' => 'pickup']))->iconType());
    }
}

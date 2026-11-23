<?php

namespace Tests\Unit;

use App\Support\StatusState;
use PHPUnit\Framework\TestCase;

class StatusStateTest extends TestCase
{
    public function test_worse_state_wins(): void
    {
        $this->assertSame('major', StatusState::worse('operational', 'major'));
        $this->assertSame('maintenance', StatusState::worse('operational', 'maintenance'));
        $this->assertSame('major', StatusState::worse('major', 'degraded'));
    }

    public function test_banner_ignores_unknown_services(): void
    {
        $this->assertSame('operational', StatusState::banner(['unknown', 'operational']));
        $this->assertSame('partial', StatusState::banner(['unknown', 'degraded', 'partial']));
    }
}

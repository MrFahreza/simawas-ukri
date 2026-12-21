<?php

namespace Tests\Unit;

use App\Support\PyRound;
use PHPUnit\Framework\TestCase;

class PyRoundTest extends TestCase
{
    public function test_pembulatan_sama_dengan_round_python(): void
    {
        $this->assertSame(1.12, PyRound::round(1.125, 2));
        $this->assertSame(0.12, PyRound::round(0.125, 2));
        $this->assertSame(2.67, PyRound::round(2.675, 2));
        $this->assertSame(1.0, PyRound::round(1.005, 2));
        $this->assertSame(0.35, PyRound::round(0.35, 2));
        $this->assertSame(0.7, PyRound::round(0.7000000000000001, 4));
    }
}

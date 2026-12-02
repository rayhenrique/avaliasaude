<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use App\Console\Commands\BootstrapSuperadmin;
use PHPUnit\Framework\TestCase;

class BootstrapSuperadminInteractionTest extends TestCase
{
    public function test_preflight_refuses_non_interactive_execution_without_booting_the_application(): void
    {
        $this->assertSame('Execute este comando em um terminal interativo.', (new BootstrapSuperadmin)->preflight(false));
    }
}

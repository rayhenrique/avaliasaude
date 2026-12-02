<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Console\Commands\BootstrapSuperadmin;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BootstrapSuperadminTest extends TestCase
{
    use DatabaseTransactions;

    public function test_preflight_does_not_create_an_admin_automatically(): void
    {
        $command = new BootstrapSuperadmin;
        $before = User::count();

        $this->assertNull($command->preflight(true));
        $this->assertSame($before, User::count());
    }

    public function test_preflight_refuses_a_second_superadmin_even_if_the_existing_one_is_inactive(): void
    {
        User::factory()->create(['role' => UserRole::Superadmin, 'is_active' => false]);
        $before = User::count();

        $this->assertSame('Já existe um Superadmin.', (new BootstrapSuperadmin)->preflight(true));
        $this->assertSame($before, User::count());
    }
}

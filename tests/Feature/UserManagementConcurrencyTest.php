<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\UserManagementService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class UserManagementConcurrencyTest extends TestCase
{
    #[TestWith([true])]
    #[TestWith([false])]
    public function test_competing_admin_mutations_serialize_and_revalidate_authorization(bool $deactivateFirst): void
    {
        $default = DB::getDefaultConnection();
        config(['database.connections.competing_admin' => config("database.connections.{$default}")]);
        $competing = DB::connection('competing_admin');
        $service = app(UserManagementService::class);
        $ids = [];

        try {
            // Both connections must see the same committed fixtures for a real lock contention check.
            $first = User::factory()->create(['role' => UserRole::Superadmin]);
            $ids[] = $first->id;
            $second = User::factory()->create(['role' => UserRole::Superadmin]);
            $ids[] = $second->id;
            $staleActor = $competing->table('users')->where('id', $second->id)->first();
            $this->assertSame('superadmin', $staleActor->role);

            $collision = false;
            Event::listen('eloquent.updated: '.User::class, function (User $changed) use ($competing, $first, $second, &$collision): void {
                if (! $changed->is($second)) {
                    return;
                }

                // The first write is still uncommitted. Probe the lock on the other Superadmin,
                // whose row would be the target of the second mutation.
                try {
                    $competing->transaction(fn () => $competing->table('users')->where('id', $first->id)
                        ->lock('for update nowait')->first());
                } catch (QueryException $exception) {
                    $this->assertSame(3572, $exception->errorInfo[1]);
                    $collision = true;
                }
            });

            if ($deactivateFirst) {
                $service->deactivate($first, $second);
            } else {
                $service->update($first, $second, ['role' => 'rh']);
            }
            $this->assertTrue($collision, 'The competing transaction must encounter the Superadmin row lock.');

            DB::setDefaultConnection('competing_admin');
            try {
                if ($deactivateFirst) {
                    $service->update($second, $first, ['role' => 'rh']);
                } else {
                    $service->deactivate($second, $first);
                }
                $this->fail('A stale Superadmin must lose write authority after the competing transaction commits.');
            } catch (AuthorizationException) {
                $this->assertDatabaseHas('users', ['id' => $first->id, 'is_active' => true, 'role' => 'superadmin']);
                $this->assertSame(1, User::query()->whereKey($ids)->where('role', UserRole::Superadmin)->where('is_active', true)->count());
            }
        } finally {
            DB::setDefaultConnection($default);
            DB::purge('competing_admin');
            User::query()->whereKey($ids)->delete();
        }
    }
}

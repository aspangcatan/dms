<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserPrivilege;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * Laravel releases add new ways to write. Each one must be refused on the
 * shared tdh_user tables, and each one that changes rows on append-only tables.
 */
class WriteGuardTest extends TestCase
{
    use RefreshDatabase;

    private const CHANGES = [
        'update' => [['level' => 'x']],
        'updateFrom' => [['level' => 'x']],
        'updateOrInsert' => [['id' => 1], ['level' => 'x']],
        'upsert' => [[['id' => 1, 'level' => 'x']], ['id'], ['level']],
        'increment' => ['user_id'],
        'decrement' => ['user_id'],
        'incrementEach' => [['user_id' => 1]],
        'decrementEach' => [['user_id' => 1]],
        'touch' => ['level'],
        'delete' => [],
        'forceDelete' => [],
        'truncate' => [],
    ];

    private const ADDITIONS = [
        'insert' => [['user_id' => 1, 'syscode' => 'a', 'level' => 'x']],
        'insertOrIgnore' => [['user_id' => 1, 'syscode' => 'b', 'level' => 'x']],
        'insertGetId' => [['user_id' => 1, 'syscode' => 'c', 'level' => 'x']],
        'insertOrIgnoreReturning' => [['user_id' => 1, 'syscode' => 'd', 'level' => 'x'], ['id'], ['id']],
        'insertUsing' => [['level'], 'select 1'],
        'insertOrIgnoreUsing' => [['level'], 'select 1'],
        'fillAndInsert' => [[['user_id' => 1, 'syscode' => 'e', 'level' => 'x']]],
        'fillAndInsertOrIgnore' => [[['user_id' => 1, 'syscode' => 'g', 'level' => 'x']]],
        'fillAndInsertGetId' => [['user_id' => 1, 'syscode' => 'h', 'level' => 'x']],
        'create' => [['user_id' => 1, 'syscode' => 'f', 'level' => 'x']],
    ];

    public function test_nothing_can_write_to_tdh_user(): void
    {
        User::factory()->doctor()->create();
        $before = UserPrivilege::query()->get()->toArray();
        $this->app['env'] = 'production';

        foreach (self::CHANGES + self::ADDITIONS as $method => $arguments) {
            $this->assertRefused(fn () => UserPrivilege::query()->{$method}(...$arguments), $method);
        }

        $this->assertSame($before, UserPrivilege::query()->get()->toArray());
    }

    public function test_nothing_can_change_the_audit_log(): void
    {
        AuditLog::create(['action' => 'auth.login', 'user_id' => 1]);
        $before = AuditLog::query()->get()->toArray();

        foreach (self::CHANGES as $method => $arguments) {
            $this->assertRefused(fn () => AuditLog::query()->{$method}(...$arguments), $method);
        }

        $this->assertSame($before, AuditLog::query()->get()->toArray());
    }

    private function assertRefused(callable $write, string $method): void
    {
        try {
            $write();
        } catch (LogicException $exception) {
            $this->assertMatchesRegularExpression('/read-only|append-only/', $exception->getMessage(), $method);

            return;
        } catch (\Throwable $exception) {
            $this->fail("{$method} was not refused by the guard: {$exception->getMessage()}");
        }

        $this->fail("{$method} was not refused.");
    }
}

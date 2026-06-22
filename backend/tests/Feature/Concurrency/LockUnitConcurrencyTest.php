<?php

namespace Tests\Feature\Concurrency;

use App\Models\Deal;
use App\Models\Unit;
use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * The no-double-booking guarantee (CLAUDE.md hard rule #1) can only be proven by a
 * genuine race: two separate OS processes, each opening its own Postgres
 * connection, hitting LockUnit for the same unit at (as close to) the same instant.
 *
 * Three things a normal `php artisan test` run cannot give us, so this test
 * deliberately does NOT extend Tests\TestCase / use RefreshDatabase:
 *
 * 1. sqlite :memory: (phpunit.xml's default testing connection) isolates each
 *    connection into its own private database — a second process could never even
 *    see the unit/deal rows this test creates. We point the `pgsql` connection at a
 *    dedicated `habitacion_test` Postgres database instead, for both this process
 *    and the spawned server.
 * 2. RefreshDatabase wraps each test in an uncommitted transaction. The spawned
 *    `php artisan serve` process is a different connection — under Postgres MVCC it
 *    would never see this test's setup data. We migrate:fresh once and let writes
 *    commit normally.
 * 3. PHP's built-in dev server handles one request at a time unless
 *    PHP_CLI_SERVER_WORKERS is set — without it, two "concurrent" curl calls would
 *    just queue up and run sequentially, and the test would pass even with a
 *    completely unsynchronized, buggy implementation (there'd never be an actual
 *    race for the row lock). We explicitly enable worker processes for the
 *    spawned server.
 */
class LockUnitConcurrencyTest extends TestCase
{
    private const TEST_DATABASE = 'habitacion_test';

    private const PORT = '8199';

    private ?InvokedProcess $serverProcess = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.pgsql.database' => self::TEST_DATABASE]);
        DB::purge('pgsql');
        DB::setDefaultConnection('pgsql');

        Artisan::call('migrate:fresh', ['--force' => true]);

        $this->serverProcess = Process::path(base_path())
            ->env([
                // phpunit.xml sets DB_CONNECTION=sqlite/DB_DATABASE=:memory: for this
                // PHPUnit process, and child processes inherit the parent environment
                // by default — both must be overridden explicitly, or the spawned
                // server would silently boot against sqlite instead of the real
                // Postgres test database this test just migrated.
                'DB_CONNECTION' => 'pgsql',
                'DB_DATABASE' => self::TEST_DATABASE,
                'PHP_CLI_SERVER_WORKERS' => '4',
            ])
            // --no-reload is required: Laravel's serve command otherwise wraps the
            // built-in PHP server in a file-watching reloader that silently ignores
            // PHP_CLI_SERVER_WORKERS and falls back to a single (non-concurrent)
            // server process — defeating the entire point of this test.
            ->start('php artisan serve --port='.self::PORT.' --no-reload');

        $this->waitUntilServerIsUp();
    }

    protected function tearDown(): void
    {
        $this->serverProcess?->stop(timeout: 3, signal: SIGKILL);

        // Belt-and-suspenders: --no-reload's PHP_CLI_SERVER_WORKERS forks worker
        // processes that don't always go down with the parent on ->stop(). A
        // leftover process squatting on the port would make the *next* run silently
        // talk to a stale server instead of failing loudly, which is worse than
        // killing a port directly here.
        Process::run('lsof -ti:'.self::PORT.' | xargs kill -9');

        parent::tearDown();
    }

    public function test_only_one_of_two_concurrent_lock_attempts_on_the_same_unit_succeeds(): void
    {
        $unit = Unit::create([
            'unit_id' => 'CONC.01',
            'floor' => 1,
            'door' => '01',
            'area_m2' => 30,
            'features' => [],
            'asking_price_eur' => 100000,
            'includes_parking' => true,
            'status' => 'available',
        ]);

        $dealA = Deal::create(['unit_id' => $unit->id, 'session_token' => 'session-a', 'status' => 'draft']);
        $dealB = Deal::create(['unit_id' => $unit->id, 'session_token' => 'session-b', 'status' => 'draft']);

        $base = 'http://127.0.0.1:'.self::PORT;

        $results = Process::pool(function ($pool) use ($base, $dealA, $dealB) {
            $pool->as('a')->command([
                'curl', '-s', '-o', '/dev/null', '-w', '%{http_code}',
                '-X', 'POST', "{$base}/api/deals/{$dealA->id}/lock",
            ]);
            $pool->as('b')->command([
                'curl', '-s', '-o', '/dev/null', '-w', '%{http_code}',
                '-X', 'POST', "{$base}/api/deals/{$dealB->id}/lock",
            ]);
        })->start()->wait();

        $statusA = trim($results['a']->output());
        $statusB = trim($results['b']->output());

        $codes = [$statusA, $statusB];
        sort($codes);

        $this->assertSame(
            ['200', '409'],
            $codes,
            "Expected exactly one 200 and one 409, got A={$statusA} B={$statusB}"
        );

        $unit->refresh();
        $this->assertSame('locked', $unit->status);

        $winningDealId = $statusA === '200' ? $dealA->id : $dealB->id;
        $losingDealId = $statusA === '200' ? $dealB->id : $dealA->id;

        $this->assertSame($winningDealId, $unit->current_deal_id);
        $this->assertSame('locking', Deal::find($winningDealId)->status);
        $this->assertSame('draft', Deal::find($losingDealId)->status);
    }

    private function waitUntilServerIsUp(): void
    {
        $deadline = microtime(true) + 5;

        while (microtime(true) < $deadline) {
            $result = Process::run('curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:'.self::PORT.'/up');

            if (trim($result->output()) === '200') {
                return;
            }

            usleep(100_000);
        }

        $this->fail('Test HTTP server did not start in time.');
    }
}

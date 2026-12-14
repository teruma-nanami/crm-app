<?php

namespace Tests\Feature;

use App\Testing\ConcurrentCommand;
use App\UseCases\Shared\ConcurrencyProbe;
use Database\Seeders\BaseDataSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Tests\TestCase;

/**
 * 同時実行のテストの共通処理（R1-022）。
 *
 * テストをトランザクションで包まず（DatabaseTruncation）、子プロセス（`testing:concurrent`）を
 * 2本同時に起動して別々の DB 接続で処理を重ね、両方の終了後に DB の状態を確かめる。
 * テスト本体が MySQL の名前つきロックを持ったまま子を起動し、子がロック待ちになったことを
 * 確かめてから放すことで、開始と処理の途中の地点（ConcurrencyProbe）を揃える。
 */
abstract class ConcurrentTestCase extends TestCase
{
    use DatabaseTruncation;

    /** 待機を打ち切る秒数 */
    private const WAIT_SECONDS = 10;

    private const POLL_MICROSECONDS = 50_000;

    private const TESTING_DATABASE = 'crm_db_testing';

    protected function setUp(): void
    {
        parent::setUp();

        // 最初の1回はマイグレーションだけで空にも seed にもならない（Laravel の仕様）ため、ここで揃える
        $this->truncateTablesForAllConnections();
        $this->seed(BaseDataSeeder::class);
    }

    protected function tearDown(): void
    {
        // 子プロセスがコミットした行を残さない（ほかのテストへ影響させない）
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    /**
     * 子プロセスで API を同時に呼び、それぞれの応答（status と body）を呼んだ順に返す。
     *
     * @param  list<array{method: string, uri: string, actor: string, body?: array<string, mixed>}>  $calls
     * @param  list<string>  $probes  重ねる地点（`ConcurrencyProbe::reach()` の名前）。順に揃える
     * @return list<array{status: int, body: mixed}>
     */
    protected function callConcurrently(array $calls, array $probes = []): array
    {
        $locks = [ConcurrentCommand::START_LOCK, ...array_map(ConcurrencyProbe::lockName(...), $probes)];
        foreach ($locks as $name) {
            $this->acquireLock($name);
        }

        $running = Process::pool(function (Pool $pool) use ($calls, $probes): void {
            foreach ($calls as $i => $call) {
                $pool->as("call{$i}")
                    ->timeout(60)
                    ->env($this->childEnvironment())
                    ->command($this->childCommand($call, $probes));
            }
        })->start();

        try {
            foreach ($locks as $name) {
                $this->waitUntilWaiting($name, count($calls));
                $this->releaseLock($name);
            }
            $results = $running->wait()->collect();
        } finally {
            DB::selectOne('SELECT RELEASE_ALL_LOCKS()');
            $running->stop();
        }

        $responses = [];
        foreach ($calls as $i => $call) {
            $result = $results->get("call{$i}");
            if (! $result->successful()) {
                throw new RuntimeException("子プロセスが失敗しました: {$result->errorOutput()}{$result->output()}");
            }
            $lines = array_values(array_filter(explode("\n", trim($result->output()))));
            /** @var array{status: int, body: mixed} $response */
            $response = json_decode((string) end($lines), true, flags: JSON_THROW_ON_ERROR);
            $responses[] = $response;
        }

        return $responses;
    }

    /**
     * @return array<string, string>
     */
    private function childEnvironment(): array
    {
        return [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => self::TESTING_DATABASE,
            'DB_URL' => '',
            'CACHE_STORE' => 'array',
            'SESSION_DRIVER' => 'array',
            'TESTING_NOW' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array{method: string, uri: string, actor: string, body?: array<string, mixed>}  $call
     * @param  list<string>  $probes
     * @return list<string>
     */
    private function childCommand(array $call, array $probes): array
    {
        return [
            PHP_BINARY,
            base_path('artisan'),
            'testing:concurrent',
            $call['method'],
            $call['uri'],
            $call['actor'],
            '--body='.json_encode($call['body'] ?? [], JSON_THROW_ON_ERROR),
            ...array_map(fn (string $point) => '--probe='.$point, $probes),
        ];
    }

    private function acquireLock(string $name): void
    {
        DB::selectOne('SELECT GET_LOCK('.DB::getPdo()->quote($name).', 0) AS acquired');
    }

    private function releaseLock(string $name): void
    {
        DB::selectOne('SELECT RELEASE_LOCK('.DB::getPdo()->quote($name).')');
    }

    /**
     * 指定の名前つきロックを待っている接続が、指定の数になるまで待つ。
     */
    private function waitUntilWaiting(string $name, int $expected): void
    {
        $deadline = microtime(true) + self::WAIT_SECONDS;
        do {
            $waiting = DB::selectOne(
                "SELECT COUNT(*) AS waiting FROM information_schema.PROCESSLIST WHERE STATE = 'User lock' AND INFO LIKE ?",
                ['%'.DB::getPdo()->quote($name).'%'],
            );
            if ((int) $waiting?->waiting >= $expected) {
                return;
            }
            usleep(self::POLL_MICROSECONDS);
        } while (microtime(true) < $deadline);

        throw new RuntimeException("{$name} を待つ接続が {$expected} 本になりませんでした");
    }
}

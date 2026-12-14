<?php

namespace App\Testing;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 同時実行のテスト用に、API を1回呼んで結果を JSON で出す（`app()->environment('testing')` のときだけ登録）。
 *
 * テスト本体が2本同時に起動し、DB に別々の接続を開いて処理を重ねる。
 * 開始は MySQL の名前つきロック `concurrent-start` で揃える。
 */
class ConcurrentCommand extends Command
{
    public const START_LOCK = 'concurrent-start';

    /** テスト用 DB 以外では動かさない */
    private const TESTING_DATABASE = 'crm_db_testing';

    private const LOCK_WAIT_SECONDS = 10;

    protected $signature = 'testing:concurrent
        {method : HTTP メソッド}
        {uri : /api から始まるパス}
        {actor : 操作するユーザーの ID}
        {--body= : JSON の本文}
        {--probe=* : 有効にする同期地点（ConcurrencyProbe）}';

    protected $description = 'テスト専用：同時実行のテストのために API を1回呼ぶ';

    public function handle(Kernel $kernel): int
    {
        if (DB::getDatabaseName() !== self::TESTING_DATABASE) {
            throw new RuntimeException('テスト用 DB 以外では実行できません');
        }

        if (($now = getenv('TESTING_NOW')) !== false && $now !== '') {
            Carbon::setTestNow(Carbon::parse($now));
        }
        config(['testing.probes' => $this->option('probe')]);

        $this->waitForStart();

        // セッションを使わず、操作するユーザーをログイン済みとして扱う（auth:sanctum は web ガードのユーザーを使う）
        Auth::guard('web')->setUser(User::query()->findOrFail((string) $this->argument('actor')));

        $body = (string) $this->option('body');
        $request = Request::create(
            (string) $this->argument('uri'),
            strtoupper((string) $this->argument('method')),
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            content: $body,
        );
        $response = $kernel->handle($request);

        $this->line((string) json_encode([
            'status' => $response->getStatusCode(),
            'body' => json_decode((string) $response->getContent(), true),
        ], JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }

    /**
     * テスト本体が持つ開始のロックが外れるまで待つ。取れたらすぐ放し、処理を始める。
     */
    private function waitForStart(): void
    {
        // テスト本体が、待っている接続を見分けられるよう、名前は SQL に直接入れる（定数のみ）
        $name = DB::getPdo()->quote(self::START_LOCK);
        $acquired = DB::selectOne('SELECT GET_LOCK('.$name.', '.self::LOCK_WAIT_SECONDS.') AS acquired');
        if ((int) $acquired?->acquired !== 1) {
            throw new RuntimeException('開始の合図を待ち切れませんでした');
        }
        DB::selectOne('SELECT RELEASE_LOCK('.$name.')');
    }
}

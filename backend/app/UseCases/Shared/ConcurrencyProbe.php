<?php

namespace App\UseCases\Shared;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 同時実行のテスト用の同期地点。本番・開発では何もしない。
 *
 * テストの子プロセス（`testing:concurrent`）が地点を有効にしたときだけ、
 * MySQL の名前つきロックを一瞬取って放す。テスト本体が同じ名前のロックを持っている間は、
 * ここで待たされるため、2つの処理を同じ地点で重ねられる（R1-022）。
 */
class ConcurrencyProbe
{
    /** 待つ秒数の上限 */
    private const WAIT_SECONDS = 10;

    public static function lockName(string $point): string
    {
        return 'probe:'.$point;
    }

    public static function reach(string $point): void
    {
        if (! app()->environment('testing')) {
            return;
        }
        if (! in_array($point, config('testing.probes', []), true)) {
            return;
        }

        // テスト本体が、待っている接続を見分けられるよう、名前は SQL に直接入れる（定数のみ）
        $name = DB::getPdo()->quote(self::lockName($point));
        $acquired = DB::selectOne('SELECT GET_LOCK('.$name.', '.self::WAIT_SECONDS.') AS acquired');
        if ((int) $acquired?->acquired !== 1) {
            throw new RuntimeException("同期地点 {$point} で待ち切れませんでした");
        }
        DB::selectOne('SELECT RELEASE_LOCK('.$name.')');
    }
}

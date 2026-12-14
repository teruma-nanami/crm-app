<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * どの環境・どのテストの前にも入っているべき固定行を入れる。
 * `DatabaseSeeder` と、同時実行のテストの `$seeder` の両方から使う。
 * 固定行を持つ表（自社情報・全体チャンネル）を作る Issue が、それぞれここへ追記する。
 */
class BaseDataSeeder extends Seeder
{
    public function run(): void
    {
        //
    }
}

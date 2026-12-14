<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * どの環境・どのテストの前にも入っているべき固定行を入れる。
 * `DatabaseSeeder` と、同時実行のテストの `$seeder` の両方から使う。
 * 固定行を持つ表（自社情報・全体チャンネル）を作る Issue が、それぞれここへ追記する。
 */
class BaseDataSeeder extends Seeder
{
    public function run(): void
    {
        // 自社情報の1行。既にあれば（本番で編集済みなど）変えない
        DB::table('company_settings')->insertOrIgnore([
            'id' => CompanySetting::ID,
            'name' => '（未設定）',
            'lock_version' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

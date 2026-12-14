<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * アプリケーションのデータベースに初期データを投入する。
     */
    public function run(): void
    {
        $this->call(BaseDataSeeder::class);

        if (! app()->environment('local')) {
            return;
        }

        User::factory()->create([
            'name' => 'テスト管理者',
            'email' => 'test@example.com',
            'role' => UserRole::Admin,
        ]);
    }
}

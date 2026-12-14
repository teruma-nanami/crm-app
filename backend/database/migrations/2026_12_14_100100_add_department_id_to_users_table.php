<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーションを実行する。
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 所属ユーザーがいる部署は消せない（RESTRICT）
            $table->foreignUlid('department_id')
                ->nullable()
                ->after('role')
                ->constrained('departments')
                ->restrictOnDelete();
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};

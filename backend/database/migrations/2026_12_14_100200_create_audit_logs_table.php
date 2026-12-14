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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // 操作した人（Seeder・スケジューラは NULL）
            $table->foreignUlid('user_id')->nullable()->constrained('users')->restrictOnDelete();
            // 1=作成、2=更新、3=削除、4=状態変更
            $table->unsignedTinyInteger('action');
            $table->string('auditable_type', 50);
            $table->string('auditable_id', 26);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            // 更新・削除しないため created_at だけを持つ
            $table->dateTime('created_at');

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('created_at');
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};

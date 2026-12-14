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
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            // 活動メモは企業・担当者の削除を止める参照のため、いずれも RESTRICT
            $table->foreignUlid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUlid('contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            // deal_id の外部キーは、商談の表を作る Issue（#9）で追加する
            $table->char('deal_id', 26)->nullable();
            // 記録した人。ユーザーは削除しない（無効化する）ため RESTRICT
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('type');
            $table->dateTime('occurred_at');
            $table->text('content');
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'occurred_at']);
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};

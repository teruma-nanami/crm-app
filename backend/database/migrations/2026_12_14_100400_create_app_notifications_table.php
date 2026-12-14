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
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();
            // 通知先。ユーザーは削除せず無効化するため CASCADE にしない
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            // 1=タスクの期限（当日）、2=タスクの期限切れ、3=問い合わせの担当割り当て、4=在庫不足、5=入金期限の超過
            $table->unsignedTinyInteger('type');
            // task・inquiry・product・invoice
            $table->string('subject_type', 20);
            $table->char('subject_id', 26);
            $table->string('message', 255);
            // 作った日（同じ通知を1日1回にするための重複防止用）
            $table->date('notify_date');
            $table->dateTime('read_at')->nullable();
            $table->dateTime('created_at');

            $table->unique(
                ['user_id', 'type', 'subject_type', 'subject_id', 'notify_date'],
                'app_notifications_unique_daily',
            );
            $table->index(['user_id', 'read_at']);
            // 90日を過ぎた通知の削除用
            $table->index('created_at');
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};

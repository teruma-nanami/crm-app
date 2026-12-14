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
        Schema::create('deals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // 商談のある企業・担当者は消さない（アーカイブする）ため RESTRICT
            $table->foreignUlid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUlid('contact_id')->nullable()->constrained('contacts')->restrictOnDelete();
            // 担当営業。ユーザーは削除しない（無効化する）ため RESTRICT
            $table->foreignUlid('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 100);
            $table->unsignedBigInteger('amount');
            $table->date('expected_close_date')->nullable();
            $table->unsignedTinyInteger('stage');
            $table->unsignedTinyInteger('lost_reason')->nullable();
            $table->string('lost_note', 500)->nullable();
            $table->date('closed_on')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();

            $table->index(['stage', 'closed_on']);
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};

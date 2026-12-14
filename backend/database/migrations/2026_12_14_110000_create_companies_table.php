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
        Schema::create('companies', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 100)->index();
            $table->string('industry', 50)->nullable();
            $table->string('postal_code', 8)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('website', 255)->nullable();
            $table->unsignedTinyInteger('status')->index();
            // 担当営業。ユーザーは削除しない（無効化する）ため RESTRICT
            $table->foreignUlid('owner_id')->constrained('users')->restrictOnDelete();
            $table->text('memo')->nullable();
            $table->dateTime('archived_at')->nullable()->index();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};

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
        Schema::create('contacts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // 所属企業。担当者のいる企業は消さない（アーカイブする）ため RESTRICT
            $table->foreignUlid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('name', 50)->index();
            $table->string('department', 50)->nullable();
            $table->string('title', 50)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('memo')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};

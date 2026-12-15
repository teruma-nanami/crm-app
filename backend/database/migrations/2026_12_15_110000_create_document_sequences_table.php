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
        Schema::create('document_sequences', function (Blueprint $table) {
            // 1=見積、2=受注、3=請求
            $table->unsignedTinyInteger('type');
            $table->unsignedSmallInteger('year');
            // 最後に振った連番
            $table->unsignedInteger('last_number');

            $table->primary(['type', 'year']);
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};

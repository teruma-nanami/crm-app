<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーションを実行する。活動メモは商談の削除を止める参照のため RESTRICT。
     */
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->foreign('deal_id')->references('id')->on('deals')->restrictOnDelete();
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropForeign(['deal_id']);
        });
    }
};

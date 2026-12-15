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
        Schema::create('products', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            // 単価（税抜）。0〜99,999,999
            $table->unsignedBigInteger('unit_price');
            // 現在の在庫数（0〜999,999）。商品行をロックしたうえで、stock_movements と同じトランザクションでだけ更新する
            $table->unsignedInteger('stock_quantity')->default(0);
            // 発注点（0〜999,999）
            $table->unsignedInteger('reorder_point')->default(0);
            $table->text('memo')->nullable();
            $table->dateTime('archived_at')->nullable();
            // 商品情報の編集用。在庫数の増減では変えない
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

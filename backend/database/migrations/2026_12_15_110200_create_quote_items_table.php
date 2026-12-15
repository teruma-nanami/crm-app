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
        Schema::create('quote_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('quote_id')->constrained('quotes')->cascadeOnDelete();
            // 表示順（1から）
            $table->unsignedSmallInteger('sort_order');
            // 明細のある商品は消さない（アーカイブする）ため RESTRICT。自由入力の行は NULL
            $table->foreignUlid('product_id')->nullable()->constrained('products')->restrictOnDelete();
            // 商品の行は商品名のスナップショット
            $table->string('name', 100);
            $table->string('product_code', 50)->nullable();
            $table->unsignedInteger('quantity');
            // 単価（税抜）。0〜99,999,999
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('amount');
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('quote_items');
    }
};

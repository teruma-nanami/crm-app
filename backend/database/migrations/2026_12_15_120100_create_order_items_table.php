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
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            // 受注は削除しないため RESTRICT
            $table->foreignUlid('order_id')->constrained('orders')->restrictOnDelete();
            // 見積の明細から写す（受注の確定後は変えない）
            $table->unsignedSmallInteger('sort_order');
            // 明細のある商品は消さない（アーカイブする）ため RESTRICT。自由入力の行は NULL
            $table->foreignUlid('product_id')->nullable()->constrained('products')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('product_code', 50)->nullable();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('amount');
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};

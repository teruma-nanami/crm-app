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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            // 履歴のある商品は消さない（アーカイブする）ため RESTRICT
            $table->foreignUlid('product_id')->constrained('products')->restrictOnDelete();
            // 1=入庫、2=棚卸し、3=受注、4=受注キャンセル
            $table->unsignedTinyInteger('type');
            // 増減（−999,999〜999,999）
            $table->integer('quantity_change');
            // 増減後の在庫数（0〜999,999）
            $table->unsignedInteger('quantity_after');
            // 受注・キャンセルのときの受注。外部キーは orders を作る Issue（#12）で追加する
            $table->char('order_id', 26)->nullable();
            // 操作した人。ユーザーは削除せず無効化するため RESTRICT
            $table->foreignUlid('user_id')->constrained('users')->restrictOnDelete();
            $table->string('note', 255)->nullable();
            // 更新・削除しない履歴のため created_at だけを持つ
            $table->dateTime('created_at');

            $table->index(['product_id', 'created_at']);
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};

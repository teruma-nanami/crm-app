<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * マイグレーションを実行する。受注は画面で編集しないため lock_version を持たない。
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('number', 20)->unique();
            // 1つの見積から受注は1件。ロックで防げない経路の最後の守り（ADR 4）
            $table->foreignUlid('quote_id')->unique()->constrained('quotes')->restrictOnDelete();
            // 受注のある商談・企業は消さない（アーカイブする）ため RESTRICT
            $table->foreignUlid('deal_id')->constrained('deals')->restrictOnDelete();
            $table->foreignUlid('company_id')->constrained('companies')->restrictOnDelete();
            // 担当営業。ユーザーは削除しない（無効化する）ため RESTRICT
            $table->foreignUlid('owner_id')->constrained('users')->restrictOnDelete();
            // 1=受注済み、2=請求済み、3=キャンセル
            $table->unsignedTinyInteger('status');
            $table->date('ordered_on');
            $table->dateTime('cancelled_at')->nullable();
            // 見積から写す。金額は ADR 8 の範囲に収まる整数
            $table->unsignedBigInteger('subtotal');
            $table->unsignedTinyInteger('tax_rate');
            $table->unsignedBigInteger('tax_amount');
            $table->unsignedBigInteger('total');
            // 相手先・自社情報のスナップショット（受注の作成時に写す）
            $table->string('customer_name', 100);
            $table->string('customer_postal_code', 8)->nullable();
            $table->string('customer_address', 255)->nullable();
            $table->json('issuer_snapshot');
            $table->timestamps();

            // 売上の集計・一覧の絞り込み用
            $table->index(['status', 'ordered_on']);
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

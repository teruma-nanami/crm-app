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
        Schema::create('quotes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // 版を含む番号（Q-2026-0001、版は Q-2026-0001-2）
            $table->string('number', 20)->unique();
            // 版を除いた番号
            $table->string('base_number', 20);
            $table->unsignedTinyInteger('version');
            // 見積のある商談・企業は消さない（アーカイブする）ため RESTRICT
            $table->foreignUlid('deal_id')->constrained('deals')->restrictOnDelete();
            $table->foreignUlid('company_id')->constrained('companies')->restrictOnDelete();
            // 担当営業。ユーザーは削除しない（無効化する）ため RESTRICT
            $table->foreignUlid('owner_id')->constrained('users')->restrictOnDelete();
            // 1=下書き、2=提出済み、3=受注、4=失注、5=旧版
            $table->unsignedTinyInteger('status');
            $table->string('subject', 100);
            $table->date('issue_date');
            $table->date('valid_until');
            $table->text('notes')->nullable();
            // 金額は ADR 8 の範囲に収まる整数。サーバーが計算して保存する
            $table->unsignedBigInteger('subtotal');
            $table->unsignedTinyInteger('tax_rate');
            $table->unsignedBigInteger('tax_amount');
            $table->unsignedBigInteger('total');
            // 相手先・自社情報のスナップショット（作成時に写す）
            $table->string('customer_name', 100);
            $table->string('customer_postal_code', 8)->nullable();
            $table->string('customer_address', 255)->nullable();
            $table->json('issuer_snapshot');
            $table->unsignedInteger('lock_version')->default(0);
            $table->timestamps();

            $table->unique(['base_number', 'version']);
        });
    }

    /**
     * マイグレーションを元に戻す。
     */
    public function down(): void
    {
        Schema::dropIfExists('quotes');
    }
};

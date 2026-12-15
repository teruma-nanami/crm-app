<?php

namespace App\Models\Concerns;

/**
 * 帳票の金額計算（ADR 8）。すべて PHP の整数で計算し、浮動小数点を使わない。
 * 見積・受注・請求で共通の式を使うための Trait。
 */
trait CalculatesMoney
{
    /** 消費税率（%）。10% だけを扱う */
    public const TAX_RATE = 10;

    /**
     * 明細金額 = 数量 × 単価。
     */
    public static function lineAmount(int $quantity, int $unitPrice): int
    {
        return $quantity * $unitPrice;
    }

    /**
     * 小計・税額・合計を、明細金額の一覧から計算する。税額は1円未満切り捨て。
     *
     * @param  list<int>  $amounts  明細金額
     * @return array{subtotal: int, tax_rate: int, tax_amount: int, total: int}
     */
    public static function calculateTotals(array $amounts): array
    {
        $subtotal = array_sum($amounts);
        $taxAmount = intdiv($subtotal * self::TAX_RATE, 100);

        return [
            'subtotal' => $subtotal,
            'tax_rate' => self::TAX_RATE,
            'tax_amount' => $taxAmount,
            'total' => $subtotal + $taxAmount,
        ];
    }
}

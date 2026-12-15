<?php

namespace App\UseCases\Quote;

use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Collection;

/**
 * 見積の明細の入力を、保存する行と金額に変える共有クラス（Action ではない。トランザクションは呼び出し元の Action が持つ）。
 * 品名・商品コードは商品マスタから写し、商品が同じ既存の行は保存済みの写しを保つ（ADR 7）。
 * 金額はクライアントの値を使わず、ADR 8 の式でサーバーが計算する。
 */
class QuoteItemResolver
{
    public function __construct(private readonly ProductRepositoryInterface $products) {}

    /**
     * 商品の行の商品を ID の昇順にロックし、新しい行・選び直した行がアーカイブ済みでないことを確かめる（ADR 4・14）。
     *
     * @param  list<array<string, mixed>>  $inputs  `id`（任意）・`product_id`（任意）・`name`（自由入力の行）・`quantity`・`unit_price`
     * @param  Collection<int, QuoteItem>  $existing  更新する見積の今の明細（作成では空）
     * @return array{items: list<array<string, mixed>>, totals: array{subtotal: int, tax_rate: int, tax_amount: int, total: int}}
     */
    public function resolve(array $inputs, Collection $existing): array
    {
        $productIds = array_values(array_unique(array_filter(array_column($inputs, 'product_id'))));
        sort($productIds);
        $products = [];
        foreach ($productIds as $productId) {
            $products[$productId] = $this->products->lockById($productId);
        }

        $keyed = $existing->keyBy('id');
        $items = [];
        $amounts = [];
        foreach ($inputs as $index => $input) {
            $productId = $input['product_id'] ?? null;
            $current = isset($input['id']) ? $this->existingItem($keyed, (int) $input['id'], $index) : null;

            // 既存の行で商品が同じなら、あとからアーカイブされていても確認しない。新しい行と選び直した行だけ確認する
            $keepsProduct = $productId !== null && $current?->product_id === $products[$productId]->id;
            if ($productId !== null && ! $keepsProduct && $products[$productId]->isArchived()) {
                $message = 'アーカイブされた商品は選べません';
                throw new BusinessRuleException($message, ["items.{$index}.product_id" => [$message]]);
            }

            if ($productId === null) {
                $name = (string) $input['name'];
                $code = null;
            } elseif ($keepsProduct) {
                $name = $current->name;
                $code = $current->product_code;
            } else {
                $name = $products[$productId]->name;
                $code = $products[$productId]->code;
            }

            $quantity = (int) $input['quantity'];
            $unitPrice = (int) $input['unit_price'];
            $amount = Quote::lineAmount($quantity, $unitPrice);
            $amounts[] = $amount;
            $items[] = [
                'sort_order' => $index + 1,
                'product_id' => $productId === null ? null : $products[$productId]->id,
                'name' => $name,
                'product_code' => $code,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'amount' => $amount,
            ];
        }

        return ['items' => $items, 'totals' => Quote::calculateTotals($amounts)];
    }

    /**
     * @param  Collection<int|string, QuoteItem>  $keyed
     */
    private function existingItem(Collection $keyed, int $id, int $index): QuoteItem
    {
        $item = $keyed->get($id);
        if ($item === null) {
            $message = 'この見積の明細ではありません';
            throw new BusinessRuleException($message, ["items.{$index}.id" => [$message]]);
        }

        return $item;
    }
}

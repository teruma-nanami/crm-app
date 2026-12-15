<?php

namespace App\UseCases\Quote;

use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteDraftQuoteAction
{
    public function __construct(
        private readonly QuoteRepositoryInterface $quotes,
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談 → 見積の順にロックし、判定の順は 権限（403）→ 状態（422）。下書きだけ削除できる。
     */
    public function __invoke(string $id): void
    {
        // 商談の ID だけをロックの前に読む。トランザクションの中で先に読むと、以降の通常の読み取りがロック前の状態になる
        $dealId = $this->quotes->dealIdOf($id);

        DB::transaction(function () use ($dealId, $id): void {
            $this->deals->lockById($dealId);
            $quote = $this->quotes->lockById($id);

            Gate::authorize('delete', $quote);

            if (! $quote->isDraft()) {
                throw new BusinessRuleException('下書きの見積だけ削除できます');
            }

            $this->audit->deleted($quote);
            $this->quotes->delete($quote);
        });
    }
}

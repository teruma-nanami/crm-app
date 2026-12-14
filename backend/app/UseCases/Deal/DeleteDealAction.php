<?php

namespace App\UseCases\Deal;

use App\Interfaces\Repositories\DealRepositoryInterface;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteDealAction
{
    /** 外部キー制約違反の SQLSTATE と MySQL のエラー番号（参照している行がある親は消せない） */
    private const SQLSTATE_INTEGRITY_CONSTRAINT = '23000';

    private const MYSQL_ERROR_ROW_IS_REFERENCED = 1451;

    private const MESSAGE = '関連するデータがあるため削除できません。アーカイブしてください';

    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談の行をロックしてから参照件数を数え、0件なら削除する。
     * 参照の追加と競合して外部キー違反になった場合も、同じ 422 にする（R1-009）。
     */
    public function __invoke(string $id): void
    {
        try {
            DB::transaction(function () use ($id): void {
                $deal = $this->deals->lockById($id);

                Gate::authorize('delete', $deal);

                if (array_sum($this->deals->referenceCounts($deal)) > 0) {
                    throw new BusinessRuleException(self::MESSAGE);
                }

                $this->audit->deleted($deal);
                $this->deals->delete($deal);
            });
        } catch (QueryException $e) {
            if ($e->getCode() === self::SQLSTATE_INTEGRITY_CONSTRAINT
                && ($e->errorInfo[1] ?? null) === self::MYSQL_ERROR_ROW_IS_REFERENCED) {
                throw new BusinessRuleException(self::MESSAGE);
            }

            throw $e;
        }
    }
}

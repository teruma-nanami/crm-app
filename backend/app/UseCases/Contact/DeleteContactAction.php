<?php

namespace App\UseCases\Contact;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteContactAction
{
    /** 外部キー制約違反の SQLSTATE と MySQL のエラー番号（参照している行がある親は消せない） */
    private const SQLSTATE_INTEGRITY_CONSTRAINT = '23000';

    private const MYSQL_ERROR_ROW_IS_REFERENCED = 1451;

    private const MESSAGE = '関連するデータがあるため削除できません。アーカイブしてください';

    public function __construct(
        private readonly ContactRepositoryInterface $contacts,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 担当者の行をロックしてから参照件数を数え、0件なら削除する。
     * 参照の追加と競合して外部キー違反になった場合も、同じ 422 にする（R1-009）。
     */
    public function __invoke(string $id): void
    {
        try {
            DB::transaction(function () use ($id): void {
                $contact = $this->contacts->lockById($id);

                Gate::authorize('delete', $contact);

                if (array_sum($this->contacts->referenceCounts($contact)) > 0) {
                    throw new BusinessRuleException(self::MESSAGE);
                }

                $this->audit->deleted($contact);
                $this->contacts->delete($contact);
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

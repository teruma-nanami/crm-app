<?php

namespace App\UseCases\Department;

use App\Interfaces\Repositories\DepartmentRepositoryInterface;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteDepartmentAction
{
    /** 外部キー制約違反の SQLSTATE と MySQL のエラー番号（参照している行がある親は消せない） */
    private const SQLSTATE_INTEGRITY_CONSTRAINT = '23000';

    private const MYSQL_ERROR_ROW_IS_REFERENCED = 1451;

    private const MESSAGE = '所属ユーザーがいる部署は削除できません';

    public function __construct(
        private readonly DepartmentRepositoryInterface $departments,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 部署の行をロックしてから参照件数を数え、0件なら削除する。
     * 参照の追加と競合して外部キー違反になった場合も、同じ 422 にする（R1-009）。
     */
    public function __invoke(string $id): void
    {
        try {
            DB::transaction(function () use ($id): void {
                $department = $this->departments->lockById($id);

                Gate::authorize('delete', $department);

                if (array_sum($this->departments->referenceCounts($department)) > 0) {
                    throw new BusinessRuleException(self::MESSAGE);
                }

                $this->audit->deleted($department);
                $this->departments->delete($department);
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

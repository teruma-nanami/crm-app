<?php

namespace App\UseCases\User;

use App\Enums\UserRole;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\ConcurrencyProbe;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateUserAction
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）→ 状態（422）（R1-006）。
     * 有効な管理者全員の行を先にロックし、変更後も有効な管理者が1人以上残ることを確かめる（ADR 4）。
     * 自分への変更も、残るかどうかだけで判定する（R1-005）。
     *
     * @param  array<string, mixed>  $attributes  name・email・role（UserRole）・department_id・is_active（bool）と、変更する場合だけ password
     */
    public function __invoke(string $id, int $expectedVersion, array $attributes): User
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): User {
            ConcurrencyProbe::reach('user.update.before-admin-lock');
            $admins = $this->users->lockActiveAdmins();
            $target = $this->users->lockById($id);

            Gate::authorize('update', $target);

            if ($target->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            $this->ensureAdminRemains($admins, $target, $attributes);

            $before = $this->audit->snapshot($target);
            $updated = $this->users->updateWithLockVersion($target, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $updated;
        });
    }

    /**
     * @param  Collection<int, User>  $admins  変更前の有効な管理者
     * @param  array<string, mixed>  $attributes
     */
    private function ensureAdminRemains(Collection $admins, User $target, array $attributes): void
    {
        $remainingAdmins = $admins->where('id', '!=', $target->id)->count()
            + ($attributes['role'] === UserRole::Admin && $attributes['is_active'] === true ? 1 : 0);

        if ($remainingAdmins === 0) {
            throw new BusinessRuleException('管理者が1人もいなくなるため変更できません');
        }
    }
}

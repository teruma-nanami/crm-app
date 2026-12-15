<?php

namespace App\UseCases\Shared;

use App\Enums\AuditAction;
use App\Interfaces\Repositories\AuditLogRepositoryInterface;
use App\Models\Activity;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Department;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * 操作履歴の記録（ADR 6）。各 Action が、業務データの更新と同じトランザクションの中で呼ぶ。
 * 変更前後の差分と除外項目の判断はここで行い、保存は AuditLogRepository に任せる。
 */
class AuditTrail
{
    /** 記録しない項目 */
    private const EXCLUDED_ATTRIBUTES = ['password', 'remember_token', 'lock_version', 'updated_at'];

    /** パスワードが変わったときに、値の代わりに記録する印 */
    private const PASSWORD_BEFORE_MARK = '（非表示）';

    private const PASSWORD_AFTER_MARK = '（変更）';

    /**
     * 記録の対象の Model と、`audit_logs.auditable_type` に入れる種類。
     * 対象を増やす Issue が追記する。
     *
     * @var array<class-string<Model>, string>
     */
    private const AUDITABLE_TYPES = [
        User::class => 'user',
        Department::class => 'department',
        CompanySetting::class => 'company_setting',
        Company::class => 'company',
        Contact::class => 'contact',
        Activity::class => 'activity',
        Deal::class => 'deal',
        Product::class => 'product',
        Quote::class => 'quote',
        Order::class => 'order',
    ];

    public function __construct(private readonly AuditLogRepositoryInterface $logs) {}

    /**
     * 記録する項目の現在の値。更新の前に取っておき、`updated()`・`stateChanged()` に渡す。
     * パスワードのハッシュだけは、変わったかどうかの判定のために含める（記録はしない）。
     *
     * @return array<string, mixed>
     */
    public function snapshot(Model $model): array
    {
        $values = [];
        foreach (array_keys($model->getAttributes()) as $key) {
            if ($key !== 'password' && in_array($key, self::EXCLUDED_ATTRIBUTES, true)) {
                continue;
            }
            $values[$key] = $this->normalize($model->getAttribute($key));
        }

        return $values;
    }

    public function created(Model $model): void
    {
        $this->record(AuditAction::Created, $model, null, $this->withoutPassword($this->snapshot($model)));
    }

    /**
     * @param  array<string, mixed>  $before  更新前の `snapshot()`（Model の属性以外の項目を比べるときは、その項目を足したもの）
     * @param  array<string, mixed>  $afterExtra  更新後の、Model の属性以外の項目（見積の明細など）
     */
    public function updated(Model $model, array $before, array $afterExtra = []): void
    {
        $this->recordDifference(AuditAction::Updated, $model, $before, $afterExtra);
    }

    public function deleted(Model $model): void
    {
        $this->record(AuditAction::Deleted, $model, $this->withoutPassword($this->snapshot($model)), null);
    }

    /**
     * @param  array<string, mixed>  $before  変更前の `snapshot()`
     */
    public function stateChanged(Model $model, array $before): void
    {
        $this->recordDifference(AuditAction::StateChanged, $model, $before);
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $afterExtra
     */
    private function recordDifference(AuditAction $action, Model $model, array $before, array $afterExtra = []): void
    {
        $after = [...$this->snapshot($model), ...$afterExtra];

        $changedBefore = [];
        $changedAfter = [];
        foreach ($this->withoutPassword($after) as $key => $value) {
            if (array_key_exists($key, $before) && $before[$key] === $value) {
                continue;
            }
            $changedBefore[$key] = $before[$key] ?? null;
            $changedAfter[$key] = $value;
        }

        // パスワードは値を残さず、変わったことだけを印で記録する
        if (($before['password'] ?? null) !== ($after['password'] ?? null)) {
            $changedBefore['password'] = self::PASSWORD_BEFORE_MARK;
            $changedAfter['password'] = self::PASSWORD_AFTER_MARK;
        }

        // 記録する項目もパスワードも変わっていない場合は残さない
        if ($changedAfter === []) {
            return;
        }

        $this->record($action, $model, $changedBefore, $changedAfter);
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function record(AuditAction $action, Model $model, ?array $before, ?array $after): void
    {
        $type = self::AUDITABLE_TYPES[$model::class]
            ?? throw new LogicException($model::class.' は操作履歴の対象として登録されていません');

        $this->logs->create(
            $action,
            $type,
            (string) $model->getKey(),
            $before,
            $after,
            Auth::id() === null ? null : (string) Auth::id(),
        );
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function withoutPassword(array $snapshot): array
    {
        unset($snapshot['password']);

        return $snapshot;
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }
        if ($value instanceof CarbonInterface) {
            return $value->toIso8601String();
        }

        return $value;
    }
}

<?php

namespace Tests\Feature\Notification;

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\AppNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Auth\AuthTestCase;

class AppNotificationRepositoryTest extends AuthTestCase
{
    /**
     * @param  list<string>  $userIds
     */
    private function notify(array $userIds, CarbonImmutable $now, string $subjectId = 'P1', NotificationType $type = NotificationType::LowStock): void
    {
        app(AppNotificationRepositoryInterface::class)
            ->notify($userIds, $type, 'product', $subjectId, '在庫が発注点を下回りました', $now);
    }

    public function test_通知を一括で作る(): void
    {
        $a = $this->createUser(email: 'a@example.com');
        $b = $this->createUser(email: 'b@example.com');

        $this->notify([$a->id, $b->id], CarbonImmutable::parse('2026-12-14 07:00:00'));

        $this->assertSame(2, AppNotification::query()->count());
        $row = AppNotification::query()->where('user_id', $a->id)->sole();
        $this->assertSame(NotificationType::LowStock, $row->type);
        $this->assertSame('2026-12-14', $row->notify_date->toDateString());
        $this->assertNull($row->read_at);
    }

    public function test_同じ通知先_種類_対象_日付なら何もせず既読も保たれる(): void
    {
        $a = $this->createUser(email: 'a@example.com');
        $b = $this->createUser(email: 'b@example.com');
        $now = CarbonImmutable::parse('2026-12-14 07:00:00');
        $this->notify([$a->id], $now);
        AppNotification::query()->where('user_id', $a->id)->update(['read_at' => $now]);

        // 通知先 a は重複、b は新規。重複があっても b の分は作られる
        DB::transaction(fn () => $this->notify([$a->id, $b->id], $now->setTime(12, 0)));

        $this->assertSame(2, AppNotification::query()->count());
        $this->assertNotNull(AppNotification::query()->where('user_id', $a->id)->sole()->read_at);
        $this->assertNull(AppNotification::query()->where('user_id', $b->id)->sole()->read_at);
    }

    public function test_日付や対象が違えば別の通知として作られる(): void
    {
        $a = $this->createUser(email: 'a@example.com');
        $now = CarbonImmutable::parse('2026-12-14 07:00:00');

        $this->notify([$a->id], $now);
        $this->notify([$a->id], $now->addDay());
        $this->notify([$a->id], $now, 'P2');
        $this->notify([$a->id], $now, 'P1', NotificationType::InvoiceOverdue);

        $this->assertSame(4, AppNotification::query()->count());
    }

    public function test_重複以外のエラーは握りつぶさず呼び出し元の処理をロールバックさせる(): void
    {
        $a = $this->createUser(email: 'a@example.com');

        try {
            DB::transaction(function () use ($a): void {
                DB::table('users')->where('id', $a->id)->update(['name' => '更新後']);
                // 存在しない通知先（外部キー違反）
                $this->notify(['01HZZZZZZZZZZZZZZZZZZZZZZZ'], CarbonImmutable::parse('2026-12-14 07:00:00'));
            });
            $this->fail('例外が投げられるべき');
        } catch (QueryException) {
            // 期待どおり
        }

        $this->assertNotSame('更新後', $a->refresh()->name);
        $this->assertSame(0, AppNotification::query()->count());
    }

    public function test_active_admin_and_sales_idsは有効な管理者と営業だけを返す(): void
    {
        $admin = $this->createUser(UserRole::Admin, 'admin@example.com');
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->createUser(UserRole::Viewer, 'viewer@example.com');
        $this->createUser(UserRole::Sales, 'inactive@example.com', isActive: false);
        $this->createUser(UserRole::Admin, 'inactive-admin@example.com', isActive: false);

        $ids = app(UserRepositoryInterface::class)->activeAdminAndSalesIds();

        $this->assertEqualsCanonicalizing([$admin->id, $sales->id], $ids);
    }
}

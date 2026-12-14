<?php

namespace Tests\Feature\Notification;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Tests\Feature\Auth\AuthTestCase;

class NotificationTest extends AuthTestCase
{
    private function createNotification(User $user, string $subjectId = 'T1', ?Carbon $createdAt = null, bool $read = false): AppNotification
    {
        return AppNotification::query()->create([
            'user_id' => $user->id,
            'type' => NotificationType::TaskDueToday,
            'subject_type' => 'task',
            'subject_id' => $subjectId,
            'message' => "タスク {$subjectId} の期限が今日です",
            'notify_date' => ($createdAt ?? now())->toDateString(),
            'read_at' => $read ? now() : null,
            'created_at' => $createdAt ?? now(),
        ]);
    }

    // TC-171
    public function test_既読にするとread_atが入りbadgesの件数が減る(): void
    {
        $user = $this->createUser();
        $first = $this->createNotification($user, 'T1');
        $this->createNotification($user, 'T2');
        $this->actingAs($user);

        $this->getJson('/api/me/badges')->assertOk()->assertJsonPath('data.unread_notifications', 2);

        $this->postJson("/api/notifications/{$first->id}/read")->assertNoContent();

        $this->assertNotNull($first->refresh()->read_at);
        $this->getJson('/api/me/badges')->assertOk()->assertJsonPath('data.unread_notifications', 1);
    }

    // TC-171
    public function test_すべて既読にすると自分の未読だけが0件になる(): void
    {
        $user = $this->createUser();
        $other = $this->createUser(email: 'other@example.com');
        $this->createNotification($user, 'T1');
        $this->createNotification($user, 'T2');
        $othersNotification = $this->createNotification($other, 'T3');
        $this->actingAs($user);

        $this->postJson('/api/notifications/read-all')->assertNoContent();

        $this->getJson('/api/me/badges')->assertOk()->assertJsonPath('data.unread_notifications', 0);
        $this->assertNull($othersNotification->refresh()->read_at);
    }

    public function test_既に既読の通知を既読にしても読んだ日時は変わらない(): void
    {
        $user = $this->createUser();
        Carbon::setTestNow('2026-12-01 09:00:00');
        $notification = $this->createNotification($user, read: true);
        $readAt = $notification->refresh()->read_at;
        Carbon::setTestNow('2026-12-02 09:00:00');
        $this->actingAs($user);

        $this->postJson("/api/notifications/{$notification->id}/read")->assertNoContent();

        $this->assertEquals($readAt, $notification->refresh()->read_at);
    }

    // TC-172
    public function test_他人の通知は既読にできず404になる(): void
    {
        $user = $this->createUser();
        $other = $this->createUser(email: 'other@example.com');
        $notification = $this->createNotification($other);
        $this->actingAs($user);

        $this->postJson("/api/notifications/{$notification->id}/read")
            ->assertNotFound()
            ->assertJson(['message' => '対象が見つかりません']);
        $this->postJson('/api/notifications/999999/read')->assertNotFound();

        $this->assertNull($notification->refresh()->read_at);
    }

    public function test_一覧は自分の通知だけを新しい順に返し未読で絞り込める(): void
    {
        $user = $this->createUser();
        $other = $this->createUser(email: 'other@example.com');
        $old = $this->createNotification($user, 'OLD', now()->subDay(), read: true);
        $new = $this->createNotification($user, 'NEW', now());
        $this->createNotification($other, 'OTHER');
        $this->actingAs($user);

        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.subject', ['type' => 'task', 'id' => 'NEW'])
            ->assertJsonPath('data.0.read_at', null)
            ->assertJsonPath('data.1.id', $old->id)
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/notifications?unread=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $new->id);
    }

    public function test_一覧は20件ずつ返す(): void
    {
        $user = $this->createUser();
        foreach (range(1, 21) as $i) {
            $this->createNotification($user, "T{$i}");
        }
        $this->actingAs($user);

        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/notifications?page=2')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_未ログインは401になる(): void
    {
        $this->getJson('/api/notifications')->assertUnauthorized();
        $this->postJson('/api/notifications/read-all')->assertUnauthorized();
    }

    // TC-170
    public function test_毎日の処理で91日前の通知だけが削除され90日前のものは残る(): void
    {
        Carbon::setTestNow('2026-12-14 07:00:00');
        $user = $this->createUser();
        $kept = $this->createNotification($user, 'KEEP90', now()->subDays(90));
        $keptEarly = $this->createNotification($user, 'KEEP90EARLY', now()->subDays(90)->startOfDay());
        $deleted = $this->createNotification($user, 'DEL91', now()->subDays(91)->endOfDay());
        $recent = $this->createNotification($user, 'RECENT');

        $this->artisan('app:daily-notifications')->assertSuccessful();

        $this->assertModelMissing($deleted);
        $this->assertModelExists($kept);
        $this->assertModelExists($keptEarly);
        $this->assertModelExists($recent);
    }

    public function test_日次処理は_js_tの7時に毎日実行するよう登録されている(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command, 'app:daily-notifications'));

        $this->assertNotNull($event);
        $this->assertSame('0 7 * * *', $event->expression);
        $this->assertSame('Asia/Tokyo', (string) $event->timezone);
    }
}

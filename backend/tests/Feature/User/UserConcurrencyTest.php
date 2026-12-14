<?php

namespace Tests\Feature\User;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Tests\Feature\ConcurrentTestCase;

class UserConcurrencyTest extends ConcurrentTestCase
{
    // TC-016a
    public function test_2人の管理者が互いを同時に無効化しても有効な管理者が1人残る(): void
    {
        $admin1 = User::factory()->create(['email' => 'test@example.com', 'role' => UserRole::Admin]);
        $admin2 = User::factory()->create(['email' => 'admin2@example.com', 'role' => UserRole::Admin]);

        $disable = fn (User $target, User $actor) => [
            'method' => 'PUT',
            'uri' => "/api/users/{$target->id}",
            'actor' => $actor->id,
            'body' => [
                'name' => $target->name,
                'email' => $target->email,
                'role' => UserRole::Admin->value,
                'department_id' => null,
                'is_active' => false,
                'lock_version' => 0,
            ],
        ];

        // どちらも管理者の行をロックする直前まで進めてから、同時に進める
        $responses = $this->callConcurrently(
            [$disable($admin2, $admin1), $disable($admin1, $admin2)],
            ['user.update.before-admin-lock'],
        );

        $statuses = array_column($responses, 'status');
        sort($statuses);
        $this->assertSame([200, 422], $statuses);

        $failed = collect($responses)->firstWhere('status', 422);
        $this->assertSame('管理者が1人もいなくなるため変更できません', $failed['body']['message']);

        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->where('is_active', true)->count());
        $this->assertSame(1, AuditLog::query()->count());
    }
}

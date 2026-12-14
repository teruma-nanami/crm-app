<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Http\Resources\Concerns\WithAbilities;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class WithAbilitiesTest extends AuthTestCase
{
    public function test_policyの判定結果どおりのcanが返る(): void
    {
        Gate::policy(User::class, AbilitiesTestPolicy::class);
        $target = $this->createUser(UserRole::Sales, 'sales1@example.com');

        $this->actingAs($this->createUser(UserRole::Admin));
        $this->assertSame(
            ['update' => true, 'delete' => false],
            (new AbilitiesTestResource($target))->toArray(new Request),
        );

        $this->actingAs($this->createUser(UserRole::Viewer, 'viewer@example.com'));
        $this->assertSame(
            ['update' => false, 'delete' => false],
            (new AbilitiesTestResource($target))->toArray(new Request),
        );
    }
}

class AbilitiesTestPolicy
{
    public function update(User $user, User $target): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function delete(User $user, User $target): bool
    {
        return false;
    }
}

class AbilitiesTestResource extends JsonResource
{
    use WithAbilities;

    /**
     * @return array<string, bool>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return $this->abilities($user, ['update', 'delete']);
    }
}

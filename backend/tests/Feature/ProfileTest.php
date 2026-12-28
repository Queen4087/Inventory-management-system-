<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, string $email = 'me@example.com'): User
    {
        return User::create([
            'name' => 'Original Name',
            'email' => $email,
            'password' => 'password123',
            'role_id' => Role::firstOrCreate(['name' => $role])->id,
        ]);
    }

    private function actingWithToken(User $user): static
    {
        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    public static function allowedRoles(): array
    {
        return [['Admin'], ['Staff']];
    }

    #[DataProvider('allowedRoles')]
    public function test_user_can_change_name_without_password(string $role): void
    {
        $user = $this->userWithRole($role);

        $this->actingWithToken($user)
            ->putJson('/api/profile', ['name' => 'New Name', 'email' => 'me@example.com'])
            ->assertOk()
            ->assertJsonPath('name', 'New Name')
            ->assertJsonPath('role.name', $role)
            ->assertJsonMissingPath('password');

        $this->assertSame('New Name', $user->fresh()->name);
    }

    #[DataProvider('allowedRoles')]
    public function test_user_can_change_email_and_log_in_with_it(string $role): void
    {
        $user = $this->userWithRole($role);

        $this->actingWithToken($user)
            ->putJson('/api/profile', [
                'name' => 'Original Name',
                'email' => 'new@example.com',
                'current_password' => 'password123',
            ])
            ->assertOk();

        $this->postJson('/api/login', ['email' => 'new@example.com', 'password' => 'password123'])->assertOk();
    }

    public function test_email_change_requires_correct_current_password(): void
    {
        $user = $this->userWithRole('Staff');
        $this->actingWithToken($user);

        $payload = ['name' => 'Original Name', 'email' => 'new@example.com'];

        $this->putJson('/api/profile', $payload)->assertJsonValidationErrors('current_password');
        $this->putJson('/api/profile', $payload + ['current_password' => 'wrong'])
            ->assertJsonValidationErrors('current_password');

        $this->assertSame('me@example.com', $user->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        $this->userWithRole('Admin', 'taken@example.com');
        $user = $this->userWithRole('Staff');

        $this->actingWithToken($user)
            ->putJson('/api/profile', [
                'name' => 'Original Name',
                'email' => 'taken@example.com',
                'current_password' => 'password123',
            ])
            ->assertJsonValidationErrors('email');
    }

    public function test_role_cannot_be_changed_through_profile(): void
    {
        $user = $this->userWithRole('Staff');
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);

        $this->actingWithToken($user)
            ->putJson('/api/profile', ['name' => 'X', 'email' => 'me@example.com', 'role_id' => $adminRole->id])
            ->assertOk();

        $this->assertSame('Staff', $user->fresh()->role->name);
    }

    #[DataProvider('allowedRoles')]
    public function test_user_can_change_password_and_other_sessions_end(string $role): void
    {
        $user = $this->userWithRole($role);
        $user->createToken('other-device');

        $this->actingWithToken($user)
            ->putJson('/api/password', [
                'current_password' => 'password123',
                'password' => 'brand-new-pass',
                'password_confirmation' => 'brand-new-pass',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('brand-new-pass', $user->fresh()->password));
        $this->assertSame(['test'], $user->tokens()->pluck('name')->all());
    }

    public function test_invalid_password_changes_are_rejected(): void
    {
        $user = $this->userWithRole('Staff');
        $this->actingWithToken($user);

        $cases = [
            'current_password' => ['wrong', 'brand-new-pass', 'brand-new-pass'],
            'password' => ['password123', 'short', 'short'],
        ];

        foreach ($cases as $field => [$current, $new, $confirm]) {
            $this->putJson('/api/password', [
                'current_password' => $current,
                'password' => $new,
                'password_confirmation' => $confirm,
            ])->assertJsonValidationErrors($field);
        }

        $this->putJson('/api/password', [
            'current_password' => 'password123',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'does-not-match',
        ])->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }

    public function test_other_roles_and_guests_are_blocked(): void
    {
        $this->putJson('/api/profile', [])->assertUnauthorized();
        $this->putJson('/api/password', [])->assertUnauthorized();

        $this->actingWithToken($this->userWithRole('Cashier'));

        $this->putJson('/api/profile', [])->assertForbidden();
        $this->putJson('/api/password', [])->assertForbidden();
    }
}

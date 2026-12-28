<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserSecurityTest extends TestCase
{
    use RefreshDatabase;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->secret = Str::random(24);
    }

    private function makeUser(string $role, ?string $email = null): User
    {
        return User::create([
            'name' => $role,
            'email' => $email ?? Str::lower(Str::random(10)).'@example.test',
            'password' => $this->secret,
            'role_id' => Role::firstOrCreate(['name' => $role])->id,
        ])->refresh();
    }

    private function actingWithToken(User $user): static
    {
        app('auth')->forgetGuards();

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    private function login(string $email, string $password)
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }

    public function test_admin_can_sign_in_and_invalid_sign_ins_are_rejected(): void
    {
        $admin = $this->makeUser('Admin');

        $this->login($admin->email, $this->secret)->assertOk()->assertJsonPath('user.role.name', 'Admin')->assertJsonMissingPath('user.password');
        $this->login($admin->email, 'wrong')->assertStatus(422)->assertJsonMissingPath('access_token');
        $this->login('nobody@example.test', $this->secret)->assertStatus(422);
    }

    // ---- admin:create

    private function runAdminCreate(string $email, string $password, ?string $confirmation = null)
    {
        return $this->artisan('admin:create')
            ->expectsQuestion('Name', 'First Admin')
            ->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (at least 12 characters, not shown)', $password)
            ->expectsQuestion('Confirm password', $confirmation ?? $password);
    }

    public function test_admin_create_makes_the_roles_and_one_hashed_administrator(): void
    {
        $this->runAdminCreate('Owner@Example.test', $this->secret)
            ->expectsOutput('Administrator created.')
            ->doesntExpectOutputToContain($this->secret)
            ->assertExitCode(0);

        $this->assertEqualsCanonicalizing(Role::ALL, Role::pluck('name')->all());
        $admin = User::sole();
        $this->assertSame('owner@example.test', $admin->email);
        $this->assertSame('Admin', $admin->role->name);
        $this->assertNotSame($this->secret, $admin->password);
        $this->assertTrue(Hash::check($this->secret, $admin->password));
        $this->login('owner@example.test', $this->secret)->assertOk();
    }

    public function test_admin_create_refuses_a_second_administrator(): void
    {
        $this->makeUser('Admin');

        $this->artisan('admin:create')
            ->expectsOutput('An administrator already exists. Nothing was changed.')
            ->assertExitCode(1);

        $this->assertSame(1, User::count());
    }

    public function test_admin_create_rejects_bad_input(): void
    {
        $this->makeUser('Staff', 'taken@example.test');

        $this->runAdminCreate('not-an-email', $this->secret)->assertExitCode(1);
        $this->runAdminCreate('taken@example.test', $this->secret)->assertExitCode(1);
        $this->runAdminCreate('a@example.test', 'short')->assertExitCode(1);
        $this->runAdminCreate('a@example.test', $this->secret, $this->secret.'x')->assertExitCode(1);
        $this->runAdminCreate('a@example.test', str_repeat('a', 73))->assertExitCode(1);

        $this->assertSame(1, User::count());
    }

    public function test_admin_create_needs_an_interactive_terminal(): void
    {
        $this->artisan('admin:create', ['--no-interaction' => true])->assertExitCode(1);
        $this->assertSame(0, User::count());
    }

    public function test_seeding_creates_roles_but_no_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Role::count());
        $this->assertSame(0, User::count());
    }

    // ---- route protection

    public function test_every_api_route_is_protected(): void
    {
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/') || $route->uri() === 'api/login') {
                continue;
            }

            $middleware = $route->gatherMiddleware();
            $label = implode('|', $route->methods()).' '.$route->uri();
            $this->assertContains('auth:sanctum', $middleware, $label);

            if (! in_array($route->uri(), ['api/logout', 'api/user'])) {
                $this->assertNotEmpty(array_filter($middleware, fn ($m) => str_starts_with($m, 'role:')), $label);
            }
            $checked++;
        }

        $this->assertGreaterThan(20, $checked);
    }

    public function test_signed_out_requests_get_401_even_without_an_accept_header(): void
    {
        $this->get('/api/users')->assertStatus(401);
        $this->get('/api/products')->assertStatus(401);
    }

    public static function nonAdmins(): array
    {
        return [['Staff'], ['Cashier'], ['Viewer']];
    }

    #[DataProvider('nonAdmins')]
    public function test_non_admins_cannot_manage_users(string $role): void
    {
        $target = $this->makeUser('Cashier');
        $actor = $this->makeUser($role);
        $this->actingWithToken($actor);

        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [
            'name' => 'X', 'email' => 'x@example.test', 'role' => 'Staff',
            'password' => $this->secret, 'password_confirmation' => $this->secret,
        ])->assertForbidden();
        $this->patchJson("/api/users/{$target->id}", ['role' => 'Admin', 'current_password' => $this->secret])->assertForbidden();
        $this->patchJson("/api/users/{$actor->id}", ['is_active' => false])->assertForbidden();

        $this->assertSame(2, User::count());
        $this->assertSame('Cashier', $target->fresh()->role->name);
        $this->assertTrue($actor->fresh()->isActive());
    }

    // ---- user management

    #[DataProvider('nonAdmins')]
    public function test_admin_can_create_non_admin_accounts(string $role): void
    {
        $this->actingWithToken($this->makeUser('Admin'));

        $this->postJson('/api/users', [
            'name' => 'New', 'email' => 'new@example.test', 'role' => $role,
            'password' => $this->secret, 'password_confirmation' => $this->secret,
        ])->assertCreated()->assertJsonPath('role.name', $role)->assertJsonPath('is_active', true)->assertJsonMissingPath('password');

        $this->assertTrue(Hash::check($this->secret, User::firstWhere('email', 'new@example.test')->password));
    }

    public function test_admin_accounts_cannot_be_created_directly_and_input_is_validated(): void
    {
        $this->actingWithToken($this->makeUser('Admin'));
        $valid = ['name' => 'New', 'email' => 'new@example.test', 'role' => 'Staff', 'password' => $this->secret, 'password_confirmation' => $this->secret];

        $this->postJson('/api/users', ['role' => 'Admin'] + $valid)->assertJsonValidationErrors('role');
        $this->postJson('/api/users', ['password' => 'short', 'password_confirmation' => 'short'] + $valid)->assertJsonValidationErrors('password');
        $this->postJson('/api/users', ['password_confirmation' => 'different-value'] + $valid)->assertJsonValidationErrors('password');
        $this->assertSame(1, User::count());
    }

    public function test_disabled_users_cannot_sign_in_or_use_old_tokens_until_reactivated(): void
    {
        $admin = $this->makeUser('Admin');
        $staff = $this->makeUser('Staff');
        $oldToken = $staff->createToken('old')->plainTextToken;

        $this->actingWithToken($admin)->patchJson("/api/users/{$staff->id}", ['is_active' => false])
            ->assertOk()->assertJsonPath('is_active', false);

        $this->assertSame(0, $staff->tokens()->count());
        $this->login($staff->email, $this->secret)->assertStatus(422)->assertJsonPath('errors.email.0', 'This account has been disabled. Contact your administrator.');
        $this->login($staff->email, 'wrong')->assertJsonPath('errors.email.0', 'The provided credentials do not match our records.');

        app('auth')->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/user')->assertUnauthorized();

        $this->actingWithToken($admin)->patchJson("/api/users/{$staff->id}", ['is_active' => true])->assertOk();
        $this->login($staff->email, $this->secret)->assertOk();
    }

    public function test_a_token_issued_to_a_disabled_user_is_refused_everywhere(): void
    {
        $staff = $this->makeUser('Staff');
        $staff->forceFill(['is_active' => false])->save();
        $this->actingWithToken($staff);

        foreach (['/api/user', '/api/products', '/api/categories'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }
    }

    public function test_the_last_active_administrator_cannot_be_disabled_or_demoted(): void
    {
        $admin = $this->makeUser('Admin');
        $disabled = $this->makeUser('Admin');
        $disabled->forceFill(['is_active' => false])->save();
        $this->actingWithToken($admin);

        $this->patchJson("/api/users/{$admin->id}", ['is_active' => false])->assertJsonValidationErrors('is_active');
        $this->patchJson("/api/users/{$admin->id}", ['role' => 'Staff'])->assertJsonValidationErrors('role');

        $this->assertTrue($admin->fresh()->isActive());
        $this->assertSame('Admin', $admin->fresh()->role->name);
    }

    public function test_promotion_needs_the_admins_password_and_then_allows_stepping_down(): void
    {
        $admin = $this->makeUser('Admin');
        $staff = $this->makeUser('Staff');
        $this->actingWithToken($admin);

        $this->patchJson("/api/users/{$staff->id}", ['role' => 'Admin'])->assertJsonValidationErrors('current_password');
        $this->patchJson("/api/users/{$staff->id}", ['role' => 'Admin', 'current_password' => 'wrong'])->assertJsonValidationErrors('current_password');
        $this->assertSame('Staff', $staff->fresh()->role->name);

        $this->patchJson("/api/users/{$staff->id}", ['role' => 'Admin', 'current_password' => $this->secret])->assertOk();
        $this->patchJson("/api/users/{$admin->id}", ['role' => 'Viewer'])->assertOk()->assertJsonPath('role.name', 'Viewer');
        // A real request resolves the user afresh; so must the test.
        app('auth')->forgetGuards();
        $this->getJson('/api/users')->assertForbidden();
    }

    // ---- categories for the product form

    public function test_staff_can_list_categories_but_not_change_them(): void
    {
        $category = Category::create(['name' => 'Drinks']);
        $this->actingWithToken($this->makeUser('Staff'));

        $this->getJson('/api/categories')->assertOk()->assertJsonPath('0.name', 'Drinks');
        $this->postJson('/api/categories', ['name' => 'New'])->assertForbidden();
        $this->getJson("/api/categories/{$category->id}")->assertForbidden();
        $this->putJson("/api/categories/{$category->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/api/categories/{$category->id}")->assertForbidden();
        $this->getJson('/api/suppliers')->assertForbidden();
        $this->postJson('/api/products', [
            'name' => 'Cola', 'sku' => 'C1', 'category_id' => $category->id, 'purchase_price' => 1,
            'selling_price' => 2, 'quantity' => 3, 'minimum_stock_level' => 1,
        ])->assertCreated()->assertJsonPath('category.name', 'Drinks');
    }

    public function test_viewer_and_cashier_get_no_new_access(): void
    {
        foreach (['Viewer', 'Cashier'] as $role) {
            $this->actingWithToken($this->makeUser($role))->getJson('/api/categories')->assertForbidden();
        }
        $this->actingWithToken($this->makeUser('Viewer'))->getJson('/api/products')->assertForbidden();
    }

    // ---- login rate limiting behind Railway's proxy

    private function attemptFrom(string $realIp, string $email)
    {
        return $this->withHeader('X-Real-IP', $realIp)->login($email, 'wrong');
    }

    public function test_on_railway_visitors_are_limited_separately(): void
    {
        config(['app.trust_real_ip_header' => true]);

        for ($i = 0; $i < 20; $i++) {
            $this->attemptFrom('203.0.113.1', "user{$i}@example.test")->assertStatus(422);
        }

        $this->attemptFrom('203.0.113.1', 'one-more@example.test')->assertStatus(429);
        $this->attemptFrom('203.0.113.2', 'one-more@example.test')->assertStatus(422);
    }

    public function test_off_railway_the_header_cannot_be_used_to_dodge_the_limit(): void
    {
        config(['app.trust_real_ip_header' => false]);

        for ($i = 1; $i <= 5; $i++) {
            $this->attemptFrom("203.0.113.{$i}", 'me@example.test')->assertStatus(422);
        }

        $this->attemptFrom('203.0.113.99', 'me@example.test')->assertStatus(429);
    }

    // ---- between deploying and migrating

    public function test_sign_in_still_works_before_the_new_column_exists(): void
    {
        $admin = $this->makeUser('Admin');
        Schema::table('users', fn ($table) => $table->dropColumn('is_active'));

        $token = $this->login($admin->email, $this->secret)->assertOk()->json('access_token');
        app('auth')->forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertOk();
    }
}

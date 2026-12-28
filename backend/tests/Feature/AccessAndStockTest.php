<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessAndStockTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::create([
            'name' => $role,
            'email' => strtolower($role).'@example.com',
            'password' => 'password123',
            'role_id' => Role::firstOrCreate(['name' => $role])->id,
        ]);
    }

    private function product(int $quantity = 5): Product
    {
        return Product::create([
            'name' => 'Widget',
            'sku' => 'W-1',
            'purchase_price' => 1,
            'selling_price' => 2,
            'quantity' => $quantity,
            'minimum_stock_level' => 0,
        ]);
    }

    public static function productPermissions(): array
    {
        // role, view, create, update, delete
        return [
            'Admin' => ['Admin', 200, 201, 200, 200],
            'Staff' => ['Staff', 200, 201, 200, 403],
            'Cashier' => ['Cashier', 200, 403, 403, 403],
            'Viewer' => ['Viewer', 403, 403, 403, 403],
        ];
    }

    #[DataProvider('productPermissions')]
    public function test_product_permissions(string $role, int $view, int $create, int $update, int $delete): void
    {
        $product = $this->product();
        Sanctum::actingAs($this->userWithRole($role));
        $payload = [
            'name' => 'Gadget',
            'sku' => 'G-1',
            'purchase_price' => 1,
            'selling_price' => 2,
            'quantity' => 1,
            'minimum_stock_level' => 0,
        ];

        $this->getJson('/api/products')->assertStatus($view);
        $this->getJson("/api/products/{$product->id}")->assertStatus($view);
        $this->postJson('/api/products', $payload)->assertStatus($create);
        $this->putJson("/api/products/{$product->id}", ['sku' => 'W-1'] + $payload)->assertStatus($update);
        $this->deleteJson("/api/products/{$product->id}")->assertStatus($delete);
    }

    public function test_stock_cannot_go_negative(): void
    {
        $product = $this->product(5);
        Sanctum::actingAs($this->userWithRole('Staff'));

        $this->postJson('/api/stock-movements', ['product_id' => $product->id, 'type' => 'out', 'quantity' => 6])
            ->assertJsonValidationErrors('quantity');

        $this->assertSame(5, (int) $product->fresh()->quantity);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_stock_movements_within_stock_still_work(): void
    {
        $product = $this->product(5);
        Sanctum::actingAs($this->userWithRole('Staff'));

        $this->postJson('/api/stock-movements', ['product_id' => $product->id, 'type' => 'out', 'quantity' => 5])
            ->assertCreated()
            ->assertJsonPath('product.quantity', 0);
        $this->postJson('/api/stock-movements', ['product_id' => $product->id, 'type' => 'in', 'quantity' => 3])
            ->assertCreated()
            ->assertJsonPath('product.quantity', 3);
    }

    public function test_login_is_limited_after_five_attempts(): void
    {
        $this->userWithRole('Staff');
        $attempt = fn (string $email, string $password) => $this->postJson('/api/login', compact('email', 'password'));

        for ($i = 0; $i < 5; $i++) {
            $attempt('staff@example.com', 'wrong')->assertStatus(422);
        }

        $attempt('staff@example.com', 'password123')->assertStatus(429);
        // Changing the letter case does not reset the count.
        $attempt('STAFF@example.com', 'wrong')->assertStatus(429);

        $this->travel(61)->seconds();
        $attempt('staff@example.com', 'password123')->assertOk();
    }

    public function test_login_is_limited_per_address_across_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/login', ['email' => "user{$i}@example.com", 'password' => 'wrong'])
                ->assertStatus(422);
        }

        $this->postJson('/api/login', ['email' => 'another@example.com', 'password' => 'wrong'])
            ->assertStatus(429);
    }
}

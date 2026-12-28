<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DatabaseCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    private const FRONTEND = 'https://inventory-management-system-vbpq.vercel.app';

    public function test_daily_sales_and_monthly_revenue_group_by_date(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'password123',
            'role_id' => Role::firstOrCreate(['name' => 'Admin'])->id,
        ]);
        Sanctum::actingAs($user);
        $this->travelTo('2026-05-10 12:00:00');

        foreach (['2026-04-30 09:00:00' => 5, '2026-05-09 10:00:00' => 10.25, '2026-05-09 23:00:00' => 4.75, '2026-05-10 08:00:00' => 2] as $at => $total) {
            Sale::forceCreate(['user_id' => $user->id, 'total_amount' => $total, 'created_at' => $at]);
        }

        $this->getJson('/api/reports/daily-sales')->assertOk()->assertExactJson([
            ['date' => '2026-05-09', 'total' => 15, 'count' => 2],
            ['date' => '2026-05-10', 'total' => 2, 'count' => 1],
        ]);

        $this->getJson('/api/reports/monthly-revenue')->assertOk()->assertExactJson([
            ['year' => '2026', 'month' => '04', 'total' => 5],
            ['year' => '2026', 'month' => '05', 'total' => 17],
        ]);
    }

    public function test_cors_allows_only_the_frontend(): void
    {
        foreach ([self::FRONTEND, 'https://evil.example'] as $origin) {
            $response = $this->call('OPTIONS', '/api/login', server: [
                'HTTP_ORIGIN' => $origin,
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            ]);

            // With one allowed origin, the header always names it, so browsers block every other site.
            $response->assertHeader('Access-Control-Allow-Origin', self::FRONTEND);
        }
    }
}

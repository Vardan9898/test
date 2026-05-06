<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_stats_redirects_guest_to_login(): void
    {
        $this->get('/stats')->assertRedirect('/login');
    }

    public function test_stats_renders_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        Visit::factory()->count(5)->create([
            'city' => 'Москва',
            'visited_at' => now()->subHours(2),
        ]);
        Visit::factory()->count(3)->create([
            'city' => 'Санкт-Петербург',
            'visited_at' => now()->subHours(1),
        ]);

        $response = $this->actingAs($user)->get('/stats');

        $response->assertOk()
            ->assertSee('Статистика посещений')
            ->assertSee('Москва')
            ->assertSee('Санкт-Петербург');
    }
}

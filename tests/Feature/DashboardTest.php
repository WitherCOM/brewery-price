<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_dashboard_with_batches(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $number) {
            Batch::create([
                'name' => "Batch $number",
                'recipe' => [],
                'expected_batch_size' => 20, 'brewfather_ref' => "ref-$number",
            ]);
        }

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Dashboard')
                ->where('auth.user.id', $user->id)
                ->where('batchCount', 6)
                ->has('recentBatches', 5));
    }
}

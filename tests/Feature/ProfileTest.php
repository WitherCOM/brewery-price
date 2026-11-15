<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_update_credentials(): void
    {
        $this->patch('/profile', [])->assertRedirect(route('login'));
    }

    public function test_dashboard_only_receives_a_truncated_api_key(): void
    {
        $user = User::factory()->create([
            'brewfather_user_id' => 'uid',
            'brewfather_api_key' => 'secret-key-1234',
        ]);

        $response = $this->actingAs($user)->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('brewfather.userId', 'uid')
                ->where('brewfather.apiKeyPreview', '••••1234'));

        $this->assertStringNotContainsString('secret-key', $response->getContent());
    }

    public function test_dashboard_has_no_preview_without_a_key(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('brewfather.apiKeyPreview', null));
    }

    public function test_credentials_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', ['brewfather_user_id' => 'uid', 'brewfather_api_key' => 'new-key'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('uid', $user->brewfather_user_id);
        $this->assertSame('new-key', $user->brewfather_api_key);
    }

    public function test_empty_api_key_keeps_the_existing_one(): void
    {
        $user = User::factory()->create(['brewfather_user_id' => 'uid', 'brewfather_api_key' => 'old-key']);

        $this->actingAs($user)
            ->patch('/profile', ['brewfather_user_id' => 'other-uid', 'brewfather_api_key' => ''])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('other-uid', $user->brewfather_user_id);
        $this->assertSame('old-key', $user->brewfather_api_key);
    }

    public function test_api_key_is_required_when_none_is_saved(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch('/profile', ['brewfather_user_id' => 'uid'])
            ->assertSessionHasErrors('brewfather_api_key');
    }

    public function test_user_id_is_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch('/profile', ['brewfather_api_key' => 'key'])
            ->assertSessionHasErrors('brewfather_user_id');
    }

    public function test_profit_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.profit.update'), ['profit' => 25.5])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertSame(25.5, $user->refresh()->profit);
    }

    public function test_profit_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch(route('profile.profit.update'), ['profit' => -1])
            ->assertSessionHasErrors('profit');
    }

    public function test_dashboard_receives_the_profit(): void
    {
        $this->actingAs(User::factory()->create(['profit' => 12]))->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('profit', 12));
    }

    public function test_profit_is_added_on_top_of_a_price(): void
    {
        $this->assertSame(50.0, User::factory()->make(['profit' => 25])->applyProfit(40));
        $this->assertSame(40.0, User::factory()->make()->applyProfit(40));
    }
}

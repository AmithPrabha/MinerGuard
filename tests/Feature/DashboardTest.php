<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_uploaded_picture_is_used_in_profile_menus(): void
    {
        $user = User::factory()->create(['avatar_path' => 'private-picture.png']);
        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('src="'.route('avatar.show').'"', false)
            ->assertDontSee('private-picture.png');
    }
}

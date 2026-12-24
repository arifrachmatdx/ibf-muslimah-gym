<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestAccounts;
use Tests\TestCase;

class PanelLogoutTest extends TestCase
{
    use CreatesTestAccounts;
    use RefreshDatabase;

    public function test_member_can_logout(): void
    {
        $user = $this->makeMemberUser();

        $this->actingAs($user);

        $response = $this->post('/member/logout');

        $response->assertRedirect('/member/login');
        $this->assertGuest();
    }

    public function test_admin_can_logout(): void
    {
        $user = $this->makeAdminUser();

        $this->actingAs($user);

        $response = $this->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_website_logout_route_works(): void
    {
        $user = $this->makeMemberUser();

        $this->actingAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }
}

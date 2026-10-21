<?php

namespace Tests\Feature;

use App\Models\User;
use Mockery;
use Tests\TestCase;

class PortalWelcomeTest extends TestCase
{
    public function test_welcome_still_requires_authentication(): void
    {
        $this->get('/welcome')->assertRedirect('/login');
    }

    public function test_welcome_still_requires_portal_permission(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->setRawAttributes(['id' => 1, 'name' => 'Asesora', 'role' => 'asesor']);
        $user->shouldReceive('hasPermission')->with('portal.view')->andReturn(false);

        $this->actingAs($user)->get('/welcome')->assertForbidden();
    }

    public function test_welcome_renders_react_with_the_users_permissions_without_panel_permission(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->setRawAttributes(['id' => 1, 'name' => 'Asesora', 'role' => 'asesor']);
        $user->shouldReceive('hasPermission')->with('portal.view')->andReturn(true);
        $user->shouldReceive('getAllPermissions')->andReturn(collect([
            (object) ['name' => 'portal.view'],
            (object) ['name' => 'commissions.user.view'],
        ]));

        $this->actingAs($user)->get('/welcome')
            ->assertOk()
            ->assertViewIs('panel')
            ->assertSee('id="root"', false)
            ->assertSee('name="viewport"', false)
            ->assertSee('name="laravel-permissions"', false)
            ->assertSee('commissions.user.view')
            ->assertDontSee('budget.admin.view');
    }
}

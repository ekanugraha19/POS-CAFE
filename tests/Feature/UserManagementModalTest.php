<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_user_form_is_only_rendered_inside_modal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $content = $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('createModalOpen = true', false)
            ->assertSee('x-show="createModalOpen"', false)
            ->getContent();

        $this->assertSame(1, substr_count($content, 'action="'.route('admin.users.store').'"'));
    }

    public function test_create_modal_reopens_after_validation_error(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'form_context' => 'create',
                'name' => '',
                'email' => 'invalid',
                'password' => 'short',
                'role' => User::ROLE_PENGGUNA,
            ])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('createModalOpen: true', false);
    }
}

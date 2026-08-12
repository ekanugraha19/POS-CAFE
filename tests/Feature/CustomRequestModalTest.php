<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomRequestModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_request_form_is_only_rendered_inside_modal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $content = $this->actingAs($admin)
            ->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('customRequestModalOpen = true', false)
            ->assertSee('x-show="customRequestModalOpen"', false)
            ->getContent();

        $this->assertSame(1, substr_count($content, 'action="'.route('admin.custom-requests.store').'"'));
    }

    public function test_custom_request_modal_reopens_after_validation_error(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.custom-requests.store'), [
                'form_context' => 'custom_request',
                'category_id' => '',
                'name' => '',
                'type' => '',
            ])
            ->assertSessionHasErrors(['category_id', 'name', 'type']);

        $this->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('customRequestModalOpen: true', false);
    }
}

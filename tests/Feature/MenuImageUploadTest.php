<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenuImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_menu_form_is_only_rendered_inside_modal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $content = $this->actingAs($admin)
            ->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('createModalOpen = true', false)
            ->assertSee('x-show="createModalOpen"', false)
            ->getContent();

        $this->assertSame(1, substr_count($content, 'action="'.route('admin.menus.store').'"'));
    }

    public function test_create_menu_modal_reopens_after_validation_error(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.menus.store'), [
                'form_context' => 'create_menu',
                'name' => '',
                'price' => '',
            ])
            ->assertSessionHasErrors(['name', 'price']);

        $this->get(route('admin.menus.index'))
            ->assertOk()
            ->assertSee('createModalOpen: true', false);
    }

    public function test_admin_can_create_menu_with_uploaded_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => 'Coffee']);

        $this->actingAs($admin)
            ->post(route('admin.menus.store'), [
                'category_id' => $category->id,
                'name' => 'Latte',
                'description' => 'Fresh coffee',
                'price' => 25000,
                'is_available' => '1',
                'image' => UploadedFile::fake()->image('latte.png', 400, 400),
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('menu_saved');

        $menu = Menu::query()->where('name', 'Latte')->firstOrFail();
        $this->assertStringStartsWith('menu-images/', $menu->image);
        Storage::disk('public')->assertExists($menu->image);
    }

    public function test_replacing_menu_image_deletes_old_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('menu-images/old.jpg', 'old image');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => 'Coffee']);
        $menu = Menu::query()->create([
            'category_id' => $category->id,
            'name' => 'Latte',
            'price' => 25000,
            'is_available' => true,
            'image' => 'menu-images/old.jpg',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.menus.update', $menu), [
                'category_id' => $category->id,
                'name' => $menu->name,
                'price' => $menu->price,
                'is_available' => '1',
                'image' => UploadedFile::fake()->image('new.webp', 400, 400),
            ])
            ->assertSessionHasNoErrors();

        $menu->refresh();
        Storage::disk('public')->assertMissing('menu-images/old.jpg');
        Storage::disk('public')->assertExists($menu->image);
    }

    public function test_url_string_is_rejected_as_menu_image(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => 'Coffee']);

        $this->actingAs($admin)
            ->post(route('admin.menus.store'), [
                'category_id' => $category->id,
                'name' => 'Latte',
                'price' => 25000,
                'image' => 'https://example.com/latte.jpg',
            ])
            ->assertSessionHasErrors('image');
    }
}

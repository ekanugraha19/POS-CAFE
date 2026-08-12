<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CafeTable;
use App\Models\Menu;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CafeOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_payload_is_valid_even_when_names_contain_quotes(): void
    {
        $menu = $this->createMenu("Chef's \"Choice\"");

        $content = $this->get(route('menu.index'))
            ->assertOk()
            ->assertSee('x-data="appLayout"', false)
            ->assertSee('x-data="orderMenu(JSON.parse($el.dataset.config))"', false)
            ->getContent();

        preg_match('/data-menu="([^"]+)"/', $content, $match);
        $payload = json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame($menu->id, $payload['id']);
        $this->assertSame($menu->name, $payload['name']);
    }

    public function test_guest_can_create_a_takeaway_order(): void
    {
        $menu = $this->createMenu('Americano');

        $this->post(route('menu.orders.store'), [
            'customer_name' => 'Budi',
            'whatsapp_number' => '081234567890',
            'type' => Order::TYPE_TAKEAWAY,
            'payment_method' => Order::PAYMENT_CASHIER,
            'items' => [
                ['menu_id' => $menu->id, 'quantity' => 2],
            ],
        ])->assertRedirect(route('menu.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Budi',
            'type' => Order::TYPE_TAKEAWAY,
            'table_number' => null,
            'total_price' => '36000.00',
        ]);
    }

    public function test_dine_in_order_must_use_active_table_from_master(): void
    {
        $menu = $this->createMenu('Latte');
        CafeTable::query()->create([
            'number' => '05',
            'qr_token' => str_repeat('d', 48),
            'is_active' => true,
        ]);

        $payload = [
            'customer_name' => 'Budi',
            'whatsapp_number' => '081234567890',
            'type' => Order::TYPE_DINE_IN,
            'payment_method' => Order::PAYMENT_CASHIER,
            'items' => [['menu_id' => $menu->id, 'quantity' => 1]],
        ];

        $this->post(route('menu.orders.store'), $payload + ['table_number' => '99'])
            ->assertSessionHasErrors('table_number');

        $this->post(route('menu.orders.store'), $payload + ['table_number' => '05'])
            ->assertRedirect(route('menu.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('orders', ['type' => Order::TYPE_DINE_IN, 'table_number' => '05']);
    }

    private function createMenu(string $name): Menu
    {
        $category = Category::query()->create(['name' => 'Coffee']);

        return Menu::query()->create([
            'category_id' => $category->id,
            'name' => $name,
            'description' => 'Test menu',
            'price' => 18000,
            'is_available' => true,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TableQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_manage_table_master(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_PENGGUNA]);

        $this->actingAs($user)->get(route('admin.table-qr.index'))->assertForbidden();
    }

    public function test_admin_can_save_table_and_permanent_qr_to_master(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.table-qr.store'), [
                'form_context' => 'create_table',
                'number' => 'VIP-1',
                'is_active' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('table_saved');

        $table = CafeTable::query()->where('number', 'VIP-1')->firstOrFail();
        $this->assertTrue($table->is_active);
        $this->assertSame(48, strlen($table->qr_token));

        $this->get(route('admin.table-qr.index'))
            ->assertOk()
            ->assertSee('MEJA VIP-1')
            ->assertSee(rawurlencode(route('menu.table', ['cafeTable' => $table->qr_token])), false)
            ->assertSee('api.qrserver.com', false);
    }

    public function test_scanning_master_qr_prefills_and_locks_table_number(): void
    {
        $table = CafeTable::query()->create([
            'number' => '07',
            'qr_token' => str_repeat('a', 48),
            'is_active' => true,
        ]);

        $content = $this->get(route('menu.table', ['cafeTable' => $table->qr_token]))
            ->assertOk()
            ->assertSee('QR Meja 07 terdeteksi')
            ->assertSee('<select', false)
            ->assertSee(':disabled="tableLocked || orderType', false)
            ->getContent();

        preg_match('/data-config="([^"]+)"/', $content, $match);
        $config = json_decode(html_entity_decode($match[1], ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('07', $config['tableNumber']);
        $this->assertSame(Order::TYPE_DINE_IN, $config['orderType']);
        $this->assertTrue($config['tableLocked']);
    }

    public function test_inactive_table_qr_shows_unavailable_message(): void
    {
        $table = CafeTable::query()->create([
            'number' => '09',
            'qr_token' => str_repeat('b', 48),
            'is_active' => false,
        ]);

        $this->get(route('menu.table', ['cafeTable' => $table->qr_token]))
            ->assertOk()
            ->assertSee('Meja 09 tidak dapat digunakan')
            ->assertSee('QR Nonaktif');
    }

    public function test_unknown_table_qr_is_rejected(): void
    {
        $this->get('/menu/table/not-a-master-token')->assertNotFound();
    }

    public function test_regular_order_page_uses_master_table_dropdown(): void
    {
        CafeTable::query()->create([
            'number' => '01',
            'qr_token' => str_repeat('c', 48),
            'is_active' => true,
        ]);

        $this->get(route('menu.index'))
            ->assertOk()
            ->assertSee('Meja 01')
            ->assertSee('<select', false)
            ->assertDontSee('placeholder="Contoh: 05"', false);
    }
}

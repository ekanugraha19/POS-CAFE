<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_must_open_shift_and_can_complete_split_payment(): void
    {
        $cashier=User::factory()->create(['role'=>'kasir']);
        $menu=Menu::create(['category_id'=>Category::create(['name'=>'Coffee'])->id,'name'=>'Latte','description'=>'','price'=>50000,'stock'=>10,'is_available'=>true]);
        $zeroStock=Menu::create(['category_id'=>$menu->category_id,'name'=>'Espresso Zero Stock','description'=>'Tetap dijual','price'=>25000,'stock'=>0,'is_available'=>true]);
        Menu::create(['category_id'=>$menu->category_id,'name'=>'Menu Nonaktif','description'=>'','price'=>10000,'stock'=>10,'is_available'=>false]);
        $this->actingAs($cashier)->get(route('pos.index'))
            ->assertOk()
            ->assertSee('Shift kasir belum dibuka')
            ->assertSee('Buka Shift Kasir')
            ->assertSee('x-show="openingOpen"', false)
            ->assertSee($zeroStock->name)
            ->assertDontSee('Menu Nonaktif')
            ->assertDontSee('Stok ');
        $this->actingAs($cashier)->post(route('pos.pay'),[])->assertForbidden();
        $this->post(route('pos.open'),['opening_cash'=>500000])->assertRedirect(route('pos.index'));
        $payload=['order_type'=>'TAKEAWAY','items'=>[['menu_id'=>$menu->id,'qty'=>3,'discount'=>0]],'discount'=>0,'tax_percent'=>0,'service_percent'=>0,'payments'=>[['payment_method'=>'CASH','amount'=>50000],['payment_method'=>'QRIS','amount'=>100000,'reference_number'=>'QR-1']]];
        $this->post(route('pos.pay'),$payload)->assertRedirect();
        $this->assertDatabaseHas('pos_transactions',['grand_total'=>150000,'paid_total'=>150000,'status'=>'PAID','payment_status'=>'PAID','kitchen_status'=>'NEW']);
        $transaction=\App\Models\PosTransaction::first();
        $this->assertDatabaseHas('pos_transaction_items',['pos_transaction_id'=>$transaction->id,'product_name'=>'Latte','qty'=>3,'price'=>50000,'subtotal'=>150000,'kitchen_status'=>'NEW']);
        $this->get(route('transactions.index'))->assertOk()->assertSee($transaction->invoice_number);
        $kitchen=User::factory()->create(['role'=>'dapur']);
        $this->actingAs($kitchen)->get(route('kitchen.index'))->assertOk()->assertSee($transaction->invoice_number)->assertSee('Latte');
        $this->patch(route('kitchen.pos-items.update',$transaction->items()->first()),['kitchen_status'=>'PROCESS'])->assertRedirect();
        $this->assertDatabaseHas('pos_transaction_items',['pos_transaction_id'=>$transaction->id,'kitchen_status'=>'PROCESS']);
        $this->assertDatabaseHas('pos_transactions',['id'=>$transaction->id,'kitchen_status'=>'PROCESS']);
        $this->actingAs(User::factory()->create(['role'=>'admin']))->get(route('admin.finance.index'))->assertOk()->assertSee('Penjualan POS')->assertSee('Rp 150.000');
        $this->assertDatabaseHas('menus',['id'=>$menu->id,'stock'=>10]);
    }

    public function test_only_cash_can_generate_change_and_open_dine_in_blocks_closing(): void
    {
        $cashier=User::factory()->create(['role'=>'kasir']);
        $menu=Menu::create(['category_id'=>Category::create(['name'=>'Food'])->id,'name'=>'Toast','description'=>'','price'=>20000,'stock'=>10,'is_available'=>true]);
        $table=CafeTable::create(['number'=>'A1','qr_token'=>'a1','is_active'=>true]);
        $this->actingAs($cashier)->post(route('pos.open'),['opening_cash'=>100000]);
        $base=['order_type'=>'DINE_IN','cafe_table_id'=>$table->id,'items'=>[['menu_id'=>$menu->id,'qty'=>1]],'discount'=>0,'tax_percent'=>0,'service_percent'=>0];
        $this->post(route('pos.store'),$base)->assertRedirect();
        $this->post(route('pos.close'),['actual_cash'=>100000])->assertSessionHasErrors('shift');
        $this->post(route('pos.pay'),$base+['payments'=>[['payment_method'=>'QRIS','amount'=>25000]]])->assertSessionHasErrors('payments');
    }
}

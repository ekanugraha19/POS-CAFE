<?php
namespace Tests\Feature;
use App\Models\CashierShift;
use App\Models\PosTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminPosShiftReportTest extends TestCase {
 use RefreshDatabase;
 public function test_only_admin_can_view_all_shift_reports_with_split_payment_totals(): void {
  $admin=User::factory()->create(['role'=>'admin']); $cashier=User::factory()->create(['role'=>'kasir']);
  $shift=CashierShift::create(['user_id'=>$cashier->id,'opening_cash'=>500000,'opening_time'=>now(),'status'=>'CLOSED','closing_time'=>now(),'expected_cash'=>550000,'actual_cash'=>550000,'cash_difference'=>0]);
  $trx=PosTransaction::create(['invoice_number'=>'POS-TEST-001','cashier_shift_id'=>$shift->id,'user_id'=>$cashier->id,'order_type'=>'TAKEAWAY','subtotal'=>150000,'discount'=>0,'tax'=>0,'service_charge'=>0,'grand_total'=>150000,'paid_total'=>150000,'change_amount'=>0,'status'=>'PAID','paid_at'=>now()]);
  $trx->payments()->createMany([['payment_method'=>'CASH','amount'=>50000,'change_amount'=>0],['payment_method'=>'QRIS','amount'=>100000,'change_amount'=>0]]);
  $this->actingAs($cashier)->get(route('admin.pos-shifts.index'))->assertForbidden();
  $this->actingAs($admin)->get(route('admin.pos-shifts.index'))->assertOk()->assertSee($cashier->name)->assertSee('Rp 50.000')->assertSee('Rp 100.000');
  $this->get(route('admin.pos-shifts.show',$shift))->assertOk()->assertSee('POS-TEST-001')->assertSee('Cash')->assertSee('QRIS');
 }
}

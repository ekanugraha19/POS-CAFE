<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class FinanceExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_filtered_finance_report_as_real_xlsx(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $category = Category::query()->create(['name' => 'Coffee']);
        $menu = Menu::query()->create([
            'category_id' => $category->id,
            'name' => 'Latte',
            'price' => 25000,
            'is_available' => true,
        ]);
        $order = Order::query()->create([
            'customer_name' => 'Pelanggan Export',
            'whatsapp_number' => '081234567890',
            'type' => Order::TYPE_TAKEAWAY,
            'table_number' => null,
            'total_price' => 50000,
            'payment_method' => Order::PAYMENT_QRIS,
            'status' => Order::STATUS_COMPLETED,
        ]);
        $order->items()->create([
            'menu_id' => $menu->id,
            'quantity' => 2,
            'price' => 25000,
            'notes' => ['request' => 'Less sugar'],
        ]);

        $response = $this->actingAs($admin)->get(route('admin.finance.export', [
            'from' => now()->toDateString(),
            'to' => now()->toDateString(),
            'payment_method' => Order::PAYMENT_QRIS,
        ]));

        $response->assertOk()
            ->assertDownload('laporan-keuangan-'.now()->toDateString().'-'.now()->toDateString().'.xlsx');
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type'),
        );

        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $this->assertNotFalse($zip->locateName('xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('Pelanggan Export', $zip->getFromName('xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('Latte', $zip->getFromName('xl/worksheets/sheet3.xml'));
        $zip->close();
    }
}

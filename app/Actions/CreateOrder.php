<?php

namespace App\Actions;

use App\Models\Menu;
use App\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateOrder
{
    /**
     * @param  array{
     *     user_id?:int|null,
     *     guest_token?:string|null,
     *     customer_name:string,
     *     whatsapp_number:string,
     *     type:string,
     *     payment_method:string,
     *     table_number?:string|null,
     *     items:array<int,array{menu_id:int,quantity:int,notes?:array<string,string>|null}>
     * }  $data
     */
    public function handle(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            $items = collect($data['items']);
            $quantitiesByMenu = $items
                ->groupBy('menu_id')
                ->map(fn (Collection $menuItems): int => $menuItems->sum('quantity'));
            $menuIds = $items->pluck('menu_id')->all();

            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($quantitiesByMenu as $menuId => $quantity) {
                /** @var Menu|null $menu */
                $menu = $menus->get($menuId);

                if (! $menu || ! $menu->is_available) {
                    throw ValidationException::withMessages([
                        'items' => "Menu dengan ID {$menuId} sedang tidak tersedia.",
                    ]);
                }

            }

            $totalCents = $items->sum(function (array $item) use ($menus): int {
                $menu = $menus->get($item['menu_id']);

                return $this->priceToCents($menu->price) * $item['quantity'];
            });

            $order = Order::query()->create([
                'user_id' => $data['user_id'] ?? null,
                'guest_token' => $data['guest_token'] ?? null,
                'customer_name' => $data['customer_name'],
                'whatsapp_number' => $data['whatsapp_number'],
                'type' => $data['type'],
                'table_number' => $data['type'] === Order::TYPE_DINE_IN
                    ? $data['table_number']
                    : null,
                'total_price' => $this->centsToPrice($totalCents),
                'payment_method' => $data['payment_method'],
                'status' => $data['payment_method'] === Order::PAYMENT_QRIS
                    ? Order::STATUS_PAID
                    : Order::STATUS_PENDING,
            ]);

            foreach ($items as $item) {
                /** @var Menu $menu */
                $menu = $menus->get($item['menu_id']);

                $order->items()->create([
                    'menu_id' => $menu->id,
                    'quantity' => $item['quantity'],
                    'price' => $menu->price,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $order->load('items.menu:id,name');
        });
    }

    private function priceToCents(string|float|int $price): int
    {
        $normalized = trim((string) $price);
        [$whole, $decimal] = array_pad(explode('.', $normalized, 2), 2, '0');
        $decimal = str_pad(substr($decimal, 0, 2), 2, '0');

        return ((int) $whole * 100) + (int) $decimal;
    }

    private function centsToPrice(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}

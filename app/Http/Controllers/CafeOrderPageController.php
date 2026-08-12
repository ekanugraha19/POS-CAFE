<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Models\CafeTable;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CafeOrderPageController extends Controller
{
    public function index(Request $request): View
    {
        return $this->menuView($request, null, false);
    }

    public function table(Request $request, CafeTable $cafeTable): View
    {
        if (! $cafeTable->is_active) {
            return view('menu.table-unavailable', [
                'tableNumber' => $cafeTable->number,
                'authUser' => $request->user(),
            ]);
        }

        return $this->menuView($request, $cafeTable->number, true);
    }

    private function menuView(Request $request, ?string $tableNumber, bool $tableLocked): View
    {
        $user = $request->user();
        $menus = Menu::query()
            ->available()
            ->with('category.customRequests:id,category_id,type,name')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Menu $menu): string => $menu->category?->name ?? 'Lainnya');

        return view('menu.index', [
            'menusByCategory' => $menus,
            'authUser' => $user,
            'scannedTableNumber' => $tableNumber,
            'tableLocked' => $tableLocked,
            'availableTables' => CafeTable::query()->active()->orderBy('number')->get(['number']),
        ]);
    }

    public function store(Request $request, CreateOrder $createOrder): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'whatsapp_number' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9\s-]{8,20}$/'],
            'type' => ['required', Rule::in([Order::TYPE_DINE_IN, Order::TYPE_TAKEAWAY])],
            'payment_method' => ['required', Rule::in([Order::PAYMENT_QRIS, Order::PAYMENT_CASHIER])],
            'table_number' => [
                'nullable',
                'string',
                'max:20',
                Rule::requiredIf(fn (): bool => $request->input('type') === Order::TYPE_DINE_IN),
                Rule::prohibitedIf(fn (): bool => $request->input('type') === Order::TYPE_TAKEAWAY),
                Rule::exists('cafe_tables', 'number')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'items' => ['required', 'array'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.quantity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'items.*.notes_text' => ['nullable', 'string', 'max:255'],
        ], [
            'table_number.required' => 'Nomor meja wajib diisi untuk pesanan dine-in.',
            'table_number.prohibited' => 'Nomor meja harus dikosongkan untuk pesanan takeaway.',
            'table_number.exists' => 'Nomor meja tidak tersedia di master.',
        ]);

        $items = collect($validated['items'])
            ->map(fn (array $item): array => [
                'menu_id' => (int) $item['menu_id'],
                'quantity' => (int) ($item['quantity'] ?? 0),
                'notes' => filled(Arr::get($item, 'notes_text'))
                    ? ['request' => trim($item['notes_text'])]
                    : null,
            ])
            ->filter(fn (array $item): bool => $item['quantity'] > 0)
            ->values()
            ->all();

        if ($items === []) {
            return back()
                ->withErrors(['items' => 'Pilih minimal satu menu untuk dipesan.'])
                ->withInput();
        }

        $order = $createOrder->handle([
            'user_id' => $user?->id,
            'guest_token' => $user ? null : $this->guestOrderToken($request),
            'customer_name' => $user?->role === User::ROLE_PENGGUNA
                ? $user->name
                : $validated['customer_name'],
            'whatsapp_number' => $user?->role === User::ROLE_PENGGUNA && filled($user->phone_number)
                ? $user->phone_number
                : $validated['whatsapp_number'],
            'type' => $validated['type'],
            'payment_method' => $validated['payment_method'],
            'table_number' => $validated['type'] === Order::TYPE_DINE_IN
                ? $validated['table_number']
                : null,
            'items' => $items,
        ]);

        return redirect()
            ->route('menu.index')
            ->with('order_success', "Pesanan #{$order->id} berhasil dibuat. Total Rp ".number_format((float) $order->total_price, 0, ',', '.').'.');
    }

    private function guestOrderToken(Request $request): string
    {
        $token = $request->session()->get('guest_order_token')
            ?: $request->cookie('guest_order_token')
            ?: Str::random(48);

        $request->session()->put('guest_order_token', $token);
        Cookie::queue('guest_order_token', $token, 60 * 24 * 30, null, null, false, true, false, 'lax');

        return $token;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CafeOrderDashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        $guestToken = $this->guestOrderToken($request);
        $validated = $request->validate([
            'status' => ['nullable', Rule::in($this->statuses())],
            'date' => ['nullable', 'date'],
        ]);

        $status = $validated['status'] ?? null;
        $date = $validated['date'] ?? null;

        $orders = Order::query()
            ->withCount('items')
            ->when(
                $user?->role === User::ROLE_PENGGUNA,
                fn ($query) => $query->where('user_id', $user->id),
            )
            ->when(
                ! $user,
                fn ($query) => $query->where('guest_token', $guestToken ?: '__no_guest_token__'),
            )
            ->when(
                in_array($status, $this->statuses(), true),
                fn ($query) => $query->where('status', $status),
            )
            ->when(
                $date,
                fn ($query) => $query->whereDate('created_at', $date),
            )
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'selectedStatus' => $status,
            'selectedDate' => $date,
            'statuses' => $this->statuses(),
        ]);
    }

    public function show(Order $order): View
    {
        $this->ensureCanAccessOrder($order);

        return view('orders.show', [
            'order' => $order->load('items.menu:id,name'),
            'statuses' => $this->statuses(),
        ]);
    }

    public function receipt(Order $order): View
    {
        $this->ensureCanAccessOrder($order);

        return view('receipt', [
            'order' => $order->load('items.menu:id,name'),
            'cafeName' => 'Smart Cafe',
            'cafeAddress' => 'Jl. Contoh No. 123, Jakarta',
            'cafePhone' => '0812-0000-0000',
            'cashierName' => 'KAFE',
            'paymentMethod' => $order->payment_method === Order::PAYMENT_QRIS ? 'QRIS' : 'KASIR',
            'paymentStatus' => $order->status === Order::STATUS_PAID ? 'LUNAS' : strtoupper($order->status),
            'paidAmount' => (float) $order->total_price,
            'footerText' => 'Semoga harimu menyenangkan',
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->ensureCanAccessOrder($order, true);

        $validated = $request->validate([
            'status' => ['required', Rule::in($this->statuses())],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->with('items')
                ->firstOrFail();

            if ($lockedOrder->status === Order::STATUS_CANCELLED) {
                return;
            }

            $lockedOrder->update([
                'status' => $validated['status'],
            ]);
        });

        return back()->with('order_status_updated', "Status pesanan #{$order->id} diperbarui.");
    }

    /**
     * @return array<int, string>
     */
    private function statuses(): array
    {
        return [
            Order::STATUS_PENDING,
            Order::STATUS_PAID,
            Order::STATUS_PROCESSING,
            Order::STATUS_COMPLETED,
            Order::STATUS_CANCELLED,
        ];
    }

    private function ensureCanAccessOrder(Order $order, bool $forUpdate = false): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (! $user && ! $forUpdate && $order->guest_token && $order->guest_token === $this->guestOrderToken(request())) {
            return;
        }

        if (! $user) {
            abort(403);
        }

        if ($user->role === User::ROLE_ADMIN) {
            return;
        }

        if ($user->role === User::ROLE_DAPUR && ! $forUpdate) {
            return;
        }

        if ($user->role === User::ROLE_DAPUR && $forUpdate) {
            return;
        }

        if ($user->role === User::ROLE_PENGGUNA && $order->user_id === $user->id && ! $forUpdate) {
            return;
        }

        abort(403);
    }

    private function guestOrderToken(Request $request): ?string
    {
        $token = $request->session()->get('guest_order_token') ?: $request->cookie('guest_order_token');

        if ($token) {
            $request->session()->put('guest_order_token', $token);
        }

        return $token;
    }
}

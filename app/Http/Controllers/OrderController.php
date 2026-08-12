<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function store(Request $request, CreateOrder $createOrder): JsonResponse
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
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'integer', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.notes' => ['nullable', 'array'],
            'items.*.notes.*' => ['nullable', 'string', 'max:255'],
        ], [
            'table_number.required' => 'Nomor meja wajib diisi untuk pesanan dine-in.',
            'table_number.prohibited' => 'Nomor meja harus dikosongkan untuk pesanan takeaway.',
            'table_number.exists' => 'Nomor meja tidak tersedia di master.',
        ]);

        $order = $createOrder->handle($validated + [
            'user_id' => $user?->id,
            'customer_name' => $user && $user->role === User::ROLE_PENGGUNA
                ? $user->name
                : $validated['customer_name'],
        ]);

        return response()->json([
            'message' => 'Pesanan berhasil dibuat. Silakan lanjutkan pembayaran dalam 10 menit.',
            'data' => $order,
        ], 201);
    }
}

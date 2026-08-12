<?php

namespace App\Http\Controllers;

use App\Models\CafeTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TableQrController extends Controller
{
    public function index(): View
    {
        $tables = CafeTable::query()->orderBy('number')->get();

        return view('admin.table-qr.index', [
            'tableCards' => $tables->map(fn (CafeTable $table): array => $this->card($table)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['number' => strtoupper(trim((string) $request->input('number')))]);

        $validated = $request->validate([
            'number' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', 'unique:cafe_tables,number'],
            'is_active' => ['nullable', 'boolean'],
        ], $this->messages());

        CafeTable::query()->create([
            'number' => strtoupper(trim($validated['number'])),
            'qr_token' => Str::random(48),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('table_saved', 'Meja dan QR berhasil ditambahkan ke master.');
    }

    public function update(Request $request, CafeTable $cafeTable): RedirectResponse
    {
        $request->merge(['number' => strtoupper(trim((string) $request->input('number')))]);

        $validated = $request->validate([
            'number' => [
                'required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('cafe_tables', 'number')->ignore($cafeTable->id),
            ],
            'is_active' => ['nullable', 'boolean'],
        ], $this->messages());

        $cafeTable->update([
            'number' => strtoupper(trim($validated['number'])),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('table_saved', "Meja {$cafeTable->number} berhasil diperbarui.");
    }

    public function destroy(CafeTable $cafeTable): RedirectResponse
    {
        $number = $cafeTable->number;
        $cafeTable->delete();

        return back()->with('table_saved', "Meja {$number} dihapus dari master.");
    }

    private function card(CafeTable $table): array
    {
        $orderUrl = route('menu.table', ['cafeTable' => $table->qr_token]);

        return [
            'table' => $table,
            'order_url' => $orderUrl,
            'qr_image_url' => $this->qrUrl($orderUrl, 'png'),
            'qr_download_url' => $this->qrUrl($orderUrl, 'svg'),
        ];
    }

    private function qrUrl(string $data, string $format): string
    {
        return 'https://api.qrserver.com/v1/create-qr-code/?'.http_build_query([
            'size' => '600x600', 'format' => $format, 'ecc' => 'M', 'qzone' => 4, 'data' => $data,
        ], encoding_type: PHP_QUERY_RFC3986);
    }

    private function messages(): array
    {
        return [
            'number.regex' => 'Nomor meja hanya boleh berisi huruf, angka, dan tanda hubung.',
            'number.unique' => 'Nomor meja tersebut sudah ada di master.',
        ];
    }
}

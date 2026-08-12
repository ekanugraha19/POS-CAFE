<?php

namespace App\Http\Controllers;

use App\Models\CategoryCustomRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryCustomRequestAdminController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'type' => ['required', Rule::in([
                CategoryCustomRequest::TYPE_GENERAL,
                CategoryCustomRequest::TYPE_ICE,
                CategoryCustomRequest::TYPE_SUGAR,
            ])],
            'name' => ['required', 'string', 'max:255'],
        ]);

        CategoryCustomRequest::query()->firstOrCreate([
            'category_id' => $validated['category_id'],
            'type' => $validated['type'],
            'name' => trim($validated['name']),
        ]);

        return back()->with('menu_saved', 'Custom request berhasil ditambahkan.');
    }

    public function destroy(CategoryCustomRequest $customRequest): RedirectResponse
    {
        $name = $customRequest->name;
        $customRequest->delete();

        return back()->with('menu_saved', "Custom request {$name} berhasil dihapus.");
    }
}

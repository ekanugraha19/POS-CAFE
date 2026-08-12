<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryCustomRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.menus.index', [
            'categories' => Category::query()->orderBy('name')->get(),
            'customRequests' => CategoryCustomRequest::query()
                ->with('category:id,name')
                ->orderBy('category_id')
                ->orderBy('type')
                ->orderBy('name')
                ->get(),
            'menus' => Menu::query()
                ->with('category:id,name')
                ->orderBy('category_id')
                ->orderBy('name')
                ->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'category_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        if (blank($validated['category_id'] ?? null) && blank($validated['category_name'] ?? null)) {
            return back()
                ->withErrors(['category_id' => 'Pilih kategori atau isi kategori baru.'])
                ->withInput();
        }

        $category = filled($validated['category_name'] ?? null)
            ? Category::query()->firstOrCreate(['name' => trim($validated['category_name'])])
            : Category::query()->findOrFail($validated['category_id']);

        Menu::query()->create([
            'category_id' => $category->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image' => $request->hasFile('image')
                ? $request->file('image')->store('menu-images', 'public')
                : null,
            'is_available' => $request->boolean('is_available'),
        ]);

        return back()->with('menu_saved', 'Menu baru berhasil ditambahkan.');
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'category_name' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'is_available' => ['nullable', 'boolean'],
        ]);

        if (blank($validated['category_id'] ?? null) && blank($validated['category_name'] ?? null)) {
            return back()
                ->withErrors(['category_id' => 'Pilih kategori atau isi kategori baru.'])
                ->withInput();
        }

        $category = filled($validated['category_name'] ?? null)
            ? Category::query()->firstOrCreate(['name' => trim($validated['category_name'])])
            : Category::query()->findOrFail($validated['category_id']);

        $oldImage = $menu->image;
        $image = $oldImage;

        if ($request->hasFile('image')) {
            $image = $request->file('image')->store('menu-images', 'public');
        } elseif ($request->boolean('remove_image')) {
            $image = null;
        }

        $menu->update([
            'category_id' => $category->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image' => $image,
            'is_available' => $request->boolean('is_available'),
        ]);

        if ($oldImage && $oldImage !== $image && ! str_starts_with($oldImage, 'http')) {
            Storage::disk('public')->delete($oldImage);
        }

        return back()->with('menu_saved', "Menu {$menu->name} berhasil diperbarui.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->orderItems()->exists()) {
            return back()->withErrors([
                'menu' => "Menu {$menu->name} tidak bisa dihapus karena sudah pernah masuk pesanan.",
            ]);
        }

        $name = $menu->name;
        $image = $menu->hasUploadedImage() ? $menu->image : null;
        $menu->delete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return back()->with('menu_saved', "Menu {$name} berhasil dihapus.");
    }
}

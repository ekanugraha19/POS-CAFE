<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $menus = Menu::query()
            ->available()
            ->with('category:id,name')
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $menus,
        ]);
    }
}

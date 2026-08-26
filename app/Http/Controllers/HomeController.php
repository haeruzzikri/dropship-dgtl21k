<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        // Landing hanya memakai kolom skalar + accessor image_url;
        // eager loading relasi yang tak dipakai justru memboroskan query.
        $products = Product::query()
            ->where('is_active', true)
            ->latest()
            ->take(12)
            ->get();

        return view('landing', [
            'products' => $products,
        ]);
    }
}

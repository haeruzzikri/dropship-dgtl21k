<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        // Grid katalog hanya pakai kolom skalar + reviews_count (withCount),
        // jadi relasi category/gallery tidak perlu di-eager-load di sini.
        $products = Product::query()
            ->active()
            ->withCount('reviews')
            ->when($request->filled('search'), function ($query) use ($request) {
                // Binding PDO via Eloquent — aman dari SQL injection.
                $query->where('title', 'like', '%'.$request->string('search').'%');
            })
            // Filter tab kategori via slug; tanpa param = tampilkan SEMUA produk.
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('category', function ($relation) use ($request) {
                    $relation->where('slug', $request->string('category')->toString());
                });
            })
            ->when($request->filled('sort'), function ($query) use ($request) {
                match ($request->string('sort')->toString()) {
                    'price_asc' => $query->orderBy('price'),
                    'price_desc' => $query->orderByDesc('price'),
                    default => $query->latest(),
                };
            }, function ($query) {
                $query->latest();
            })
            ->paginate(12)
            ->withQueryString();

        return view('catalog.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category',
            'gallery',
            'reviews' => fn ($query) => $query->where('is_approved', true)->with('user'),
        ]);

        // Rata-rata rating dihitung di database, bukan menghidrasi semua ulasan ke memori.
        $averageRating = (float) $product->reviews()
            ->where('is_approved', true)
            ->avg('rating');

        return view('catalog.show', [
            'product' => $product,
            'averageRating' => round($averageRating, 1),
            'galleryUrls' => $product->gallery_urls,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->withCount('reviews')
            ->when($request->filled('search'), function ($query) use ($request) {
                // Binding PDO via Eloquent — aman dari SQL injection.
                $query->where('title', 'like', '%'.$request->string('search').'%');
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $categoryId = (int) $request->input('category_id');

                if ($categoryId > 0) {
                    $query->where('category_id', $categoryId);
                }
            })
            ->when($request->filled('is_active'), function ($query) use ($request) {
                match ($request->string('is_active')->toString()) {
                    '1' => $query->where('is_active', true),
                    '0' => $query->where('is_active', false),
                    default => null,
                };
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categoriesCount' => Category::count(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        unset($data['image'], $data['images']);

        $data['slug'] = $this->uniqueSlug($data['slug'] ?? Str::slug($data['title']));
        $data['is_active'] = $request->boolean('is_active');
        $data['category_id'] = $data['category_id'] ?? null;
        $data['type'] = $data['type'] ?? 'physical';

        $product = Product::create($data);

        // Gambar utama (field lama "image") + galeri tambahan, maks. 4.
        $this->syncImages($request, $product);

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product->load('gallery'),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();

        unset($data['image'], $data['images']);

        $data['is_active'] = $request->boolean('is_active');
        $data['category_id'] = $data['category_id'] ?? null;
        $data['type'] = $data['type'] ?? 'physical';

        $product->update($data);

        if ($request->hasFile('image') || $request->hasFile('images')) {
            $this->syncImages($request, $product);
        }

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        foreach ($product->gallery as $item) {
            Storage::disk('public')->delete($item->image_path);
        }

        if ($product->image && ! $product->gallery()->where('image_path', $product->image)->exists()) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('status', 'Produk berhasil dihapus.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        // Jika gambar utama terhapus, promosikan gambar galeri pertama.
        if ($product->image === $image->image_path) {
            $product->update(['image' => $product->gallery()->first()?->image_path]);
        }

        return back()->with('status', 'Gambar produk berhasil dihapus.');
    }

    protected function uniqueSlug(string $slug): string
    {
        $base = $slug;
        $counter = 2;

        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }

    /**
     * Simpan file gambar baru ke galeri (total maks. 4) dan sinkronkan gambar utama.
     */
    protected function syncImages(Request $request, Product $product): void
    {
        $files = collect([$request->file('image'), ...($request->file('images') ?? [])])
            ->filter()
            ->values();

        if ($files->isEmpty()) {
            return;
        }

        $existing = $product->gallery()->count();
        $slot = (int) $product->gallery()->max('sort_order');

        foreach ($files->take(max(0, 4 - $existing)) as $index => $file) {
            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $file->store('products', 'public'),
                'sort_order' => $slot + $index + 1,
            ]);
        }

        // Gambar pertama di galeri otomatis menjadi gambar utama produk.
        if (! $product->refresh()->image) {
            $product->update(['image' => $product->gallery()->first()?->image_path]);
        }
    }
}

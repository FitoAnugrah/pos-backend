<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    // GET /api/products
    public function index(Request $request)
    {
        $query = Product::where('is_active', true);

        if ($request->filled('category') && $request->category !== 'Semua') {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('sku', 'like', "%{$request->search}%");
            });
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('stock', '<=', 'min_stock');
        }

        $products = $query->orderBy('name')->get();

        return response()->json($products);
    }

    // GET /api/products/sku/{sku}
    public function findBySku(string $sku)
    {
        $product = Product::where('sku', strtoupper($sku))
                          ->where('is_active', true)
                          ->first();

        if (! $product) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        return response()->json($product);
    }

    // GET /api/products/activity-logs
    public function activityLogs()
    {
        $logs = ProductActivityLog::with('product:id,name')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(fn($log) => [
                'id'          => $log->id,
                'type'        => $log->type,
                'productName' => $log->product?->name ?? 'Produk Dihapus',
                'description' => $log->description,
                'actor'       => $log->actor,
                'date'        => $log->created_at->format('Y-m-d'),
                'time'        => $log->created_at->format('H:i'),
            ]);

        return response()->json($logs);
    }

    // GET /api/products/{id}
    public function show(int $id)
    {
        $product = Product::findOrFail($id);
        return response()->json($product);
    }

    // POST /api/products
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'sku'           => 'required|string|max:50|unique:products,sku',
            'category'      => 'required|in:Sembako,Minuman,Snack,Kebutuhan Rumah',
            'stock'         => 'required|integer|min:0',
            'min_stock'     => 'required|integer|min:0',
            'price'         => 'required|integer|min:0',
            'capital_price' => 'required|integer|min:0',
            'photo'         => 'nullable|string',
            'badge'         => 'nullable|string|max:50',
        ]);

        $validated['thumb'] = Product::thumbFromCategory($validated['category']);
        $validated['sku']   = strtoupper($validated['sku']);

        $product = Product::create($validated);

        // Log activity
        ProductActivityLog::create([
            'product_id'  => $product->id,
            'type'        => 'new',
            'description' => 'Produk baru didaftarkan',
            'actor'       => $request->user()->name,
        ]);

        return response()->json($product, 201);
    }

    // PUT /api/products/{id}
    public function update(Request $request, int $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name'          => 'sometimes|string|max:100',
            'sku'           => "sometimes|string|max:50|unique:products,sku,{$id}",
            'category'      => 'sometimes|in:Sembako,Minuman,Snack,Kebutuhan Rumah',
            'stock'         => 'sometimes|integer|min:0',
            'min_stock'     => 'sometimes|integer|min:0',
            'price'         => 'sometimes|integer|min:0',
            'capital_price' => 'sometimes|integer|min:0',
            'photo'         => 'nullable|string',
            'badge'         => 'nullable|string|max:50',
        ]);

        if (isset($validated['category'])) {
            $validated['thumb'] = Product::thumbFromCategory($validated['category']);
        }

        // Detect what changed for log
        $changes = [];
        if (isset($validated['price']) && $validated['price'] !== $product->price) {
            $changes[] = "Harga Jual diubah: Rp " . number_format($product->price, 0, ',', '.') .
                         " -> Rp " . number_format($validated['price'], 0, ',', '.');
        }

        $product->update($validated);

        if (! empty($changes)) {
            foreach ($changes as $change) {
                ProductActivityLog::create([
                    'product_id'  => $product->id,
                    'type'        => 'price',
                    'description' => $change,
                    'actor'       => $request->user()->name,
                ]);
            }
        } else {
            ProductActivityLog::create([
                'product_id'  => $product->id,
                'type'        => 'edit',
                'description' => 'Data produk diedit',
                'actor'       => $request->user()->name,
            ]);
        }

        return response()->json($product);
    }

    // PATCH /api/products/{id}/stock
    public function updateStock(Request $request, int $id)
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'mode'   => 'required|in:add,reduce',
            'amount' => 'required|integer|min:1',
            'reason' => 'required|string|max:100',
        ]);

        $oldStock = $product->stock;
        if ($validated['mode'] === 'add') {
            $product->stock += $validated['amount'];
        } else {
            $product->stock = max(0, $product->stock - $validated['amount']);
        }
        $product->save();

        $sign  = $validated['mode'] === 'add' ? '+' : '-';
        $desc  = "Stok diperbarui: {$sign}{$validated['amount']} unit ({$validated['reason']})";

        ProductActivityLog::create([
            'product_id'  => $product->id,
            'type'        => 'stock',
            'description' => $desc,
            'actor'       => $request->user()->name,
        ]);

        // Create low-stock notification if needed
        if ($product->isLowStock()) {
            Notification::create([
                'title' => "Stok Menipis: {$product->name}",
                'body'  => "Stok {$product->name} tersisa {$product->stock} unit (min: {$product->min_stock}).",
                'type'  => 'warning',
            ]);
        }

        return response()->json([
            'message'   => 'Stok berhasil diperbarui.',
            'old_stock' => $oldStock,
            'new_stock' => $product->stock,
        ]);
    }

    // DELETE /api/products/{id}
    public function destroy(Request $request, int $id)
    {
        $product = Product::findOrFail($id);
        $product->update(['is_active' => false]); // Soft-delete via is_active flag

        ProductActivityLog::create([
            'product_id'  => $product->id,
            'type'        => 'delete',
            'description' => 'Produk dinonaktifkan dari katalog',
            'actor'       => $request->user()->name,
        ]);

        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }
}

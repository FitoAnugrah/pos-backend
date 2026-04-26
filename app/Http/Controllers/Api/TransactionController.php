<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\MemberPointsLog;
use App\Models\Notification;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    // GET /api/transactions
    public function index(Request $request)
    {
        $query = Transaction::with(['member:id,name,member_id', 'cashier:id,name', 'items'])
                             ->orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('period')) {
            $query->when($request->period === 'hari', fn($q) => $q->whereDate('created_at', today()));
            $query->when($request->period === 'minggu', fn($q) => $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]));
            $query->when($request->period === 'bulan', fn($q) => $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year));
        }

        $transactions = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $transactions->items(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'last_page'    => $transactions->lastPage(),
                'total'        => $transactions->total(),
            ],
        ]);
    }

    // GET /api/transactions/{id}
    public function show(int $id)
    {
        $trx = Transaction::with(['member', 'cashier:id,name', 'items'])->findOrFail($id);

        return response()->json([
            'id'             => $trx->id,
            'invoice_number' => $trx->invoice_number,
            'status'         => $trx->status,
            'payment_method' => $trx->payment_method,
            'customer_name'  => $trx->customer_name,
            'member'         => $trx->member ? [
                'id'        => $trx->member->id,
                'member_id' => $trx->member->member_id,
                'name'      => $trx->member->name,
            ] : null,
            'cashier'        => $trx->cashier?->name,
            'subtotal'       => $trx->subtotal,
            'discount'       => $trx->discount,
            'tax_amount'     => $trx->tax_amount,
            'total'          => $trx->total,
            'cash_received'  => $trx->cash_received,
            'change'         => $trx->change,
            'points_earned'  => $trx->points_earned,
            'items'          => $trx->items->map(fn($item) => [
                'product_id'   => $item->product_id,
                'product_name' => $item->product_name,
                'product_sku'  => $item->product_sku,
                'qty'          => $item->qty,
                'unit_price'   => $item->unit_price,
                'subtotal'     => $item->subtotal,
            ]),
            'created_at'     => $trx->created_at->toIso8601String(),
        ]);
    }

    // POST /api/transactions  ← Kasir checkout
    public function store(Request $request)
    {
        $validated = $request->validate([
            'payment_method'  => 'required|in:Tunai,QRIS,ShopeePay,SeaBank',
            'customer_name'   => 'nullable|string|max:100',
            'member_id'       => 'nullable|exists:members,id',
            'cash_received'   => 'nullable|integer|min:0',
            'items'           => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty'        => 'required|integer|min:1',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            // 1. Load tax setting
            $taxRate     = (int) StoreSetting::get('nilai_pajak', 11);
            $taxEnabled  = filter_var(StoreSetting::get('pajak_aktif', 'true'), FILTER_VALIDATE_BOOLEAN);

            // 2. Calculate items
            $subtotal = 0;
            $itemRows = [];

            foreach ($validated['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);

                if ($product->stock < $item['qty']) {
                    abort(422, "Stok {$product->name} tidak mencukupi. Tersisa: {$product->stock}");
                }

                $lineTotal  = $product->price * $item['qty'];
                $subtotal  += $lineTotal;

                $itemRows[] = [
                    'product_id'   => $product->id,
                    'product_name' => $product->name,
                    'product_sku'  => $product->sku,
                    'qty'          => $item['qty'],
                    'unit_price'   => $product->price,
                    'subtotal'     => $lineTotal,
                ];

                // 3. Deduct stock
                $product->decrement('stock', $item['qty']);
            }

            // 4. Tax & total
            $taxAmount = $taxEnabled ? (int) round($subtotal * ($taxRate / 100)) : 0;
            $discount  = 0; // Future: promo codes
            $total     = $subtotal + $taxAmount - $discount;
            $change    = isset($validated['cash_received']) ? max(0, $validated['cash_received'] - $total) : null;

            // 5. Points
            $pointsEarned = (int) floor($total / 1000);

            // 6. Create transaction
            $trx = Transaction::create([
                'invoice_number' => Transaction::generateInvoiceNumber(),
                'member_id'      => $validated['member_id'] ?? null,
                'cashier_id'     => $request->user()?->id,
                'customer_name'  => $validated['customer_name'] ?? null,
                'payment_method' => $validated['payment_method'],
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'tax_amount'     => $taxAmount,
                'total'          => $total,
                'cash_received'  => $validated['cash_received'] ?? null,
                'change'         => $change,
                'points_earned'  => $pointsEarned,
                'status'         => 'SUKSES',
            ]);

            // 7. Create items
            foreach ($itemRows as &$row) {
                $row['transaction_id'] = $trx->id;
                $row['created_at']     = now();
                $row['updated_at']     = now();
            }
            TransactionItem::insert($itemRows);

            // 8. Award points to member
            if ($validated['member_id'] ?? null) {
                $member = Member::find($validated['member_id']);
                if ($member) {
                    $member->increment('points', $pointsEarned);
                    $member->recalculateLevel();

                    MemberPointsLog::create([
                        'member_id'      => $member->id,
                        'transaction_id' => $trx->id,
                        'type'           => 'earn',
                        'points'         => $pointsEarned,
                        'description'    => "Poin dari transaksi {$trx->invoice_number}",
                    ]);
                }
            }

            // 9. Check for low-stock notifications after deduction
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                if ($product && $product->isLowStock()) {
                    Notification::create([
                        'title' => "Stok Menipis: {$product->name}",
                        'body'  => "Stok {$product->name} tersisa {$product->stock} unit (min: {$product->min_stock}).",
                        'type'  => 'warning',
                    ]);
                }
            }

            return response()->json([
                'message'        => 'Transaksi berhasil.',
                'invoice_number' => $trx->invoice_number,
                'total'          => $total,
                'change'         => $change,
                'points_earned'  => $pointsEarned,
                'transaction_id' => $trx->id,
            ], 201);
        });
    }

    // PATCH /api/transactions/{id}/refund
    public function refund(int $id)
    {
        $trx = Transaction::where('status', 'SUKSES')->findOrFail($id);
        $trx->update(['status' => 'REFUND']);

        // Restore stock for each item
        foreach ($trx->items as $item) {
            if ($item->product_id) {
                Product::where('id', $item->product_id)->increment('stock', $item->qty);
            }
        }

        return response()->json(['message' => 'Transaksi berhasil di-refund.']);
    }
}

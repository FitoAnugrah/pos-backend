<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    // GET /api/members
    public function index(Request $request)
    {
        $query = Member::withCount('transactions');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('member_id', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }

        if ($request->filled('level')) {
            $query->where('level', $request->level);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Sort
        match($request->sort) {
            'name'        => $query->orderBy('name'),
            'points_desc' => $query->orderBy('points', 'desc'),
            'points_asc'  => $query->orderBy('points', 'asc'),
            default       => $query->orderBy('created_at', 'desc'),
        };

        $members = $query->get()->map(fn($m) => [
            'id'            => $m->id,
            'member_id'     => $m->member_id,
            'name'          => $m->name,
            'phone'         => $m->phone,
            'email'         => $m->email,
            'avatar_url'    => $m->avatar_url,
            'level'         => $m->level,
            'status'        => $m->status,
            'points'        => $m->points,
            'joined_date'   => $m->joined_date?->format('d M Y'),
            'transactions'  => $m->transactions_count,
        ]);

        return response()->json($members);
    }

    // GET /api/members/search?phone=...
    public function searchByPhone(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $member = Member::where('phone', $request->phone)
                        ->where('status', 'Active Account')
                        ->first();

        if (! $member) {
            return response()->json(['message' => 'Member tidak ditemukan.'], 404);
        }

        return response()->json($member);
    }

    // GET /api/members/{id}
    public function show(int $id)
    {
        $member = Member::withCount('transactions')->findOrFail($id);
        return response()->json([
            'id'           => $member->id,
            'member_id'    => $member->member_id,
            'name'         => $member->name,
            'phone'        => $member->phone,
            'email'        => $member->email,
            'avatar_url'   => $member->avatar_url,
            'level'        => $member->level,
            'status'       => $member->status,
            'points'       => $member->points,
            'joined_date'  => $member->joined_date?->format('d M Y'),
            'transactions' => $member->transactions_count,
        ]);
    }

    // POST /api/members
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'phone'      => 'nullable|string|max:20|unique:members,phone',
            'email'      => 'nullable|email|unique:members,email',
            'avatar_url' => 'nullable|string',
        ]);

        $validated['member_id']   = Member::generateMemberId();
        $validated['joined_date'] = now()->toDateString();

        $member = Member::create($validated);

        return response()->json($member, 201);
    }

    // PUT /api/members/{id}
    public function update(Request $request, int $id)
    {
        $member = Member::findOrFail($id);

        $validated = $request->validate([
            'name'       => 'sometimes|string|max:100',
            'phone'      => "sometimes|nullable|string|max:20|unique:members,phone,{$id}",
            'email'      => "sometimes|nullable|email|unique:members,email,{$id}",
            'avatar_url' => 'nullable|string',
            'status'     => 'sometimes|in:Active Account,Inactive',
        ]);

        $member->update($validated);

        return response()->json($member);
    }

    // DELETE /api/members/{id}
    public function destroy(int $id)
    {
        $member = Member::findOrFail($id);
        $member->update(['status' => 'Inactive']);

        return response()->json(['message' => 'Member berhasil dinonaktifkan.']);
    }

    // GET /api/members/{id}/transactions
    public function transactions(int $id)
    {
        $member = Member::findOrFail($id);

        $transactions = $member->transactions()
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($trx) => [
                'id'             => $trx->id,
                'invoice_number' => $trx->invoice_number,
                'payment_method' => $trx->payment_method,
                'total'          => $trx->total,
                'points_earned'  => $trx->points_earned,
                'status'         => $trx->status,
                'created_at'     => $trx->created_at->toIso8601String(),
                'items_count'    => $trx->items->count(),
            ]);

        return response()->json($transactions);
    }
}

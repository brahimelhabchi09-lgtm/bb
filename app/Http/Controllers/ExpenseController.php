<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Colocation;
use App\Http\Requests\StoreExpenseRequest;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function store(StoreExpenseRequest $request, Colocation $colocation)
    {
        $user = $request->user();

        // Verify membership
        $membership = $colocation->memberships()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first();

        if (!$membership) {
            abort(403, 'Vous n\'êtes pas membre de cette colocation.');
        }

        if (!$colocation->isActive()) {
            return redirect()->route('colocations.show', $colocation)
                ->with('error', 'Cette colocation n\'est plus active.');
        }

        Expense::create([
            'title' => $request->title,
            'amount' => $request->amount,
            'date' => $request->date,
            'paid_by' => $request->paid_by,
            'colocation_id' => $colocation->id,
            'category_id' => $request->category_id,
        ]);

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Dépense ajoutée avec succès !');
    }

    public function destroy(Colocation $colocation, Expense $expense)
    {
        $user = auth()->user();

        // Verify membership
        $membership = $colocation->memberships()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first();

        if (!$membership) {
            abort(403);
        }

        // Only payer or owner can delete
        $isOwner = $membership->role === 'owner';
        if ($expense->paid_by !== $user->id && !$isOwner) {
            return redirect()->route('colocations.show', $colocation)
                ->with('error', 'Vous ne pouvez pas supprimer cette dépense.');
        }

        $expense->delete();

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Dépense supprimée avec succès !');
    }
}

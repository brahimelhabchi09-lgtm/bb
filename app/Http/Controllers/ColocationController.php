<?php

namespace App\Http\Controllers;

use App\Models\Colocation;
use App\Models\Membership;
use App\Http\Requests\StoreColocationRequest;
use App\Services\BalanceService;
use Illuminate\Http\Request;

class ColocationController extends Controller
{
    public function create()
    {
        $user = auth()->user();

        if ($user->hasActiveColocation()) {
            return redirect()->route('dashboard')
                ->with('error', 'Vous avez déjà une colocation active. Quittez-la avant d\'en créer une nouvelle.');
        }

        return view('colocations.create');
    }

    public function store(StoreColocationRequest $request)
    {
        $user = $request->user();

        if ($user->hasActiveColocation()) {
            return redirect()->route('dashboard')
                ->with('error', 'Vous avez déjà une colocation active.');
        }

        $colocation = Colocation::create([
            'name' => $request->name,
            'description' => $request->description,
            'owner_id' => $user->id,
        ]);

        Membership::create([
            'user_id' => $user->id,
            'colocation_id' => $colocation->id,
            'role' => 'owner',
        ]);

        // Create default categories
        $defaultCategories = ['Loyer', 'Courses', 'Électricité', 'Internet', 'Ménage', 'Autre'];
        foreach ($defaultCategories as $cat) {
            $colocation->categories()->create(['name' => $cat]);
        }

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Colocation créée avec succès !');
    }

    public function show(Colocation $colocation, Request $request)
    {
        $user = $request->user();

        // Check user is a member
        $membership = $colocation->memberships()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first();

        if (!$membership && !$user->isAdmin()) {
            abort(403, 'Vous n\'êtes pas membre de cette colocation.');
        }

        $month = $request->query('month');

        $expensesQuery = $colocation->expenses()->with(['payer', 'category'])->orderBy('date', 'desc');

        if ($month && $month !== 'all') {
            $expensesQuery->whereMonth('date', substr($month, 5, 2))
                ->whereYear('date', substr($month, 0, 4));
        }

        $expenses = $expensesQuery->get();
        $activeMembers = $colocation->activeMembers;
        $categories = $colocation->categories;

        $balanceService = new BalanceService();
        $balances = $balanceService->calculateBalances($colocation);
        $settlements = $balanceService->calculateSettlements($colocation);

        // Get available months for filter
        $availableMonths = $colocation->expenses()
            ->selectRaw('DISTINCT DATE_FORMAT(date, "%Y-%m") as month')
            ->orderBy('month', 'desc')
            ->pluck('month');

        // Stats by category
        $categoryStats = $colocation->expenses()
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->with('category')
            ->get();

        $invitations = $colocation->invitations()->where('status', 'pending')->get();

        $isOwner = $membership && $membership->role === 'owner';

        return view('colocations.show', compact(
            'colocation', 'expenses', 'activeMembers', 'categories',
            'balances', 'settlements', 'availableMonths', 'categoryStats',
            'invitations', 'isOwner', 'membership', 'month'
        ));
    }

    public function edit(Colocation $colocation)
    {
        $this->authorizeOwner($colocation);

        return view('colocations.edit', compact('colocation'));
    }

    public function update(StoreColocationRequest $request, Colocation $colocation)
    {
        $this->authorizeOwner($colocation);

        $colocation->update([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Colocation mise à jour avec succès !');
    }

    public function cancel(Colocation $colocation)
    {
        $this->authorizeOwner($colocation);

        $balanceService = new BalanceService();

        // Update reputation for all active members
        $activeMembers = $colocation->activeMembers;
        foreach ($activeMembers as $member) {
            $hasDebt = $balanceService->userHasDebt($colocation, $member->id);
            $member->update([
                'reputation' => $member->reputation + ($hasDebt ? -1 : 1),
            ]);
        }

        // Mark all memberships as left
        $colocation->activeMemberships()->update(['left_at' => now()]);

        // Cancel the colocation
        $colocation->update(['status' => 'cancelled']);

        return redirect()->route('dashboard')
            ->with('success', 'La colocation a été annulée.');
    }

    public function leave(Colocation $colocation)
    {
        $user = auth()->user();

        $membership = $colocation->memberships()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first();

        if (!$membership) {
            return redirect()->route('dashboard')
                ->with('error', 'Vous n\'êtes pas membre de cette colocation.');
        }

        if ($membership->role === 'owner') {
            return redirect()->route('colocations.show', $colocation)
                ->with('error', 'Le propriétaire ne peut pas quitter la colocation. Vous pouvez l\'annuler.');
        }

        $balanceService = new BalanceService();
        $hasDebt = $balanceService->userHasDebt($colocation, $user->id);

        // Update reputation
        $user->update([
            'reputation' => $user->reputation + ($hasDebt ? -1 : 1),
        ]);

        $membership->update(['left_at' => now()]);

        return redirect()->route('dashboard')
            ->with('success', 'Vous avez quitté la colocation.');
    }

    public function removeMember(Colocation $colocation, $userId)
    {
        $this->authorizeOwner($colocation);

        $membership = $colocation->memberships()
            ->where('user_id', $userId)
            ->whereNull('left_at')
            ->first();

        if (!$membership || $membership->role === 'owner') {
            return redirect()->route('colocations.show', $colocation)
                ->with('error', 'Impossible de retirer ce membre.');
        }

        $balanceService = new BalanceService();
        $memberBalance = $balanceService->getUserBalance($colocation, $userId);

        // If member has debt, impute it to owner
        if ($memberBalance < -0.01) {
            $owner = auth()->user();
            // The member's debt is now the owner's responsibility
            // We record a payment as if the owner paid the member's debt
            \App\Models\Payment::create([
                'from_user_id' => $owner->id,
                'to_user_id' => $userId,
                'colocation_id' => $colocation->id,
                'amount' => abs($memberBalance),
            ]);
        }

        $removedUser = \App\Models\User::find($userId);
        $hasDebt = $memberBalance < -0.01;
        if ($removedUser) {
            $removedUser->update([
                'reputation' => $removedUser->reputation + ($hasDebt ? -1 : 1),
            ]);
        }

        $membership->update(['left_at' => now()]);

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Le membre a été retiré de la colocation.');
    }

    private function authorizeOwner(Colocation $colocation): void
    {
        $user = auth()->user();
        if ($colocation->owner_id !== $user->id) {
            abort(403, 'Seul le propriétaire peut effectuer cette action.');
        }
    }
}

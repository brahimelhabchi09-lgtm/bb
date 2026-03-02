<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Colocation;
use App\Models\Expense;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalUsers = User::count();
        $totalColocations = Colocation::count();
        $activeColocations = Colocation::where('status', 'active')->count();
        $totalExpenses = Expense::count();
        $totalExpenseAmount = Expense::sum('amount');
        $bannedUsers = User::where('is_banned', true)->count();

        $users = User::orderBy('created_at', 'desc')->paginate(20);
        $colocations = Colocation::with('owner')
            ->withCount('memberships')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('admin.dashboard', compact(
            'totalUsers', 'totalColocations', 'activeColocations',
            'totalExpenses', 'totalExpenseAmount', 'bannedUsers',
            'users', 'colocations'
        ));
    }

    public function banUser(User $user)
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Impossible de bannir un administrateur.');
        }

        $user->update(['is_banned' => true]);

        return redirect()->route('admin.dashboard')
            ->with('success', $user->name . ' a été banni.');
    }

    public function unbanUser(User $user)
    {
        $user->update(['is_banned' => false]);

        return redirect()->route('admin.dashboard')
            ->with('success', $user->name . ' a été débanni.');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\BalanceService;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $colocation = $user->activeColocation();
        $membership = $user->activeMembership();
        $pendingInvitations = \App\Models\Invitation::where('email', $user->email)
            ->where('status', 'pending')
            ->with('colocation')
            ->get();

        $balance = 0;
        $settlements = [];

        if ($colocation) {
            $balanceService = new BalanceService();
            $balance = $balanceService->getUserBalance($colocation, $user->id);
            $settlements = $balanceService->calculateSettlements($colocation);
        }

        return view('dashboard', compact('user', 'colocation', 'membership', 'pendingInvitations', 'balance', 'settlements'));
    }
}

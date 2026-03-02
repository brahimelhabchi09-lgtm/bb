<?php

namespace App\Services;

use App\Models\Colocation;
use App\Models\Payment;

class BalanceService
{
    /**
     * Calculate balances for all active members in a colocation.
     * Returns an array of user_id => balance (positive = owed money, negative = owes money)
     */
    public function calculateBalances(Colocation $colocation): array
    {
        $activeMembers = $colocation->activeMembers;
        $memberCount = $activeMembers->count();

        if ($memberCount === 0) {
            return [];
        }

        $balances = [];
        foreach ($activeMembers as $member) {
            $balances[$member->id] = 0;
        }

        // Calculate from expenses
        foreach ($colocation->expenses as $expense) {
            $share = $expense->amount / $memberCount;

            // The payer is owed money by others
            if (isset($balances[$expense->paid_by])) {
                $balances[$expense->paid_by] += $expense->amount - $share;
            }

            // Each other member owes their share
            foreach ($activeMembers as $member) {
                if ($member->id !== $expense->paid_by && isset($balances[$member->id])) {
                    $balances[$member->id] -= $share;
                }
            }
        }

        // Adjust for payments already made
        $payments = $colocation->payments;
        foreach ($payments as $payment) {
            if (isset($balances[$payment->from_user_id])) {
                $balances[$payment->from_user_id] += $payment->amount;
            }
            if (isset($balances[$payment->to_user_id])) {
                $balances[$payment->to_user_id] -= $payment->amount;
            }
        }

        return $balances;
    }

    /**
     * Calculate simplified settlements (who owes whom).
     * Returns array of ['from' => user, 'to' => user, 'amount' => float]
     */
    public function calculateSettlements(Colocation $colocation): array
    {
        $balances = $this->calculateBalances($colocation);
        $activeMembers = $colocation->activeMembers->keyBy('id');

        $debtors = [];
        $creditors = [];

        foreach ($balances as $userId => $balance) {
            if ($balance < -0.01) {
                $debtors[] = ['user_id' => $userId, 'amount' => abs($balance)];
            } elseif ($balance > 0.01) {
                $creditors[] = ['user_id' => $userId, 'amount' => $balance];
            }
        }

        // Sort for consistent results
        usort($debtors, fn($a, $b) => $b['amount'] <=> $a['amount']);
        usort($creditors, fn($a, $b) => $b['amount'] <=> $a['amount']);

        $settlements = [];
        $i = 0;
        $j = 0;

        while ($i < count($debtors) && $j < count($creditors)) {
            $amount = min($debtors[$i]['amount'], $creditors[$j]['amount']);

            if ($amount > 0.01) {
                $fromUser = $activeMembers->get($debtors[$i]['user_id']);
                $toUser = $activeMembers->get($creditors[$j]['user_id']);

                if ($fromUser && $toUser) {
                    $settlements[] = [
                        'from' => $fromUser,
                        'to' => $toUser,
                        'amount' => round($amount, 2),
                    ];
                }
            }

            $debtors[$i]['amount'] -= $amount;
            $creditors[$j]['amount'] -= $amount;

            if ($debtors[$i]['amount'] < 0.01) {
                $i++;
            }
            if ($creditors[$j]['amount'] < 0.01) {
                $j++;
            }
        }

        return $settlements;
    }

    /**
     * Check if a user has outstanding debt in a colocation.
     */
    public function userHasDebt(Colocation $colocation, int $userId): bool
    {
        $balances = $this->calculateBalances($colocation);
        return isset($balances[$userId]) && $balances[$userId] < -0.01;
    }

    /**
     * Get user's balance in a colocation.
     */
    public function getUserBalance(Colocation $colocation, int $userId): float
    {
        $balances = $this->calculateBalances($colocation);
        return $balances[$userId] ?? 0;
    }
}

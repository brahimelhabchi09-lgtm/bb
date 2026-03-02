<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Colocation;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function store(Request $request, Colocation $colocation)
    {
        $request->validate([
            'from_user_id' => ['required', 'exists:users,id'],
            'to_user_id' => ['required', 'exists:users,id', 'different:from_user_id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
        ], [
            'from_user_id.required' => 'Le payeur est obligatoire.',
            'to_user_id.required' => 'Le destinataire est obligatoire.',
            'to_user_id.different' => 'Le payeur et le destinataire doivent être différents.',
            'amount.required' => 'Le montant est obligatoire.',
            'amount.min' => 'Le montant doit être supérieur à 0.',
        ]);

        $user = $request->user();

        // Verify membership
        $membership = $colocation->memberships()
            ->where('user_id', $user->id)
            ->whereNull('left_at')
            ->first();

        if (!$membership) {
            abort(403);
        }

        Payment::create([
            'from_user_id' => $request->from_user_id,
            'to_user_id' => $request->to_user_id,
            'colocation_id' => $colocation->id,
            'amount' => $request->amount,
        ]);

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Paiement enregistré avec succès !');
    }
}

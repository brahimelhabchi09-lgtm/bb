<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Membership;
use App\Models\Colocation;
use App\Models\User;
use App\Http\Requests\StoreInvitationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;

class InvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, Colocation $colocation)
    {
        $user = $request->user();

        if ($colocation->owner_id !== $user->id) {
            abort(403, 'Seul le propriétaire peut inviter des membres.');
        }

        // Check if user is already a member
        $existingMember = $colocation->memberships()
            ->whereHas('user', function ($q) use ($request) {
                $q->where('email', $request->email);
            })
            ->whereNull('left_at')
            ->exists();

        if ($existingMember) {
            return redirect()->route('colocations.show', $colocation)
                ->with('error', 'Cet utilisateur est déjà membre de la colocation.');
        }

        // Check if invitation already exists
        $existingInvitation = $colocation->invitations()
            ->where('email', $request->email)
            ->where('status', 'pending')
            ->exists();

        if ($existingInvitation) {
            return redirect()->route('colocations.show', $colocation)
                ->with('error', 'Une invitation a déjà été envoyée à cette adresse.');
        }

        $token = Str::random(64);

        $invitation = Invitation::create([
            'colocation_id' => $colocation->id,
            'invited_by' => $user->id,
            'email' => $request->email,
            'token' => $token,
        ]);

        // Try to send email (won't fail if mail is not configured)
        try {
            Mail::raw(
                "Vous avez été invité à rejoindre la colocation '{$colocation->name}'.\n\n" .
                "Connectez-vous et acceptez l'invitation depuis votre tableau de bord.\n\n" .
                "Ou utilisez ce lien: " . route('invitations.accept', $token),
                function ($message) use ($request, $colocation) {
                    $message->to($request->email)
                        ->subject("Invitation à la colocation {$colocation->name} - EasyColoc");
                }
            );
        } catch (\Exception $e) {
            // Mail not configured, that's ok
        }

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Invitation envoyée à ' . $request->email . ' !');
    }

    public function accept(string $token)
    {
        $invitation = Invitation::where('token', $token)
            ->where('status', 'pending')
            ->firstOrFail();

        $user = auth()->user();

        // Verify email matches
        if ($user->email !== $invitation->email) {
            return redirect()->route('dashboard')
                ->with('error', 'Cette invitation n\'est pas destinée à votre compte.');
        }

        // Check if user already has an active colocation
        if ($user->hasActiveColocation()) {
            return redirect()->route('dashboard')
                ->with('error', 'Vous avez déjà une colocation active. Quittez-la avant d\'en rejoindre une nouvelle.');
        }

        $colocation = $invitation->colocation;

        if (!$colocation->isActive()) {
            $invitation->update(['status' => 'refused']);
            return redirect()->route('dashboard')
                ->with('error', 'Cette colocation n\'est plus active.');
        }

        // Create membership
        Membership::create([
            'user_id' => $user->id,
            'colocation_id' => $colocation->id,
            'role' => 'member',
        ]);

        $invitation->update(['status' => 'accepted']);

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Vous avez rejoint la colocation !');
    }

    public function refuse(string $token)
    {
        $invitation = Invitation::where('token', $token)
            ->where('status', 'pending')
            ->firstOrFail();

        $user = auth()->user();

        if ($user->email !== $invitation->email) {
            return redirect()->route('dashboard')
                ->with('error', 'Cette invitation n\'est pas destinée à votre compte.');
        }

        $invitation->update(['status' => 'refused']);

        return redirect()->route('dashboard')
            ->with('success', 'Invitation refusée.');
    }
}

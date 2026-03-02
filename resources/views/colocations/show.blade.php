<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $colocation->name }}
                </h2>
                @if($colocation->description)
                    <p class="text-sm text-gray-500 mt-1">{{ $colocation->description }}</p>
                @endif
            </div>
            <div class="flex items-center space-x-3 mt-3 sm:mt-0">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium {{ $colocation->isActive() ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800' }}">
                    {{ $colocation->isActive() ? 'Active' : 'Annulée' }}
                </span>
                @if($isOwner)
                    <a href="{{ route('colocations.edit', $colocation) }}" class="text-sm text-red-600 hover:text-red-700 font-medium">Modifier</a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- Members Section --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Membres ({{ $activeMembers->count() }})</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($activeMembers as $member)
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <div class="flex items-center">
                                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                                    <span class="text-red-600 font-semibold text-sm">{{ strtoupper(substr($member->name, 0, 2)) }}</span>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-800">{{ $member->name }}</p>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xs {{ $member->pivot->role === 'owner' ? 'text-red-600 font-semibold' : 'text-gray-500' }}">
                                            {{ $member->pivot->role === 'owner' ? 'Propriétaire' : 'Membre' }}
                                        </span>
                                        <span class="text-xs {{ $member->reputation >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                            (rep: {{ $member->reputation >= 0 ? '+' : '' }}{{ $member->reputation }})
                                        </span>
                                    </div>
                                </div>
                            </div>
                            @if($isOwner && $member->pivot->role !== 'owner')
                                <form method="POST" action="{{ route('colocations.removeMember', [$colocation, $member->id]) }}"
                                      onsubmit="return confirm('Êtes-vous sûr de vouloir retirer ce membre ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium">Retirer</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Invite Member (Owner only) --}}
                @if($isOwner && $colocation->isActive())
                    <div class="mt-4 pt-4 border-t border-gray-200">
                        <h4 class="text-sm font-semibold text-gray-700 mb-2">Inviter un membre</h4>
                        <form method="POST" action="{{ route('invitations.store', $colocation) }}" class="flex flex-col sm:flex-row gap-3">
                            @csrf
                            <input type="email" name="email" required placeholder="adresse@email.com"
                                   class="flex-1 rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition whitespace-nowrap">
                                Envoyer l'invitation
                            </button>
                        </form>
                        @error('email')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        {{-- Pending invitations --}}
                        @if($invitations->count() > 0)
                            <div class="mt-3">
                                <p class="text-xs text-gray-500 mb-2">Invitations en attente:</p>
                                @foreach($invitations as $inv)
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs bg-yellow-100 text-yellow-800 mr-2 mb-1">
                                        {{ $inv->email }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Balances & Settlements --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                {{-- Balances --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Soldes</h3>
                    @if(count($balances) > 0)
                        <div class="space-y-3">
                            @foreach($activeMembers as $member)
                                @php $bal = $balances[$member->id] ?? 0; @endphp
                                <div class="flex items-center justify-between p-3 rounded-lg {{ $bal >= 0 ? 'bg-green-50' : 'bg-red-50' }}">
                                    <span class="text-sm font-medium text-gray-800">{{ $member->name }}</span>
                                    <span class="text-sm font-semibold {{ $bal >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                        {{ $bal >= 0 ? '+' : '' }}{{ number_format($bal, 2) }} €
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-sm text-center py-4">Aucune donnée.</p>
                    @endif
                </div>

                {{-- Settlements (qui doit à qui) --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Qui doit à qui ?</h3>
                    @if(count($settlements) > 0)
                        <div class="space-y-3">
                            @foreach($settlements as $settlement)
                                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                    <div class="flex items-center text-sm">
                                        <span class="font-medium text-gray-800">{{ $settlement['from']->name }}</span>
                                        <svg class="w-4 h-4 text-gray-400 mx-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                        </svg>
                                        <span class="font-medium text-gray-800">{{ $settlement['to']->name }}</span>
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="text-sm font-semibold text-red-600">{{ number_format($settlement['amount'], 2) }} €</span>
                                        @if($colocation->isActive())
                                            <form method="POST" action="{{ route('payments.store', $colocation) }}" class="inline">
                                                @csrf
                                                <input type="hidden" name="from_user_id" value="{{ $settlement['from']->id }}">
                                                <input type="hidden" name="to_user_id" value="{{ $settlement['to']->id }}">
                                                <input type="hidden" name="amount" value="{{ $settlement['amount'] }}">
                                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs font-medium transition"
                                                        onclick="return confirm('Confirmer le paiement de {{ number_format($settlement['amount'], 2) }} € ?')">
                                                    Marquer payé
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-sm text-center py-4">Aucun remboursement nécessaire.</p>
                    @endif
                </div>
            </div>

            {{-- Expenses Section --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Dépenses</h3>

                    {{-- Month filter --}}
                    <form method="GET" action="{{ route('colocations.show', $colocation) }}" class="flex items-center space-x-2 mt-3 sm:mt-0">
                        <label for="month" class="text-sm text-gray-600">Filtrer par mois:</label>
                        <select name="month" id="month" onchange="this.form.submit()"
                                class="rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                            <option value="all" {{ $month === 'all' || !$month ? 'selected' : '' }}>Tous les mois</option>
                            @foreach($availableMonths as $m)
                                <option value="{{ $m }}" {{ $month === $m ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::parse($m . '-01')->translatedFormat('F Y') }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>

                {{-- Add Expense Form --}}
                @if($colocation->isActive() && $membership)
                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3">Ajouter une dépense</h4>
                        <form method="POST" action="{{ route('expenses.store', $colocation) }}">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                                <div>
                                    <input type="text" name="title" required placeholder="Titre *" maxlength="255" value="{{ old('title') }}"
                                           class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                                    @error('title')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <input type="number" name="amount" required placeholder="Montant *" step="0.01" min="0.01" max="999999.99" value="{{ old('amount') }}"
                                           class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                                    @error('amount')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <input type="date" name="date" required value="{{ old('date', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}"
                                           class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                                    @error('date')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <select name="category_id" class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                                        <option value="">-- Catégorie --</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex items-start space-x-2">
                                    <select name="paid_by" required class="flex-1 rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                                        @foreach($activeMembers as $member)
                                            <option value="{{ $member->id }}" {{ old('paid_by', auth()->id()) == $member->id ? 'selected' : '' }}>{{ $member->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition whitespace-nowrap">
                                        Ajouter
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                @endif

                {{-- Expenses List --}}
                @if($expenses->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Titre</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Catégorie</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Payé par</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Montant</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($expenses as $expense)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm text-gray-600">{{ $expense->date->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-800">{{ $expense->title }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            @if($expense->category)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-700">
                                                    {{ $expense->category->name }}
                                                </span>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">{{ $expense->payer->name }}</td>
                                        <td class="px-4 py-3 text-sm font-semibold text-gray-800 text-right">{{ number_format($expense->amount, 2) }} €</td>
                                        <td class="px-4 py-3 text-right">
                                            @if($colocation->isActive() && ($expense->paid_by === auth()->id() || $isOwner))
                                                <form method="POST" action="{{ route('expenses.destroy', [$colocation, $expense]) }}"
                                                      onsubmit="return confirm('Supprimer cette dépense ?')" class="inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-500 hover:text-red-700 text-xs font-medium">Supprimer</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-50">
                                <tr>
                                    <td colspan="4" class="px-4 py-3 text-sm font-semibold text-gray-800">Total</td>
                                    <td class="px-4 py-3 text-sm font-bold text-red-600 text-right">{{ number_format($expenses->sum('amount'), 2) }} €</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @else
                    <p class="text-gray-500 text-sm text-center py-6">Aucune dépense enregistrée.</p>
                @endif
            </div>

            {{-- Category Stats & Management --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                {{-- Category Stats --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Statistiques par catégorie</h3>
                    @if($categoryStats->count() > 0)
                        <div class="space-y-3">
                            @php $totalExpenses = $categoryStats->sum('total'); @endphp
                            @foreach($categoryStats as $stat)
                                @php
                                    $catName = $stat->category ? $stat->category->name : 'Sans catégorie';
                                    $percentage = $totalExpenses > 0 ? ($stat->total / $totalExpenses) * 100 : 0;
                                @endphp
                                <div>
                                    <div class="flex justify-between text-sm mb-1">
                                        <span class="text-gray-700">{{ $catName }}</span>
                                        <span class="font-medium text-gray-800">{{ number_format($stat->total, 2) }} €</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-red-500 h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-sm text-center py-4">Aucune statistique disponible.</p>
                    @endif
                </div>

                {{-- Category Management (Owner only) --}}
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Catégories</h3>
                    <div class="space-y-2 mb-4">
                        @foreach($categories as $cat)
                            <div class="flex items-center justify-between p-2 bg-gray-50 rounded-lg">
                                <span class="text-sm text-gray-700">{{ $cat->name }}</span>
                                @if($isOwner && $colocation->isActive())
                                    <form method="POST" action="{{ route('categories.destroy', [$colocation, $cat]) }}"
                                          onsubmit="return confirm('Supprimer cette catégorie ?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-500 hover:text-red-700 text-xs">Supprimer</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    @if($isOwner && $colocation->isActive())
                        <form method="POST" action="{{ route('categories.store', $colocation) }}" class="flex gap-2">
                            @csrf
                            <input type="text" name="name" required placeholder="Nouvelle catégorie" maxlength="255"
                                   class="flex-1 rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm text-sm">
                            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-lg text-sm font-medium transition">
                                Ajouter
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Actions --}}
            @if($colocation->isActive() && $membership)
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Actions</h3>
                    <div class="flex flex-wrap gap-3">
                        @if($isOwner)
                            <form method="POST" action="{{ route('colocations.cancel', $colocation) }}"
                                  onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette colocation ? Cette action est irréversible.')">
                                @csrf
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                                    Annuler la colocation
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('colocations.leave', $colocation) }}"
                                  onsubmit="return confirm('Êtes-vous sûr de vouloir quitter cette colocation ?')">
                                @csrf
                                <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                                    Quitter la colocation
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>

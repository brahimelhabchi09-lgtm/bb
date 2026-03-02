<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Colocation;
use App\Http\Requests\StoreCategoryRequest;

class CategoryController extends Controller
{
    public function store(StoreCategoryRequest $request, Colocation $colocation)
    {
        $user = auth()->user();

        if ($colocation->owner_id !== $user->id) {
            abort(403, 'Seul le propriétaire peut gérer les catégories.');
        }

        $colocation->categories()->create([
            'name' => $request->name,
        ]);

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Catégorie ajoutée avec succès !');
    }

    public function destroy(Colocation $colocation, Category $category)
    {
        $user = auth()->user();

        if ($colocation->owner_id !== $user->id) {
            abort(403, 'Seul le propriétaire peut gérer les catégories.');
        }

        $category->delete();

        return redirect()->route('colocations.show', $colocation)
            ->with('success', 'Catégorie supprimée.');
    }
}

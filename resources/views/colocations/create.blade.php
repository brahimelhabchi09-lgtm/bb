<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Créer une colocation
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <form method="POST" action="{{ route('colocations.store') }}">
                    @csrf

                    <div class="mb-5">
                        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Nom de la colocation *</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="255"
                               class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm"
                               placeholder="Ex: Appart rue de la Paix">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea name="description" id="description" rows="3" maxlength="1000"
                                  class="w-full rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 shadow-sm"
                                  placeholder="Description optionnelle de la colocation...">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-between">
                        <a href="{{ route('dashboard') }}" class="text-gray-600 hover:text-gray-800 text-sm">
                            ← Retour au tableau de bord
                        </a>
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium transition">
                            Créer la colocation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

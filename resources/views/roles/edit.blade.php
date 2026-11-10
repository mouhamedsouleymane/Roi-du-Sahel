<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-black text-2xl text-purple-950 leading-tight flex items-center gap-2">
                    ✏️ {{ __('Configurer le Rôle') }} — <span class="text-purple-700">{{ $role->display_name ?? $role->name }}</span>
                </h2>
                <p class="text-xs text-slate-500 font-medium mt-1">
                    Modifiez le profil du rôle et ajustez finement ses habilitations CRUD module par module.
                </p>
            </div>
            <a href="{{ route('roles.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-white hover:bg-slate-100 border border-slate-200 text-xs font-black text-purple-950 rounded-xl shadow-xs transition">
                ← Retour à la liste des rôles
            </a>
        </div>
    </x-slot>

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6">

            @if ($isProtected)
                <div class="bg-amber-50 border border-amber-300 text-amber-900 px-5 py-4 rounded-3xl text-xs font-bold flex items-center gap-3 shadow-xs">
                    <span class="text-2xl">🛡️</span>
                    <div>
                        <span class="font-black uppercase tracking-wider">Rôle Système Verrouillé :</span>
                        Ce rôle est fondamental au fonctionnement interne du Complexe Scolaire (son identifiant technique slug et sa suppression sont protégés contre les fausses manipulations).
                    </div>
                </div>
            @endif

            <div class="bg-white shadow-xl rounded-3xl p-6 sm:p-8 border border-slate-200/80"
                 x-data="{
                     search: '',
                     selectedCount: 0,
                     init() {
                         this.updateCount();
                     },
                     updateCount() {
                         this.selectedCount = document.querySelectorAll('input.perm-checkbox:checked').length;
                     },
                     toggleAll(check) {
                         document.querySelectorAll('input.perm-checkbox').forEach(c => c.checked = check);
                         this.updateCount();
                     },
                     toggleGroup(groupKey) {
                         const cbs = document.querySelectorAll(`input.perm-checkbox[data-group='${groupKey}']`);
                         const allChecked = Array.from(cbs).every(c => c.checked);
                         cbs.forEach(c => c.checked = !allChecked);
                         this.updateCount();
                     },
                     toggleModule(moduleSlug) {
                         const cbs = document.querySelectorAll(`input.perm-checkbox[data-module='${moduleSlug}']`);
                         const allChecked = Array.from(cbs).every(c => c.checked);
                         cbs.forEach(c => c.checked = !allChecked);
                         this.updateCount();
                     },
                     toggleActionInGroup(groupKey, action) {
                         const cbs = document.querySelectorAll(`input.perm-checkbox[data-group='${groupKey}'][data-action='${action}']`);
                         const allChecked = Array.from(cbs).every(c => c.checked);
                         cbs.forEach(c => c.checked = !allChecked);
                         this.updateCount();
                     },
                     selectReadOnly() {
                         document.querySelectorAll('input.perm-checkbox').forEach(c => {
                             c.checked = c.getAttribute('data-action') === 'view';
                         });
                         this.updateCount();
                     },
                     matchesSearch(groupTitle, moduleName, moduleDesc) {
                         if (!this.search.trim()) return true;
                         const q = this.search.toLowerCase();
                         return (groupTitle && groupTitle.toLowerCase().includes(q)) ||
                                (moduleName && moduleName.toLowerCase().includes(q)) ||
                                (moduleDesc && moduleDesc.toLowerCase().includes(q));
                     }
                 }">

                <form method="POST" action="{{ route('roles.update', $role) }}" class="space-y-8">
                    @csrf
                    @method('PATCH')

                    @php
                        $rolePermissionIds = $role->permissions->pluck('id')->toArray();
                        $checkedPerms = old('permissions', $rolePermissionIds);
                    @endphp

                    <!-- 1. Informations générales du rôle -->
                    <div class="bg-gradient-to-br from-purple-50/50 via-white to-amber-50/30 rounded-2xl p-6 border border-purple-100 shadow-xs space-y-6">
                        <div class="flex items-center gap-2 border-b border-purple-100/80 pb-3">
                            <span class="text-xl">🏷️</span>
                            <h3 class="font-black text-sm uppercase tracking-wider text-purple-950">
                                Profil & Identification du Rôle
                            </h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="display_name" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">
                                    Intitulé du Rôle (Affichage Public) *
                                </label>
                                <input type="text" id="display_name" name="display_name" required
                                       value="{{ old('display_name', $role->display_name ?? $role->name) }}"
                                       placeholder="ex: Responsable Cantine"
                                       class="w-full text-sm font-bold border-purple-200 bg-white rounded-xl shadow-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 py-3 px-4 transition" />
                                @error('display_name') <span class="text-xs text-red-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="name" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">
                                    Code Système Unique (Slug) *
                                </label>
                                <input type="text" id="name" name="name" {{ $isProtected ? 'readonly' : '' }} required
                                       value="{{ old('name', $role->name) }}"
                                       class="w-full text-sm font-bold {{ $isProtected ? 'bg-slate-100 text-slate-500 cursor-not-allowed border-slate-200' : 'bg-white border-purple-200' }} rounded-xl shadow-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 py-3 px-4 transition" />
                                @if ($isProtected)
                                    <span class="text-[10px] text-slate-400 font-semibold mt-1 block">Le code des rôles système n'est pas modifiable.</span>
                                @endif
                                @error('name') <span class="text-xs text-red-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div class="md:col-span-2">
                                <label for="description" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-2">
                                    Description & Périmètre de Responsabilité
                                </label>
                                <textarea id="description" name="description" rows="2"
                                          placeholder="Précisez les prérogatives, le département rattaché ou les responsabilités associées à ce rôle..."
                                          class="w-full text-sm font-medium border-purple-200 bg-white rounded-xl shadow-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 py-3 px-4 transition">{{ old('description', $role->description) }}</textarea>
                                @error('description') <span class="text-xs text-red-600 font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- 2. Barre d'outils de la Matrice CRUD -->
                    <div class="space-y-4">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 bg-gradient-to-r from-purple-950 via-purple-900 to-slate-900 text-white rounded-2xl shadow-lg">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-2xl">🔐</span>
                                    <h3 class="font-black text-base tracking-wide">
                                        Matrice des Habilitations par Module
                                    </h3>
                                    <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-black bg-amber-400 text-purple-950"
                                          x-text="`${selectedCount} / {{ $allPermissions->count() }} accordée(s)`">
                                    </span>
                                </div>
                                <p class="text-xs text-purple-200/80 font-medium mt-1">
                                    Pour chaque module, cochez les actions autorisées : <strong class="text-amber-300">Afficher</strong>, <strong class="text-amber-300">Ajouter</strong>, <strong class="text-amber-300">Modifier</strong> ou <strong class="text-amber-300">Supprimer</strong>.
                                </p>
                            </div>

                            <!-- Préréglages rapides -->
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="toggleAll(true)"
                                        class="px-3 py-1.5 bg-white/10 hover:bg-white/20 text-white text-[11px] font-black rounded-lg transition border border-white/10 shadow-xs">
                                    ⚡ Tout Cocher
                                </button>
                                <button type="button" @click="selectReadOnly()"
                                        class="px-3 py-1.5 bg-blue-500/30 hover:bg-blue-500/50 text-blue-100 text-[11px] font-black rounded-lg transition border border-blue-400/30 shadow-xs">
                                    👁️ Lecture Seule
                                </button>
                                <button type="button" @click="toggleAll(false)"
                                        class="px-3 py-1.5 bg-red-500/20 hover:bg-red-500/40 text-red-100 text-[11px] font-black rounded-lg transition border border-red-400/20 shadow-xs">
                                    ⚪ Tout Décocher
                                </button>
                            </div>
                        </div>

                        <!-- Filtre de recherche -->
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                🔍
                            </span>
                            <input type="text" x-model="search"
                                   placeholder="Rechercher un module, une entité ou un domaine (ex: Élèves, Notes, Factures, Emplois du temps)..."
                                   class="w-full pl-10 pr-4 py-2.5 text-xs font-semibold bg-white border border-slate-200 rounded-xl shadow-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                        </div>
                    </div>

                    <!-- 3. Groupes de Modules & Matrice CRUD -->
                    <div class="space-y-6">
                        @foreach ($catalog as $groupKey => $groupData)
                            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden transition-all duration-200"
                                 x-show="matchesSearch('{{ addslashes($groupData['title']) }}', '', '') || Object.values({{ json_encode($groupData['modules']) }}).some(m => matchesSearch('', m.name, m.description))">

                                <!-- Entête du groupe -->
                                <div class="px-5 py-4 bg-slate-50 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="text-2xl">{{ $groupData['icon'] }}</span>
                                        <div>
                                            <h4 class="font-black text-sm text-purple-950 uppercase tracking-wider">
                                                {{ $groupData['title'] }}
                                            </h4>
                                            <p class="text-[11px] text-slate-500 font-medium">
                                                {{ $groupData['description'] }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="toggleGroup('{{ $groupKey }}')"
                                                class="px-3 py-1 bg-purple-100 hover:bg-purple-200 text-purple-900 text-[11px] font-black rounded-lg transition">
                                            Tout le domaine
                                        </button>
                                    </div>
                                </div>

                                <!-- Tableau Matrice CRUD -->
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left border-collapse">
                                        <thead>
                                            <tr class="bg-slate-100/70 border-b border-slate-200 text-[10px] font-black text-slate-600 uppercase tracking-wider">
                                                <th class="py-3 px-4 w-2/5">Module / Fonctionnalité</th>
                                                <th class="py-3 px-3 text-center w-1/8">
                                                    <div class="flex items-center justify-center gap-1 cursor-pointer hover:text-blue-700"
                                                         @click="toggleActionInGroup('{{ $groupKey }}', 'view')">
                                                        <span>👁️ Afficher</span>
                                                    </div>
                                                </th>
                                                <th class="py-3 px-3 text-center w-1/8">
                                                    <div class="flex items-center justify-center gap-1 cursor-pointer hover:text-emerald-700"
                                                         @click="toggleActionInGroup('{{ $groupKey }}', 'create')">
                                                        <span>➕ Ajouter</span>
                                                    </div>
                                                </th>
                                                <th class="py-3 px-3 text-center w-1/8">
                                                    <div class="flex items-center justify-center gap-1 cursor-pointer hover:text-amber-700"
                                                         @click="toggleActionInGroup('{{ $groupKey }}', 'edit')">
                                                        <span>✏️ Modifier</span>
                                                    </div>
                                                </th>
                                                <th class="py-3 px-3 text-center w-1/8">
                                                    <div class="flex items-center justify-center gap-1 cursor-pointer hover:text-red-700"
                                                         @click="toggleActionInGroup('{{ $groupKey }}', 'delete')">
                                                        <span>🗑️ Supprimer</span>
                                                    </div>
                                                </th>
                                                <th class="py-3 px-3 text-center w-1/12">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 text-xs">
                                            @foreach ($groupData['modules'] as $moduleSlug => $moduleMeta)
                                                <tr class="hover:bg-purple-50/30 transition-colors"
                                                    x-show="matchesSearch('{{ addslashes($groupData['title']) }}', '{{ addslashes($moduleMeta['name']) }}', '{{ addslashes($moduleMeta['description']) }}')">

                                                    <!-- Nom du module -->
                                                    <td class="py-3.5 px-4">
                                                        <div class="flex items-center gap-2.5">
                                                            <span class="text-lg flex-shrink-0">{{ $moduleMeta['icon'] }}</span>
                                                            <div>
                                                                <div class="font-black text-slate-900">
                                                                    {{ $moduleMeta['name'] }}
                                                                </div>
                                                                <div class="text-[11px] text-slate-400 font-medium leading-tight">
                                                                    {{ $moduleMeta['description'] }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>

                                                    <!-- 4 Colonnes CRUD -->
                                                    @foreach (['view' => 'blue', 'create' => 'emerald', 'edit' => 'amber', 'delete' => 'red'] as $action => $color)
                                                        @php
                                                            $permSlug = "{$action}-{$moduleSlug}";
                                                            $perm = $permissionsByName->get($permSlug);
                                                        @endphp
                                                        <td class="py-3.5 px-3 text-center">
                                                            @if ($perm)
                                                                <label class="inline-flex items-center justify-center cursor-pointer p-1.5 rounded-lg hover:bg-slate-100 transition">
                                                                    <input type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                                           class="perm-checkbox w-4 h-4 rounded border-slate-300 text-purple-600 focus:ring-purple-500 transition cursor-pointer"
                                                                           data-group="{{ $groupKey }}"
                                                                           data-module="{{ $moduleSlug }}"
                                                                           data-action="{{ $action }}"
                                                                           {{ in_array($perm->id, $checkedPerms) ? 'checked' : '' }}
                                                                           @change="updateCount()" />
                                                                </label>
                                                            @else
                                                                <span class="text-[11px] text-slate-300 font-bold">—</span>
                                                            @endif
                                                        </td>
                                                    @endforeach

                                                    <!-- Toggle pour la ligne entière -->
                                                    <td class="py-3.5 px-3 text-center">
                                                        <button type="button" @click="toggleModule('{{ $moduleSlug }}')"
                                                                title="Tout cocher / décocher pour ce module"
                                                                class="p-1 rounded-md text-slate-400 hover:text-purple-950 hover:bg-purple-100 transition text-[11px] font-black">
                                                            ⚡
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- 4. Permissions Spécifiques & Complémentaires (si présentes) -->
                    @if ($extraPermissionsByGroup->isNotEmpty())
                        <div class="bg-slate-50/90 rounded-2xl border border-slate-200 p-5 space-y-4" x-data="{ open: false }">
                            <div class="flex items-center justify-between cursor-pointer" @click="open = !open">
                                <div class="flex items-center gap-2">
                                    <span class="text-lg">⚙️</span>
                                    <div>
                                        <h4 class="font-black text-xs uppercase tracking-wider text-slate-800">
                                            Habilitations Spécifiques & Alias Rétro-compatibles
                                        </h4>
                                        <p class="text-[10px] text-slate-500 font-medium">
                                            Permissions complémentaires préservées pour les APIs mobiles et automatisations scolaires.
                                        </p>
                                    </div>
                                </div>
                                <button type="button" class="text-xs font-bold text-purple-700 hover:underline">
                                    <span x-text="open ? '▲ Masquer' : '▼ Déplier'"></span>
                                </button>
                            </div>

                            <div x-show="open" x-transition class="pt-3 border-t border-slate-200 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach ($extraPermissionsByGroup as $grp => $extras)
                                    @foreach ($extras as $extra)
                                        <label class="flex items-start gap-2.5 p-2 rounded-xl bg-white border border-slate-200/80 cursor-pointer hover:border-purple-300 transition">
                                            <input type="checkbox" name="permissions[]" value="{{ $extra->id }}"
                                                   class="perm-checkbox mt-0.5 w-3.5 h-3.5 rounded border-slate-300 text-purple-600 focus:ring-purple-500"
                                                   data-group="{{ $grp }}"
                                                   {{ in_array($extra->id, $checkedPerms) ? 'checked' : '' }}
                                                   @change="updateCount()" />
                                            <div>
                                                <div class="text-[11px] font-bold text-slate-800">{{ $extra->display_name ?? $extra->name }}</div>
                                                <div class="text-[9px] font-mono text-slate-400">{{ $extra->name }}</div>
                                            </div>
                                        </label>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <!-- 5. Boutons de validation -->
                    <div class="flex flex-col sm:flex-row justify-end items-center gap-3 pt-6 border-t border-slate-200">
                        <a href="{{ route('roles.index') }}" class="w-full sm:w-auto px-5 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition text-center">
                            Annuler
                        </a>
                        <button type="submit" class="w-full sm:w-auto px-7 py-3 bg-gradient-to-r from-purple-950 to-purple-800 hover:from-purple-900 hover:to-purple-700 text-white text-xs font-black rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                            💾 Enregistrer les Modifications du Rôle
                        </button>
                    </div>

                </form>
            </div>

            <!-- Danger Zone if not protected -->
            @if (!$isProtected)
                <div class="bg-red-50/70 border border-red-200 rounded-3xl p-6 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h4 class="text-xs font-black text-red-800 uppercase tracking-wider mb-1">⚠️ Zone Dangereuse</h4>
                        <p class="text-xs text-red-600 font-medium">La suppression de ce rôle est irréversible (uniquement si aucun utilisateur ne lui est attribué).</p>
                    </div>
                    <form method="POST" action="{{ route('roles.destroy', $role) }}"
                          data-confirm="Êtes-vous absolument sûr de vouloir supprimer le rôle « {{ $role->display_name ?? $role->name }} » ?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white text-xs font-black rounded-xl shadow-md transition flex items-center justify-center gap-1.5">
                            🗑️ Supprimer ce rôle
                        </button>
                    </form>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>

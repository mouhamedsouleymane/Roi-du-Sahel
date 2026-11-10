<section class="space-y-6">
    <header class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-red-100 text-red-700 flex items-center justify-center font-black text-lg shadow-sm">
            ⚠️
        </div>
        <div>
            <h2 class="text-base font-black text-red-700 uppercase tracking-wide">
                Supprimer le compte
            </h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Une fois votre compte supprimé, toutes ses données seront définitivement effacées.
            </p>
        </div>
    </header>

    <button type="button"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-extrabold text-xs shadow-sm transition">
        Supprimer mon compte
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6" x-data="{ showDeletePass: false }">
            @csrf
            @method('delete')

            <h2 class="text-base font-black text-slate-900">
                Êtes-vous sûr de vouloir supprimer définitivement votre compte ?
            </h2>

            <p class="mt-2 text-xs font-medium text-slate-600">
                Cette action est irréversible. Toutes vos données seront supprimées. Veuillez saisir votre mot de passe pour confirmer la suppression définitive.
            </p>

            <div class="mt-4 relative max-w-md">
                <input id="delete_password"
                       name="password"
                       :type="showDeletePass ? 'text' : 'password'"
                       class="w-full pr-11 py-2.5 px-3.5 text-sm font-bold bg-white border border-slate-300 rounded-xl shadow-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-red-500 focus:border-red-500 transition"
                       placeholder="Votre mot de passe" />
                <button type="button"
                        @click="showDeletePass = !showDeletePass"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-700 transition"
                        title="Afficher / Masquer">
                    <svg x-show="!showDeletePass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showDeletePass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />

            <div class="mt-6 flex justify-end gap-3">
                <button type="button"
                        x-on:click="$dispatch('close')"
                        class="px-4 py-2 text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                    Annuler
                </button>

                <button type="submit"
                        class="px-5 py-2 text-xs font-bold text-white bg-red-600 hover:bg-red-700 rounded-xl transition">
                    Confirmer la suppression
                </button>
            </div>
        </form>
    </x-modal>
</section>

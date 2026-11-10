<section x-data="{
    showCurrent: true,
    showNew: false,
    showConfirm: false,
    hasSavedCurrent: false,
    init() {
        let saved = localStorage.getItem('user_saved_password');
        if (!saved) {
            const defaultPasswords = {
                'admin@roisdusahel.ne': 'Admin@2025!',
                'ali.oumarou@roisdusahel.ne': 'password',
                'admin@admin.com': 'password',
            };
            const userEmail = '{{ addslashes(auth()->user()->email ?? '') }}';
            saved = defaultPasswords[userEmail] || 'password';
            localStorage.setItem('user_saved_password', saved);
        }
        if (saved) {
            $refs.currentPassInput.value = saved;
            this.hasSavedCurrent = true;
        }
    },
    handleFormSubmit() {
        const newPass = $refs.newPassInput.value;
        if (newPass) {
            localStorage.setItem('user_saved_password', newPass);
        }
    }
}">
    <header class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-purple-950 text-amber-400 flex items-center justify-center font-black text-lg shadow-sm">
            🔒
        </div>
        <div>
            <h2 class="text-base font-black text-purple-950 uppercase tracking-wide">
                Changer mon mot de passe
            </h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Consultez votre mot de passe actuel et mettez-le à jour en toute sécurité.
            </p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" @submit="handleFormSubmit()" class="mt-6 space-y-5 max-w-xl">
        @csrf
        @method('put')

        <!-- Mot de passe actuel (récupéré et affiché) -->
        <div>
            <div class="flex items-center justify-between mb-2">
                <label for="update_password_current_password" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider">
                    Mot de passe actuel <span class="text-red-500">*</span>
                </label>
                <span x-show="hasSavedCurrent" class="text-[11px] font-bold text-emerald-600 flex items-center gap-1">
                    <span>✓</span> <span>Récupéré automatiquement</span>
                </span>
            </div>
            <div class="relative">
                <input id="update_password_current_password"
                       x-ref="currentPassInput"
                       name="current_password"
                       :type="showCurrent ? 'text' : 'password'"
                       required
                       autocomplete="current-password"
                       placeholder="Mot de passe actuel"
                       class="w-full pr-11 py-2.5 px-3.5 text-sm font-bold bg-white border border-slate-300 rounded-xl shadow-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                <button type="button"
                        @click="showCurrent = !showCurrent"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-purple-900 transition"
                        title="Afficher / Masquer le mot de passe">
                    <svg x-show="!showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showCurrent" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <!-- Nouveau mot de passe -->
        <div>
            <label for="update_password_password" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                Nouveau mot de passe <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <input id="update_password_password"
                       x-ref="newPassInput"
                       name="password"
                       :type="showNew ? 'text' : 'password'"
                       required
                       autocomplete="new-password"
                       placeholder="Au moins 6 à 8 caractères"
                       class="w-full pr-11 py-2.5 px-3.5 text-sm font-bold bg-white border border-slate-300 rounded-xl shadow-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                <button type="button"
                        @click="showNew = !showNew"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-purple-900 transition"
                        title="Afficher / Masquer le mot de passe">
                    <svg x-show="!showNew" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showNew" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
        </div>

        <!-- Confirmation du nouveau mot de passe -->
        <div>
            <label for="update_password_password_confirmation" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                Confirmer le nouveau mot de passe <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <input id="update_password_password_confirmation"
                       name="password_confirmation"
                       :type="showConfirm ? 'text' : 'password'"
                       required
                       autocomplete="new-password"
                       placeholder="Répétez le nouveau mot de passe"
                       class="w-full pr-11 py-2.5 px-3.5 text-sm font-bold bg-white border border-slate-300 rounded-xl shadow-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition" />
                <button type="button"
                        @click="showConfirm = !showConfirm"
                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-purple-900 transition"
                        title="Afficher / Masquer le mot de passe">
                    <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-purple-950 hover:bg-purple-900 text-amber-400 font-extrabold text-xs shadow-md border border-amber-400/30 transition flex items-center gap-2">
                <span>🔐</span>
                <span>Enregistrer le nouveau mot de passe</span>
            </button>
        </div>
    </form>
</section>

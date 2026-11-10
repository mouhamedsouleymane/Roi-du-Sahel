<section>
    <header class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-purple-950 text-amber-400 flex items-center justify-center font-black text-lg shadow-sm">
            👤
        </div>
        <div>
            <h2 class="text-base font-black text-purple-950 uppercase tracking-wide">
                Informations du compte
            </h2>
            <p class="text-xs font-semibold text-slate-500 mt-0.5">
                Mettez à jour vos coordonnées personnelles et votre adresse email.
            </p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5 max-w-xl">
        @csrf
        @method('patch')

        <div>
            <label for="name" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                Nom complet <span class="text-red-500">*</span>
            </label>
            <input id="name" name="name" type="text"
                   class="w-full py-2.5 px-3.5 text-sm font-bold bg-white border border-slate-300 rounded-xl shadow-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition"
                   value="{{ old('name', $user->name) }}" required autofocus autocomplete="name" />
            <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
        </div>

        <div>
            <label for="email" class="block text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">
                Adresse Email <span class="text-red-500">*</span>
            </label>
            <input id="email" name="email" type="email"
                   class="w-full py-2.5 px-3.5 text-sm font-bold bg-white border border-slate-300 rounded-xl shadow-xs text-slate-800 placeholder-slate-400 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition"
                   value="{{ old('email', $user->email) }}" required autocomplete="username" />
            <x-input-error class="mt-1.5" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="mt-3 p-3 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-900 font-semibold">
                    <p>
                        Votre adresse email n'est pas encore vérifiée.
                        <button form="send-verification" class="underline text-purple-900 hover:text-purple-950 font-bold ml-1">
                            Cliquez ici pour renvoyer le lien de confirmation.
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-bold text-green-700">
                            Un nouveau lien de vérification a été envoyé à votre adresse email.
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4 pt-2">
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-purple-950 hover:bg-purple-900 text-amber-400 font-extrabold text-xs shadow-md border border-amber-400/30 transition flex items-center gap-2">
                <span>💾</span>
                <span>Enregistrer les informations</span>
            </button>
        </div>
    </form>
</section>

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="text-2xl">👤</span>
                <div>
                    <h2 class="font-black text-xl text-purple-950 uppercase tracking-wide">
                        Mon Profil & Sécurité
                    </h2>
                    <p class="text-xs font-semibold text-slate-500">
                        Gérez vos informations personnelles et mettez à jour votre mot de passe d'accès.
                    </p>
                </div>
            </div>
        </div>
    </x-slot>

    <div class="py-8 bg-slate-50 min-h-screen">
        <div class="w-full sm:px-6 lg:px-8 space-y-6 max-w-5xl">
            <!-- Informations du profil -->
            <div class="p-6 sm:p-8 bg-white shadow-md rounded-2xl border border-slate-200/80">
                <div class="w-full">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <!-- Changement de mot de passe avec option de voir / masquer -->
            <div class="p-6 sm:p-8 bg-white shadow-md rounded-2xl border border-slate-200/80">
                <div class="w-full">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <!-- Suppression de compte -->
            <div class="p-6 sm:p-8 bg-white shadow-md rounded-2xl border border-slate-200/80">
                <div class="w-full">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

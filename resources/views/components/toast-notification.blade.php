@php
    $initialToasts = [];
    $rawStatus = session('status') ?? session('success');
    if ($rawStatus) {
        $statusMessage = match ($rawStatus) {
            'password-updated' => 'Votre mot de passe a été modifié avec succès.',
            'profile-updated' => 'Vos informations de profil ont été mises à jour avec succès.',
            default => $rawStatus,
        };
        $initialToasts[] = [
            'id' => 'toast_' . uniqid(),
            'type' => 'success',
            'title' => 'Succès',
            'message' => $statusMessage,
            'duration' => 5000,
        ];
    }
    if (session('error')) {
        $initialToasts[] = [
            'id' => 'toast_' . uniqid(),
            'type' => 'error',
            'title' => 'Erreur',
            'message' => session('error'),
            'duration' => 6000,
        ];
    }
    if (session('warning')) {
        $initialToasts[] = [
            'id' => 'toast_' . uniqid(),
            'type' => 'warning',
            'title' => 'Attention',
            'message' => session('warning'),
            'duration' => 6000,
        ];
    }
    if (session('info')) {
        $initialToasts[] = [
            'id' => 'toast_' . uniqid(),
            'type' => 'info',
            'title' => 'Information',
            'message' => session('info'),
            'duration' => 5000,
        ];
    }
    if ($errors->any() && !session('error') && !($errors->has('conflict') && $errors->count() === 1)) {
        $initialToasts[] = [
            'id' => 'toast_' . uniqid(),
            'type' => 'error',
            'title' => 'Erreur de saisie',
            'message' => $errors->first(),
            'duration' => 6000,
        ];
    }
@endphp

<div x-data="window.toastManager(@js($initialToasts))"
     @toast.window="addToast($event.detail)"
     class="fixed top-5 right-5 z-[9999] flex flex-col gap-3 pointer-events-none max-w-sm w-full px-4 sm:px-0">
    <template x-for="t in toasts" :key="t.id">
        <div x-show="t.visible"
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 -translate-y-2 translate-x-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 translate-x-0 scale-100"
             x-transition:leave="transition ease-in duration-200 transform"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-[-10px] scale-95"
             @mouseenter="pauseToast(t)"
             @mouseleave="resumeToast(t)"
             class="toast-card pointer-events-auto relative overflow-hidden bg-white rounded-2xl shadow-xl shadow-slate-900/10 border border-slate-200/80 p-3.5 sm:p-4 transition-all flex items-start gap-3.5 select-none">
            
            <!-- Icône personnalisée dans un carré arrondi (Squircle) -->
            <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 shadow-xs"
                 :class="{
                     'bg-emerald-600 text-white shadow-emerald-500/25': t.type === 'success',
                     'bg-rose-600 text-white shadow-rose-500/25': t.type === 'error',
                     'bg-amber-500 text-purple-950 shadow-amber-500/25 font-black': t.type === 'warning',
                     'bg-purple-950 text-amber-400 shadow-purple-950/25': t.type === 'info'
                 }">
                <!-- Succès : Checkmark -->
                <template x-if="t.type === 'success'">
                    <svg class="w-6 h-6 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                </template>

                <!-- Erreur : Croix -->
                <template x-if="t.type === 'error'">
                    <svg class="w-6 h-6 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </template>

                <!-- Avertissement : Triangle Attention -->
                <template x-if="t.type === 'warning'">
                    <svg class="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </template>

                <!-- Information : Cercle Info -->
                <template x-if="t.type === 'info'">
                    <svg class="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
            </div>

            <!-- Contenu Texte (Titre + Message) -->
            <div class="flex-1 min-w-0 pt-0.5">
                <h4 class="text-sm font-extrabold text-slate-900 leading-tight" x-text="t.title"></h4>
                <p class="text-xs font-medium text-slate-500 mt-1 leading-relaxed break-words" x-text="t.message"></p>
            </div>

            <!-- Bouton Fermer (×) -->
            <button type="button"
                    @click="removeToast(t.id)"
                    class="p-1 -mr-1 -mt-1 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 transition-colors flex-shrink-0"
                    title="Fermer">
                <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

            <!-- Barre de progression chronométrée au bas de la carte -->
            <div class="absolute bottom-0 left-0 right-0 h-1 bg-slate-100 overflow-hidden">
                <div class="toast-progress-bar h-full transition-all"
                     :style="'animation-duration: ' + t.duration + 'ms;'"
                     :class="{
                         'bg-emerald-600': t.type === 'success',
                         'bg-rose-600': t.type === 'error',
                         'bg-amber-500': t.type === 'warning',
                         'bg-purple-950': t.type === 'info'
                     }"></div>
            </div>
        </div>
    </template>
</div>


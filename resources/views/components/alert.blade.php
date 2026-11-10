@props([
    'type' => 'success', // success, error, warning, info
    'title' => null,
    'message' => null,
    'dismissible' => true,
])

@php
    $title = $title ?? match($type) {
        'success' => 'Succès',
        'error' => 'Erreur',
        'warning' => 'Attention',
        default => 'Information',
    };
@endphp

<div x-data="{ show: true }"
     x-show="show"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 scale-100"
     x-transition:leave-end="opacity-0 scale-95"
     {{ $attributes->merge(['class' => 'relative overflow-hidden bg-white rounded-2xl shadow-md border border-slate-200/80 p-3.5 sm:p-4 flex items-start gap-3.5']) }}>
    
    <!-- Squircle Icon Box -->
    <div class="w-11 h-11 rounded-xl flex items-center justify-center flex-shrink-0 shadow-xs
        @if($type === 'success') bg-emerald-600 text-white shadow-emerald-500/25
        @elseif($type === 'error') bg-rose-600 text-white shadow-rose-500/25
        @elseif($type === 'warning') bg-amber-500 text-purple-950 shadow-amber-500/25 font-black
        @else bg-purple-950 text-amber-400 shadow-purple-950/25 @endif">
        
        @if($type === 'success')
            <svg class="w-6 h-6 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        @elseif($type === 'error')
            <svg class="w-6 h-6 stroke-[3]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        @elseif($type === 'warning')
            <svg class="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        @else
            <svg class="w-6 h-6 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        @endif
    </div>

    <!-- Content -->
    <div class="flex-1 min-w-0 pt-0.5">
        <h4 class="text-sm font-extrabold text-slate-900 leading-tight">{{ $title }}</h4>
        <div class="text-xs font-medium text-slate-600 mt-1 leading-relaxed">
            @if($message)
                {{ $message }}
            @else
                {{ $slot }}
            @endif
        </div>
    </div>

    @if($dismissible)
        <button type="button"
                @click="show = false"
                class="p-1 -mr-1 -mt-1 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 transition-colors flex-shrink-0"
                title="Fermer">
            <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif

    <!-- Bottom Accent Border -->
    <div class="absolute bottom-0 left-0 right-0 h-1
        @if($type === 'success') bg-emerald-600
        @elseif($type === 'error') bg-rose-600
        @elseif($type === 'warning') bg-amber-500
        @else bg-purple-950 @endif"></div>
</div>


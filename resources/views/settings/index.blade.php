<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Paramètres de l\'Établissement') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="w-full sm:px-6 lg:px-8 space-y-6">

            <form method="POST" action="{{ route('settings.update') }}">
                @csrf

                @foreach ($settings as $group => $items)
                    <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg mb-6">
                        <div class="w-full">
                            <h3 class="text-lg font-medium text-gray-900 capitalize border-b pb-2 mb-4">
                                @switch($group)
                                    @case('general')
                                        🏰 Informations Générales & Coordonnées
                                        @break
                                    @case('pedagogy')
                                        🎓 Horaires & Tenues par Cycle
                                        @break
                                    @case('finance')
                                        💰 Configuration Financière
                                        @break
                                    @default
                                        ⚙️ Groupe {{ ucfirst($group) }}
                                @endswitch
                            </h3>

                            <div class="space-y-4">
                                @foreach ($items as $setting)
                                    <div>
                                        <label for="setting_{{ $setting->key }}" class="block font-medium text-sm text-gray-700">
                                            {{ $setting->description ?? ucfirst(str_replace('_', ' ', $setting->key)) }}
                                        </label>
                                        
                                        @if ($setting->type === 'text')
                                            <textarea id="setting_{{ $setting->key }}" 
                                                      name="settings[{{ $setting->key }}]" 
                                                      rows="3" 
                                                      class="mt-1 block w-full border-purple-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('settings.'.$setting->key, $setting->value) }}</textarea>
                                        @else
                                            <input type="text" 
                                                   id="setting_{{ $setting->key }}" 
                                                   name="settings[{{ $setting->key }}]" 
                                                   value="{{ old('settings.'.$setting->key, $setting->value) }}" 
                                                   class="mt-1 block w-full border-purple-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" />
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                <div class="flex justify-end">
                    <x-primary-button>
                        {{ __('Enregistrer les modifications') }}
                    </x-primary-button>
                </div>
            </form>

            {{-- ════════════════════════════════════════════════════════════════ --}}
            {{-- MISE À JOUR APPLICATION MOBILE (ANDROID APK — OTA)               --}}
            {{-- ════════════════════════════════════════════════════════════════ --}}
            <div class="p-6 sm:p-8 bg-white shadow sm:rounded-2xl border border-purple-100 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-lg font-black text-purple-950 flex items-center gap-2">
                            <span>📱</span>
                            <span>Application Mobile (Mises à jour OTA sans Play Store)</span>
                        </h3>
                        <p class="text-xs font-semibold text-slate-500 mt-1">
                            Compatible avec les 2 méthodes : publication directe ci-dessous <strong>ou</strong> dépôt manuel dans <code class="px-1.5 py-0.5 rounded bg-slate-100 text-purple-900">public/downloads/app-release.apk</code> + <code class="px-1.5 py-0.5 rounded bg-slate-100 text-purple-900">.env</code>.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($mobileUpdate['using_db'])
                            <span class="px-3 py-1 rounded-full text-[11px] font-black bg-purple-100 text-purple-900 border border-purple-200">
                                🗄️ Source : Paramètres Web
                            </span>
                            <form method="POST" action="{{ route('settings.mobile-app.reset') }}">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer"
                                    title="Revenir aux valeurs du fichier .env">
                                    ↩️ Utiliser .env
                                </button>
                            </form>
                        @else
                            <span class="px-3 py-1 rounded-full text-[11px] font-black bg-slate-100 text-slate-700 border border-slate-200">
                                📄 Source : .env / config
                            </span>
                        @endif
                    </div>
                </div>

                {{-- État actuel du fichier APK --}}
                <div class="p-4 rounded-2xl {{ $apkInfo['exists'] ? 'bg-emerald-50/70 border border-emerald-200' : 'bg-amber-50/70 border border-amber-200' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="text-2xl">{{ $apkInfo['exists'] ? '✅' : '⚠️' }}</span>
                        <div class="text-xs">
                            @if ($apkInfo['exists'])
                                <div class="font-black text-emerald-950">APK disponible : <code>public/downloads/app-release.apk</code></div>
                                <div class="text-emerald-800 font-semibold mt-0.5">
                                    Taille : <strong>{{ $apkInfo['size_mb'] }} Mo</strong> · Dernière mise à jour : <strong>{{ $apkInfo['updated_at'] }}</strong>
                                </div>
                            @else
                                <div class="font-black text-amber-950">Aucun fichier APK détecté dans <code>public/downloads/app-release.apk</code></div>
                                <div class="text-amber-800 font-semibold mt-0.5">
                                    Téléversez votre fichier <code>app-release.apk</code> ci-dessous ou déposez-le dans <code>public/downloads/</code>.
                                </div>
                            @endif
                        </div>
                    </div>
                    @if ($apkInfo['exists'])
                        <a href="{{ route('api.v1.app.download') }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black shadow-xs transition shrink-0">
                            <span>📥</span>
                            <span>Télécharger l'APK actuel</span>
                        </a>
                    @endif
                </div>

                <form method="POST" action="{{ route('settings.mobile-app.update') }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label for="latest_version" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                Dernière Version *
                            </label>
                            <input type="text" id="latest_version" name="latest_version" required
                                value="{{ old('latest_version', $mobileUpdate['latest_version']) }}" placeholder="1.0.2"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                            @error('latest_version') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="latest_build" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                N° de Build *
                            </label>
                            <input type="number" id="latest_build" name="latest_build" min="1" required
                                value="{{ old('latest_build', $mobileUpdate['latest_build']) }}" placeholder="3"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                            @error('latest_build') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="min_supported_version" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                Version Minimale *
                            </label>
                            <input type="text" id="min_supported_version" name="min_supported_version" required
                                value="{{ old('min_supported_version', $mobileUpdate['min_supported_version']) }}" placeholder="1.0.0"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                            @error('min_supported_version') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="release_date" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                Date de Publication *
                            </label>
                            <input type="date" id="release_date" name="release_date" required
                                value="{{ old('release_date', $mobileUpdate['release_date']) }}"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                            @error('release_date') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div>
                            <label for="apk_file" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                Téléverser le nouvel APK (.apk — optionnel)
                            </label>
                            <input type="file" id="apk_file" name="apk_file" accept=".apk"
                                class="w-full text-xs font-bold text-slate-700 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-black file:bg-purple-100 file:text-purple-900 hover:file:bg-purple-200 border border-purple-300 rounded-xl p-1.5" />
                            <p class="text-[11px] text-slate-500 mt-1">Remplace automatiquement <code>public/downloads/app-release.apk</code>.</p>
                            @error('apk_file') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label for="apk_url" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                                URL de téléchargement APK (Optionnel)
                            </label>
                            <input type="url" id="apk_url" name="apk_url"
                                value="{{ old('apk_url', $mobileUpdate['apk_url']) }}"
                                placeholder="https://lesroisdusahel.site.je/downloads/app-release.apk"
                                class="w-full text-sm font-bold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500" />
                            @error('apk_url') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="changelog" class="block text-xs font-black text-slate-700 uppercase tracking-wider mb-1">
                            Notes de Version (Changelog affiché sur l'app mobile)
                        </label>
                        <textarea id="changelog" name="changelog" rows="2"
                            placeholder="Nouvelles fonctionnalités, corrections de bugs..."
                            class="w-full text-sm font-semibold border-purple-300 rounded-xl shadow-xs focus:ring-purple-500 focus:border-purple-500">{{ old('changelog', $mobileUpdate['changelog']) }}</textarea>
                        @error('changelog') <span class="text-xs text-red-600 font-bold">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-2">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" name="force_update" value="1"
                                {{ old('force_update', $mobileUpdate['force_update']) ? 'checked' : '' }}
                                class="rounded border-purple-300 text-rose-600 focus:ring-rose-500" />
                            <span class="text-xs font-black text-slate-700">
                                🚨 Forcer la mise à jour obligatoire (bloque l'accès tant que l'APK n'est pas installé)
                            </span>
                        </label>

                        <button type="submit"
                            class="px-6 py-2.5 bg-purple-900 hover:bg-purple-800 text-amber-300 font-black text-xs uppercase tracking-wider rounded-xl shadow-md transition cursor-pointer">
                            🚀 Publier la mise à jour mobile
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

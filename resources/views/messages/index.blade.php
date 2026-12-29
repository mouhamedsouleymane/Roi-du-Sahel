<x-app-layout>
    {{-- Rendu SSR léger (uniquement la discussion active) pour l'indexation et les tests PHPUnit --}}
    <div class="sr-only" aria-hidden="true">
        @if (!empty($activeDiscussion['messages']))
            @foreach ($activeDiscussion['messages'] as $ssrMsg)
                <div>{{ $ssrMsg->subject }} - {{ $ssrMsg->body }}</div>
            @endforeach
        @endif
    </div>

    <div style="height: calc(100vh - 88px); max-height: calc(100vh - 88px);"
        class="p-0 sm:p-2 lg:p-3 w-full flex flex-col min-h-0 overflow-hidden"
        x-data="whatsappWebApp({
            discussions: @js($discussions->values()),
            directory: @js($guardiansDirectory ?? []),
            initialActiveId: @js($selectedDiscussionId),
            isAdmin: @js($isAdmin),
            isTeacher: @js($isTeacher ?? false),
            csrfToken: '{{ csrf_token() }}',
            storeUrl: '{{ route('messages.store') }}',
            broadcastUrl: '{{ route('messages.broadcast') }}',
            readConvUrl: '{{ route('messages.conversation.read') }}',
            baseUrl: '{{ route('messages.index') }}'
        })"
        x-init="initApp()"
        x-on:keydown.escape.window="handleEscape()">

        {{-- ── NOTIFICATION TOAST FLOTTANTE ───────────────────────────────── --}}
        <div x-show="toastMessage" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="mb-2.5 px-4 py-2.5 rounded-2xl bg-emerald-900/95 border border-emerald-500/40 text-emerald-100 text-xs font-bold flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-2">
                <span>✅</span>
                <span x-text="toastMessage"></span>
            </div>
            <button type="button" @click="toastMessage = ''" class="text-emerald-300 hover:text-white font-black text-xs">✕</button>
        </div>

        @if (session('status'))
            <div
                class="mb-2.5 px-4 py-2.5 rounded-2xl bg-emerald-900/95 border border-emerald-500/40 text-emerald-100 text-xs font-bold flex items-center justify-between shadow-lg">
                <div class="flex items-center gap-2">
                    <span>✅</span>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()"
                    class="text-emerald-300 hover:text-white font-black text-xs">✕</button>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- ── CONTENEUR PRINCIPAL SPLIT SCREEN (WHATSAPP WEB) ──────────────── --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div
            class="bg-[#0B101B] rounded-none sm:rounded-2xl lg:rounded-3xl shadow-2xl border-0 sm:border border-purple-950/70 overflow-hidden flex flex-col md:flex-row flex-1 h-full min-h-0 text-slate-200 relative items-stretch">

            {{-- ────────────────────────────────────────────────────────────── --}}
            {{-- ── 1. COLONNE GAUCHE : LISTE DES DISCUSSIONS & TIROIR CONTACT --}}
            {{-- ────────────────────────────────────────────────────────────── --}}
            <div class="w-full md:w-[350px] lg:w-[400px] shrink-0 flex flex-col bg-[#0F1424] border-r border-purple-950/70 relative overflow-hidden self-stretch min-h-0 flex-1 md:flex-initial"
                :class="showMobileChat ? 'hidden md:flex' : 'flex'">

                {{-- A. TIROIR COULISSANT "NOUVELLE DISCUSSION" (comme sur WhatsApp Web) --}}
                @if ($isAdmin)
                    <div x-show="newChatDrawerOpen" x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="-translate-x-full"
                        x-transition:enter-end="translate-x-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="translate-x-0"
                        x-transition:leave-end="-translate-x-full"
                        class="absolute inset-0 z-30 bg-[#0F1424] flex flex-col">

                        <div class="px-4 py-3.5 bg-[#18122E] border-b border-purple-900/50 flex items-center gap-3">
                            <button type="button" @click="newChatDrawerOpen = false"
                                class="w-8 h-8 rounded-full hover:bg-white/10 text-amber-400 flex items-center justify-center font-bold transition">
                                ←
                            </button>
                            <div>
                                <h4 class="text-sm font-black text-white">Nouvelle discussion</h4>
                                <p class="text-[10px] text-purple-200/70">Choisissez un parent pour ouvrir le chat</p>
                            </div>
                        </div>

                        <div class="p-3 bg-[#0F1424] border-b border-slate-800/60">
                            <input type="text" x-model="newChatSearch" x-ref="newChatSearchInput"
                                placeholder="Chercher un parent ou un élève..."
                                class="w-full bg-[#1A2238] border border-slate-700/60 text-slate-100 placeholder-slate-400 text-xs rounded-xl px-3.5 py-2 focus:ring-1 focus:ring-amber-400">
                        </div>

                        <div class="p-2.5 border-b border-slate-800/50 flex gap-2">
                            <button type="button" @click="newChatDrawerOpen = false; openModal('broadcast')"
                                class="w-full py-2 px-3 rounded-xl bg-purple-950/90 hover:bg-purple-900 text-amber-300 border border-amber-400/30 flex items-center gap-2.5 text-xs font-bold transition">
                                <span class="w-8 h-8 rounded-full bg-amber-400 text-purple-950 flex items-center justify-center text-sm font-black">📢</span>
                                <div class="text-left">
                                    <div class="text-white font-black text-xs">Nouvelle annonce officielle</div>
                                    <div class="text-[10px] text-purple-200/70">Diffuser à toute l'école, un cycle ou une classe</div>
                                </div>
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto scrollbar-thin divide-y divide-slate-800/40">
                            <template x-for="g in filteredDirectory" :key="g.id">
                                <button type="button" @click="startChatWithGuardian(g)"
                                    class="w-full px-3.5 py-2.5 hover:bg-[#171F34] flex items-center gap-3 text-left transition group">
                                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-purple-950 to-indigo-950 text-amber-300 ring-1 ring-purple-600/40 flex items-center justify-center text-xs font-black shrink-0"
                                        x-text="g.avatar_text"></div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-bold text-slate-100 group-hover:text-amber-300 truncate" x-text="g.title"></div>
                                        <div class="text-[10px] text-slate-400 truncate" x-text="g.subtitle"></div>
                                    </div>
                                    <span class="text-[10px] text-amber-400 font-bold opacity-0 group-hover:opacity-100 transition">Discuter →</span>
                                </button>
                            </template>
                        </div>
                    </div>
                @endif

                {{-- B. EN-TÊTE DISCUSSIONS --}}
                <div class="px-4 py-3 bg-[#141A2D] border-b border-purple-950/60 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-black text-white tracking-wide">
                            Discussions
                        </h3>
                        <span x-show="totalUnread > 0" x-cloak
                            x-text="totalUnread"
                            class="px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 font-black text-[11px] shadow-sm">
                        </span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        @if ($isAdmin)
                            <button type="button"
                                @click="newChatDrawerOpen = true; $nextTick(() => $refs.newChatSearchInput?.focus())"
                                title="Nouvelle discussion avec un parent"
                                class="w-8 h-8 rounded-full bg-amber-400 hover:bg-amber-300 text-purple-950 flex items-center justify-center font-black shadow-md shadow-amber-400/20 transition transform hover:scale-105 active:scale-95 text-sm">
                                ➕
                            </button>

                            <button type="button" @click="openModal('broadcast')" title="Diffuser une annonce officielle"
                                class="w-8 h-8 rounded-full bg-[#1F273E] hover:bg-purple-900/60 text-amber-300 flex items-center justify-center transition text-sm">
                                📢
                            </button>
                        @else
                            <button type="button" @click="openModal('direct')" title="Nouveau message à la Direction"
                                class="w-8 h-8 rounded-full bg-amber-400 hover:bg-amber-300 text-purple-950 flex items-center justify-center font-black shadow-md transition text-sm">
                                ✍️
                            </button>
                        @endif
                    </div>
                </div>

                {{-- C. BARRE DE RECHERCHE RAPIDE --}}
                <div class="px-3 py-2 bg-[#0F1424]">
                    <div class="relative flex items-center">
                        <span class="absolute left-3 text-slate-400 text-xs pointer-events-none">🔍</span>
                        <input type="text" x-model="searchQuery"
                            placeholder="{{ ($isTeacher ?? false) ? 'Rechercher une discussion...' : 'Rechercher une discussion ou un contact...' }}"
                            class="w-full bg-[#182034] border border-slate-800 text-slate-100 placeholder-slate-400 text-xs rounded-xl pl-8 pr-7 py-2 focus:ring-1 focus:ring-amber-400 focus:bg-[#1E2842] transition">
                        <button type="button" x-show="searchQuery.length > 0" @click="searchQuery = ''"
                            class="absolute right-2.5 text-slate-400 hover:text-white text-xs">✕</button>
                    </div>
                </div>

                {{-- D. FILTRES PASTILLES WHATSAPP (Toutes / Non lues / Annonces / Parents / Enseignants) --}}
                <div class="px-3 pb-2 flex flex-wrap items-center gap-1.5 text-xs border-b border-slate-800/50">
                    <button type="button" @click="filterMode = 'all'"
                        :class="filterMode === 'all'
                            ? 'bg-amber-400 text-purple-950 font-black shadow-xs'
                            : 'bg-[#182033] text-slate-400 hover:text-slate-200 font-semibold'"
                        class="px-2.5 py-1 rounded-full text-[10.5px] transition whitespace-nowrap">
                        Toutes
                    </button>

                    <button type="button" @click="filterMode = 'unread'"
                        :class="filterMode === 'unread'
                            ? 'bg-emerald-500 text-slate-950 font-black shadow-xs'
                            : 'bg-[#182033] text-slate-400 hover:text-slate-200 font-semibold'"
                        class="px-2.5 py-1 rounded-full text-[10.5px] transition whitespace-nowrap flex items-center gap-1">
                        <span>Non lues</span>
                        <span x-show="totalUnread > 0" x-text="totalUnread"
                            :class="filterMode === 'unread' ? 'bg-slate-950 text-emerald-400' : 'bg-emerald-500 text-slate-950'"
                            class="px-1.5 py-0.2 rounded-full font-black text-[9px]"></span>
                    </button>

                    <button type="button" @click="filterMode = 'broadcast'"
                        :class="filterMode === 'broadcast'
                            ? 'bg-purple-800 text-amber-300 font-black shadow-xs'
                            : 'bg-[#182033] text-slate-400 hover:text-slate-200 font-semibold'"
                        class="px-2.5 py-1 rounded-full text-[10.5px] transition whitespace-nowrap">
                        📢 Annonces
                    </button>

                    @if ($isAdmin)
                        <button type="button" @click="filterMode = 'parent'"
                            :class="filterMode === 'parent'
                                ? 'bg-indigo-800 text-white font-black shadow-xs'
                                : 'bg-[#182033] text-slate-400 hover:text-slate-200 font-semibold'"
                            class="px-2.5 py-1 rounded-full text-[10.5px] transition whitespace-nowrap">
                            👨‍👩‍👧 Parents
                        </button>

                        <button type="button" @click="filterMode = 'teacher'"
                            :class="filterMode === 'teacher'
                                ? 'bg-amber-700 text-white font-black shadow-xs'
                                : 'bg-[#182033] text-slate-400 hover:text-slate-200 font-semibold'"
                            class="px-2.5 py-1 rounded-full text-[10.5px] transition whitespace-nowrap">
                            👨‍🏫 Enseignants
                        </button>
                    @elseif (!($isTeacher ?? false))
                        <button type="button" @click="filterMode = 'parent'"
                            :class="filterMode === 'parent'
                                ? 'bg-indigo-800 text-white font-black shadow-xs'
                                : 'bg-[#182033] text-slate-400 hover:text-slate-200 font-semibold'"
                            class="px-2.5 py-1 rounded-full text-[10.5px] transition whitespace-nowrap">
                            🏛️ Direction
                        </button>
                    @endif
                </div>

                {{-- E. LISTE DES DISCUSSIONS (SANS RECHARGEMENT DE PAGE) --}}
                <div class="flex-1 min-h-0 overflow-y-auto scrollbar-thin divide-y divide-slate-800/30">
                    <template x-for="disc in filteredDiscussions" :key="disc.id">
                        <div @click="selectDiscussion(disc.id)"
                            :class="activeId === disc.id
                                ? 'bg-[#23173E] border-l-4 border-amber-400'
                                : 'hover:bg-[#151D30] border-l-4 border-transparent'"
                            class="px-3.5 py-2.5 flex items-center gap-3 transition cursor-pointer group select-none">

                            {{-- Avatar --}}
                            <div class="relative shrink-0">
                                <div class="w-11 h-11 rounded-full bg-gradient-to-br flex items-center justify-center text-xs shadow-md"
                                    :class="disc.avatar_bg + ' ' + disc.avatar_ring"
                                    x-text="disc.avatar_text">
                                </div>
                                <span x-show="disc.unread_count > 0"
                                    class="absolute -top-0.5 -right-0.5 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-[#0F1424]"></span>
                            </div>

                            {{-- Résumé de la discussion --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <h4 class="text-xs font-extrabold truncate group-hover:text-amber-300 transition"
                                        :class="disc.unread_count > 0 ? 'text-white' : 'text-slate-100'"
                                        x-text="disc.title">
                                    </h4>
                                    <span class="text-[10px] whitespace-nowrap"
                                        :class="disc.unread_count > 0 ? 'text-emerald-400 font-black' : 'text-slate-400'"
                                        x-text="disc.latest_message_time">
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-2 mt-0.5">
                                    <p class="text-[11px] truncate flex items-center gap-1"
                                        :class="disc.unread_count > 0 ? 'text-slate-200 font-semibold' : 'text-slate-400'">
                                        <template x-if="disc.latest_message_is_mine">
                                            <span class="text-[10px]"
                                                :class="disc.latest_message_is_read ? 'text-emerald-400' : 'text-slate-400'"
                                                x-text="disc.latest_message_is_read ? '✓✓' : '✓'"></span>
                                        </template>
                                        <span class="font-bold text-slate-300" x-text="disc.latest_message_sender + ':'"></span>
                                        <span class="truncate" x-text="disc.latest_message_text"></span>
                                    </p>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span x-show="disc.is_pinned" class="text-amber-400 text-[11px]" title="Canal épinglé">📌</span>
                                        <span x-show="disc.unread_count > 0"
                                            x-text="disc.unread_count"
                                            class="min-w-5 h-5 px-1.5 rounded-full bg-emerald-500 text-slate-950 font-black text-[10px] flex items-center justify-center shadow-xs">
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Si aucune discussion ne correspond au filtre --}}
                    <div x-show="filteredDiscussions.length === 0" class="p-6 text-center text-slate-400 space-y-2">
                        <div class="text-2xl">💬</div>
                        <p class="text-xs font-bold">Aucune discussion dans cette vue.</p>
                        @if ($isAdmin)
                            <button type="button" @click="newChatDrawerOpen = true"
                                class="text-xs text-amber-400 font-bold hover:underline">
                                ➕ Démarrer une nouvelle discussion
                            </button>
                        @endif
                    </div>

                    {{-- Résultats de l'annuaire complet des parents lors d'une recherche --}}
                    @if ($isAdmin)
                        <div x-show="searchQuery.trim().length > 1 && directorySearchMatches.length > 0"
                            class="p-2.5 bg-[#12182B] border-t border-purple-900/40">
                            <div class="px-2 py-1 text-[10px] font-black text-amber-400 uppercase tracking-wider">
                                Autres parents dans l'annuaire
                            </div>
                            <template x-for="g in directorySearchMatches" :key="'dir-' + g.id">
                                <button type="button" @click="startChatWithGuardian(g)"
                                    class="w-full p-2 rounded-xl hover:bg-[#1B243D] flex items-center justify-between text-left text-xs transition group">
                                    <div class="min-w-0 pr-2">
                                        <div class="font-bold text-white group-hover:text-amber-300 truncate" x-text="g.title"></div>
                                        <div class="text-[10px] text-slate-400 truncate" x-text="g.subtitle"></div>
                                    </div>
                                    <span class="text-amber-400 text-xs font-black shrink-0">💬 Ouvrir</span>
                                </button>
                            </template>
                        </div>
                    @endif
                </div>
            </div>

            {{-- ────────────────────────────────────────────────────────────── --}}
            {{-- ── 2. COLONNE CENTRALE : FIL DE DISCUSSION WHATSAPP WEB ────── --}}
            {{-- ────────────────────────────────────────────────────────────── --}}
            <div class="flex-1 flex flex-col bg-[#090C15] relative min-w-0 self-stretch min-h-0 overflow-hidden"
                :class="showMobileChat ? 'flex' : 'hidden md:flex'">

                <template x-if="activeDiscussion">
                    <div class="flex-1 flex flex-col min-h-0 h-full overflow-hidden">

                        {{-- ── A. EN-TÊTE DU CHAT ACTIF ── --}}
                        <div class="px-4 py-2.5 bg-[#13192B] border-b border-purple-950/60 flex items-center justify-between gap-2 z-10 shrink-0">
                            <div class="flex items-center gap-3 min-w-0 cursor-pointer"
                                @click="if (activeDiscussion.type === 'direct') contactDrawerOpen = !contactDrawerOpen">
                                {{-- Retour mobile --}}
                                <button type="button" @click.stop="showMobileChat = false"
                                    class="md:hidden p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 text-sm">
                                    ←
                                </button>

                                <div class="w-10 h-10 rounded-full bg-gradient-to-br flex items-center justify-center text-xs font-black shadow-md shrink-0"
                                    :class="activeDiscussion.avatar_bg + ' ' + activeDiscussion.avatar_ring"
                                    x-text="activeDiscussion.avatar_text">
                                </div>

                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="text-sm font-black text-white truncate" x-text="activeDiscussion.title"></h3>
                                        <span x-show="activeDiscussion.is_pinned" class="text-xs text-amber-400" title="Canal officiel épinglé">📌</span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 truncate">
                                        <span x-text="activeDiscussion.subtitle"></span>
                                        <template x-if="activeDiscussion.phone">
                                            <span class="text-amber-400/90 font-mono ml-1" x-text="'• ' + activeDiscussion.phone"></span>
                                        </template>
                                    </p>
                                </div>
                            </div>

                            {{-- Actions d'en-tête style WhatsApp Web (Recherche dans le chat, Infos contact, Annonce) --}}
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button"
                                    @click="chatSearchOpen = !chatSearchOpen; if (!chatSearchOpen) chatSearchQuery = ''"
                                    :class="chatSearchOpen ? 'bg-amber-400/20 text-amber-300' : 'text-slate-300 hover:bg-slate-800'"
                                    title="Rechercher dans cette conversation"
                                    class="w-8 h-8 rounded-full flex items-center justify-center transition text-xs">
                                    🔍
                                </button>

                                <template x-if="activeDiscussion.type === 'direct'">
                                    <button type="button"
                                        @click="contactDrawerOpen = !contactDrawerOpen"
                                        :class="contactDrawerOpen ? 'bg-amber-400/20 text-amber-300' : 'text-slate-300 hover:bg-slate-800'"
                                        title="Infos du parent & élèves"
                                        class="w-8 h-8 rounded-full flex items-center justify-center transition text-xs">
                                        ℹ️
                                    </button>
                                </template>

                                <button type="button"
                                    @click="openModal(activeDiscussion.type === 'broadcast' ? 'broadcast' : 'direct', activeDiscussion.guardian_id || '', activeDiscussion.default_subject || '')"
                                    title="Composer avec objet personnalisé"
                                    class="px-2.5 py-1.5 rounded-xl bg-[#1D253D] hover:bg-purple-900/60 text-amber-300 text-xs font-bold flex items-center gap-1 transition">
                                    <span>✍️</span>
                                    <span class="hidden sm:inline">Complet</span>
                                </button>

                                @if ($isAdmin)
                                    <button type="button" @click="openModal('broadcast')"
                                        title="Diffuser une annonce ciblée"
                                        class="hidden lg:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-950 hover:bg-purple-900 text-amber-400 border border-amber-400/30 text-xs font-bold transition">
                                        <span>📢</span>
                                        <span>Annonce</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- ── B. BARRE DE RECHERCHE INTERNE AU CHAT (dépliable) ── --}}
                        <div x-show="chatSearchOpen" x-cloak
                            class="px-4 py-2 bg-[#161D31] border-b border-purple-950/60 flex items-center gap-2">
                            <span class="text-xs text-amber-400">🔍</span>
                            <input type="text" x-model="chatSearchQuery"
                                placeholder="Rechercher un mot ou une date dans cette discussion..."
                                class="flex-1 bg-[#0E1322] border border-slate-700/70 rounded-xl px-3 py-1.5 text-xs text-white placeholder-slate-400 focus:ring-1 focus:ring-amber-400">
                            <button type="button" @click="chatSearchQuery = ''; chatSearchOpen = false"
                                class="text-xs text-slate-400 hover:text-white px-2">Fermer</button>
                        </div>

                        {{-- ── C. ZONE DE DÉFILEMENT DES MESSAGES (AVEC SÉPARATEURS DE DATE WHATSAPP) ── --}}
                        <div x-ref="chatContainer"
                            class="flex-1 min-h-0 overflow-y-auto scrollbar-thin p-4 sm:p-5 space-y-3 bg-radial from-[#140C28] via-[#0B0F1C] to-[#070912]">

                            {{-- Bandeau de sécurité type chiffrement de bout en bout WhatsApp --}}
                            <div class="flex justify-center mb-2">
                                <div class="px-3.5 py-1.5 rounded-xl bg-[#151C2E]/90 border border-amber-400/20 text-amber-200/90 text-[10px] font-semibold text-center max-w-md shadow-xs"
                                    x-text="activeDiscussion?.contact_role === 'teacher' || activeDiscussion?.contact_role === 'school'
                                        ? '🔒 Canal interne confidentiel entre le corps enseignant et l\'administration du CSP Les Rois du Sahel.'
                                        : (activeDiscussion?.type === 'broadcast'
                                            ? '📢 Canal officiel des communiqués et annonces de la Direction du CSP Les Rois du Sahel.'
                                            : '🔒 Les échanges de ce canal sont strictement confidentiels entre l\'administration du CSP Les Rois du Sahel et le parent concerné.')">
                                </div>
                            </div>

                            {{-- Indicateur de chargement rapide à la demande --}}
                            <template x-if="isLoadingChat">
                                <div class="py-12 flex flex-col items-center justify-center text-center text-amber-400 space-y-2">
                                    <div class="animate-spin text-2xl">⏳</div>
                                    <p class="text-xs text-slate-300 font-semibold">Chargement des messages...</p>
                                </div>
                            </template>

                            {{-- État vide si nouvelle conversation --}}
                            <template x-if="!isLoadingChat && activeMessages.length === 0">
                                <div class="py-12 flex flex-col items-center justify-center text-center text-slate-400 space-y-2">
                                    <div class="w-14 h-14 rounded-full bg-purple-950/80 text-amber-400 flex items-center justify-center text-2xl border border-purple-800/40">
                                        👋
                                    </div>
                                    <h4 class="text-sm font-bold text-white" x-text="'Début de la discussion avec ' + activeDiscussion.title"></h4>
                                    <p class="text-xs max-w-xs text-slate-400">
                                        Écrivez votre message dans la barre ci-dessous et appuyez sur Entrée pour l'envoyer instantanément.
                                    </p>
                                </div>
                            </template>

                            {{-- Boucle des messages --}}
                            <template x-for="(msg, index) in activeMessages" :key="msg.id">
                                <div class="space-y-2">
                                    {{-- Séparateur de jour (Aujourd'hui / Hier / Date) comme sur WhatsApp Web --}}
                                    <template x-if="index === 0 || activeMessages[index - 1].date_key !== msg.date_key">
                                        <div class="flex justify-center my-3">
                                            <span class="px-3 py-1 rounded-lg bg-[#182136] border border-slate-700/60 text-slate-300 text-[10px] font-bold uppercase tracking-wider shadow-xs"
                                                x-text="msg.date_label"></span>
                                        </div>
                                    </template>

                                    {{-- Ligne de la bulle --}}
                                    <div class="flex flex-col group" :class="msg.is_mine ? 'items-end' : 'items-start'">
                                        <div class="max-w-[86%] sm:max-w-lg rounded-2xl px-4 py-3 shadow-md text-xs space-y-1.5 relative transition"
                                            :class="msg.is_mine
                                                ? 'bg-gradient-to-br from-[#31165A] via-[#261147] to-[#1C0C36] text-slate-100 border border-purple-500/30 rounded-tr-xs'
                                                : 'bg-[#1A2337] text-slate-100 border border-slate-700/60 rounded-tl-xs'">

                                            {{-- En-tête de la bulle (Expéditeur + Badge Catégorie) --}}
                                            <div class="flex items-center justify-between gap-3 border-b pb-1"
                                                :class="msg.is_mine ? 'border-purple-700/40' : 'border-slate-700/50'">
                                                <span class="font-black text-[11px] flex items-center gap-1"
                                                    :class="msg.is_mine ? 'text-amber-300' : 'text-amber-400'">
                                                    <span x-text="msg.is_broadcast ? '📢' : (msg.sender_role === 'teacher' ? '👨‍🏫' : (msg.is_from_school ? '🏛️' : '👨‍👩‍👧'))"></span>
                                                    <span x-text="msg.sender_name"></span>
                                                </span>

                                                <div class="flex items-center gap-1.5">
                                                    <template x-if="msg.student_name && !msg.is_broadcast">
                                                        <span class="px-1.5 py-0.5 rounded bg-indigo-950/80 text-indigo-200 text-[9px] font-semibold"
                                                            x-text="'🎓 ' + msg.student_name"></span>
                                                    </template>
                                                    <span class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider"
                                                        :class="{
                                                            'bg-rose-950/90 text-rose-300 border border-rose-500/30': msg.category === 'ABSENCE' || msg.category === 'RETARD',
                                                            'bg-emerald-950/90 text-emerald-300 border border-emerald-500/30': msg.category === 'BULLETIN' || msg.category === 'SCOLARITE',
                                                            'bg-amber-400/20 text-amber-300 border border-amber-400/30': msg.category === 'ANNONCE' || msg.category === 'CONVOCATION' || msg.category === 'REUNION',
                                                            'bg-purple-950 text-purple-200': !['ABSENCE','RETARD','BULLETIN','SCOLARITE','ANNONCE','CONVOCATION','REUNION'].includes(msg.category)
                                                        }"
                                                        x-text="msg.category">
                                                    </span>
                                                </div>
                                            </div>

                                            {{-- Objet du message --}}
                                            <template x-if="msg.subject && msg.subject !== 'Message direct'">
                                                <div class="font-extrabold text-white text-xs pt-0.5" x-text="msg.subject"></div>
                                            </template>

                                            {{-- Corps du message --}}
                                            <div class="text-slate-100 leading-relaxed whitespace-pre-line text-xs font-normal"
                                                x-text="msg.body"></div>

                                            {{-- Pied de bulle : Statistiques de diffusion + Heure + Double coche WhatsApp --}}
                                            <div class="flex items-center justify-between gap-3 pt-1 text-[10px] text-slate-400">
                                                <div>
                                                    <template x-if="msg.is_broadcast && msg.recipients_count">
                                                        <span class="text-[10px] text-amber-300/90 font-semibold"
                                                            x-text="'📢 Diffusé à ' + msg.recipients_count + ' parent(s) • ' + (msg.read_count || 0) + ' lu(s)'"></span>
                                                    </template>
                                                </div>

                                                <div class="flex items-center gap-1.5 ml-auto">
                                                    <button type="button"
                                                        @click="setReply(msg)"
                                                        class="opacity-0 group-hover:opacity-100 text-amber-300 hover:underline font-bold mr-1 transition">
                                                        ↩ Répondre
                                                    </button>
                                                    <span x-text="msg.time"></span>
                                                    <template x-if="msg.is_mine">
                                                        <span class="font-black text-[11px]"
                                                            :class="msg.is_read ? 'text-emerald-400' : 'text-slate-400'"
                                                            :title="msg.is_read ? 'Lu par le destinataire' : 'Envoyé'"
                                                            x-text="msg.is_read ? '✓✓' : '✓'"></span>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- ── D. APERÇU DE CITATION "RÉPONDRE À" (AU-DESSUS DE LA BARRE DE SAISIE COMME SUR WHATSAPP) ── --}}
                        <div x-show="replyingTo" x-cloak
                            class="px-4 py-2 bg-[#182036] border-t border-purple-900/60 flex items-center justify-between gap-3">
                            <div class="flex-1 min-w-0 border-l-4 border-amber-400 pl-3 py-0.5 bg-[#101626] rounded-r-xl">
                                <div class="text-[10px] font-black text-amber-400" x-text="'Réponse à ' + (replyingTo?.sender_name || '')"></div>
                                <div class="text-[11px] text-slate-300 truncate" x-text="replyingTo?.body || ''"></div>
                            </div>
                            <button type="button" @click="replyingTo = null"
                                class="w-7 h-7 rounded-full hover:bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center text-xs">
                                ✕
                            </button>
                        </div>

                        {{-- ── E. SÉLECTEUR D'EMOJIS RAPIDE WHATSAPP ── --}}
                        <div x-show="emojiPickerOpen" x-cloak @click.outside="emojiPickerOpen = false"
                            class="px-4 py-2 bg-[#161E33] border-t border-purple-900/50 flex items-center gap-2 overflow-x-auto scrollbar-thin">
                            <template x-for="emoji in ['👍', '🙏', '✅', '👋', '👏', '📚', '🎓', '📅', '⚠️', '💳', '🤝', '❤️']" :key="emoji">
                                <button type="button"
                                    @click="quickBody += emoji; emojiPickerOpen = false; $refs.quickInput?.focus()"
                                    class="w-8 h-8 rounded-lg hover:bg-white/10 flex items-center justify-center text-base transition"
                                    x-text="emoji">
                                </button>
                            </template>
                        </div>

                        {{-- ── F. BARRE INFÉRIEURE DE SAISIE INSTANTANÉE (STYLE WHATSAPP WEB) ── --}}
                        <div class="px-3.5 py-2.5 bg-[#13192B] border-t border-purple-950/60 shrink-0">
                            {{-- Si un non-admin est sur le canal d'annonces officielles : bandeau style chaîne WhatsApp --}}
                            <template x-if="!isAdmin && activeDiscussion.type === 'broadcast'">
                                <div class="py-1.5 px-3 rounded-xl bg-[#1A2238] text-center flex items-center justify-between gap-2 text-xs text-slate-300">
                                    <span>📢 Canal d'annonces officielles de la Direction.</span>
                                    <button type="button"
                                        @click="const dirChat = discussions.find(d => d.type === 'direct'); if (dirChat) selectDiscussion(dirChat.id); else openModal('direct');"
                                        class="px-3 py-1 rounded-lg bg-amber-400 text-purple-950 font-black text-[11px] hover:bg-amber-300 transition">
                                        💬 Écrire à la Direction
                                    </button>
                                </div>
                            </template>

                            {{-- Zone de saisie active (Discussion directe ou Admin sur canal officiel) --}}
                            <template x-if="isAdmin || activeDiscussion.type === 'direct'">
                                <form @submit.prevent="sendQuickMessage()" class="flex items-center gap-2">
                                    {{-- Bouton Emoji --}}
                                    <button type="button" @click="emojiPickerOpen = !emojiPickerOpen"
                                        title="Insérer un emoji"
                                        class="w-9 h-9 rounded-full text-slate-400 hover:text-amber-400 hover:bg-slate-800/80 flex items-center justify-center transition text-base shrink-0">
                                        😀
                                    </button>

                                    {{-- Sélecteur compact de catégorie (Admin uniquement) --}}
                                    @if ($isAdmin)
                                        <div class="relative shrink-0" x-data="{ openCat: false }" @click.outside="openCat = false">
                                            <button type="button" @click="openCat = !openCat"
                                                title="Catégorie du message"
                                                class="px-2.5 py-2 rounded-xl bg-[#1B233A] border border-slate-700 text-amber-300 text-[11px] font-bold flex items-center gap-1.5 hover:bg-[#232c49] transition">
                                                <span x-text="{
                                                    'MESSAGE': '💬',
                                                    'CONVOCATION': '📑',
                                                    'SCOLARITE': '💳',
                                                    'ABSENCE': '⚠️',
                                                    'ANNONCE': '📢'
                                                }[quickCategory] || '💬'"></span>
                                                <span class="hidden md:inline" x-text="{
                                                    'MESSAGE': 'Message',
                                                    'CONVOCATION': 'Convocation',
                                                    'SCOLARITE': 'Scolarité',
                                                    'ABSENCE': 'Assiduité',
                                                    'ANNONCE': 'Annonce'
                                                }[quickCategory] || 'Message'"></span>
                                                <span class="text-[9px] text-slate-400">▼</span>
                                            </button>

                                            {{-- Menu déroulant compact au-dessus --}}
                                            <div x-show="openCat" x-cloak
                                                class="absolute bottom-full left-0 mb-2 w-44 rounded-2xl bg-[#141A2D] border border-purple-800/60 shadow-2xl py-1 z-30 divide-y divide-slate-800/50">
                                                <template x-for="cat in [
                                                    { id: 'MESSAGE', icon: '💬', label: 'Message direct' },
                                                    { id: 'CONVOCATION', icon: '📑', label: 'Convocation' },
                                                    { id: 'SCOLARITE', icon: '💳', label: 'Scolarité' },
                                                    { id: 'ABSENCE', icon: '⚠️', label: 'Assiduité' },
                                                    { id: 'ANNONCE', icon: '📢', label: 'Annonce' }
                                                ]" :key="cat.id">
                                                    <button type="button"
                                                        @click="selectQuickCategory(cat.id); openCat = false"
                                                        :class="quickCategory === cat.id ? 'bg-amber-400/20 text-amber-300 font-black' : 'text-slate-200 hover:bg-slate-800'"
                                                        class="w-full px-3 py-2 text-left text-xs flex items-center gap-2 transition">
                                                        <span x-text="cat.icon"></span>
                                                        <span x-text="cat.label"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    @endif

                                    {{-- Champ texte élargi style WhatsApp Web (Entrée pour envoyer) --}}
                                    <input type="text" x-model="quickBody" x-ref="quickInput" required
                                        :disabled="isSending"
                                        :placeholder="activeDiscussion.type === 'broadcast'
                                            ? 'Diffuser un communiqué officiel à tous les parents (Entrée pour envoyer)...'
                                            : 'Tapez un message à ' + activeDiscussion.title + ' (Entrée pour envoyer)...'"
                                        class="flex-1 min-w-0 bg-[#1C243A] border border-slate-700/60 text-slate-100 placeholder-slate-400 text-xs sm:text-sm rounded-2xl px-4 py-2.5 focus:ring-1 focus:ring-amber-400 focus:bg-[#202944] transition">

                                    {{-- Bouton d'envoi instantané --}}
                                    <button type="submit" :disabled="isSending || !quickBody.trim()"
                                        title="Envoyer (Entrée)"
                                        class="w-10 h-10 rounded-full bg-amber-400 hover:bg-amber-300 disabled:opacity-40 text-purple-950 font-black flex items-center justify-center shadow-lg shadow-amber-400/20 active:scale-95 transition-transform shrink-0 text-base">
                                        <span x-show="!isSending">➤</span>
                                        <span x-show="isSending" class="animate-spin text-xs">⏳</span>
                                    </button>
                                </form>
                            </template>
                        </div>

                    </div>
                </template>

            </div>

            {{-- ────────────────────────────────────────────────────────────── --}}
            {{-- ── 3. PANNEAU LATÉRAL DROIT : INFOS DU CONTACT (WHATSAPP WEB) --}}
            {{-- ────────────────────────────────────────────────────────────── --}}
            <div x-show="contactDrawerOpen && activeDiscussion && activeDiscussion.type === 'direct'" x-cloak
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="w-full sm:w-[300px] lg:w-[320px] shrink-0 bg-[#0F1424] border-l border-purple-950/70 flex flex-col z-20">

                <div class="px-4 py-3 bg-[#141A2D] border-b border-purple-950/60 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <button type="button" @click="contactDrawerOpen = false"
                            class="w-7 h-7 rounded-full hover:bg-slate-800 text-slate-400 hover:text-white flex items-center justify-center text-xs">
                            ✕
                        </button>
                        <h4 class="text-xs font-black text-white uppercase tracking-wider">Infos du contact</h4>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto scrollbar-thin p-4 space-y-4">
                    {{-- Carte profil du parent --}}
                    <div class="flex flex-col items-center text-center p-4 rounded-2xl bg-[#151C30] border border-slate-800/80 space-y-2">
                        <div class="w-16 h-16 rounded-full bg-gradient-to-br from-purple-950 to-indigo-950 text-amber-300 ring-2 ring-amber-400/50 flex items-center justify-center text-xl font-black shadow-lg"
                            x-text="activeDiscussion?.avatar_text"></div>
                        <h5 class="text-sm font-black text-white" x-text="activeDiscussion?.title"></h5>
                        <span class="px-2.5 py-0.5 rounded-full bg-purple-950 text-amber-300 text-[10px] font-bold"
                            x-text="activeDiscussion?.relationship || 'Parent / Tuteur'"></span>
                    </div>

                    {{-- Coordonnées --}}
                    <div class="p-3.5 rounded-2xl bg-[#151C30] border border-slate-800/80 space-y-2.5 text-xs">
                        <div class="text-[10px] font-black text-amber-400 uppercase tracking-wider">Coordonnées</div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">📞 Téléphone</span>
                            <span class="font-mono font-bold text-white" x-text="activeDiscussion?.phone || 'Non renseigné'"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400">✉️ Email</span>
                            <span class="font-semibold text-slate-200 truncate max-w-[160px]" x-text="activeDiscussion?.email || 'Non renseigné'"></span>
                        </div>
                    </div>

                    {{-- Enfants inscrits rattachés à ce parent --}}
                    <div x-show="activeDiscussion?.contact_role !== 'teacher' && (activeDiscussion?.students_list || []).length > 0"
                        class="p-3.5 rounded-2xl bg-[#151C30] border border-slate-800/80 space-y-2.5">
                        <div class="text-[10px] font-black text-amber-400 uppercase tracking-wider">
                            Élève(s) rattaché(s) au foyer
                        </div>
                        <div class="space-y-2">
                            <template x-for="st in (activeDiscussion?.students_list || [])" :key="st.id">
                                <div class="p-2.5 rounded-xl bg-[#0F1424] border border-slate-800 flex items-center justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-white truncate" x-text="st.name"></div>
                                        <div class="text-[10px] text-amber-300 font-semibold" x-text="st.class_name + ' • ' + st.matricule"></div>
                                    </div>
                                    <span class="text-base">🎓</span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- ── 4. BOÎTE MODALE (ANNONCE CIBLÉE OU MESSAGE AVEC OBJET) ──────── --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title"
            role="dialog" aria-modal="true" style="display: none;">

            <div x-show="isModalOpen" x-transition.opacity @click="closeModal()"
                class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                <div x-show="isModalOpen" @click.stop
                    class="relative transform overflow-hidden rounded-3xl bg-[#0F1424] text-left shadow-2xl transition-all w-full max-w-2xl border border-purple-800/60 text-slate-100">

                    <div
                        class="px-6 py-4 bg-gradient-to-r from-purple-950 via-purple-900 to-indigo-950 text-white flex items-center justify-between border-b border-purple-800/40">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-2xl bg-amber-400/20 ring-1 ring-amber-400/40 text-amber-300 flex items-center justify-center text-xl shrink-0">
                                💬
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-white" id="modal-title">
                                    Nouveau Message / Diffusion Officielle
                                </h3>
                                <p class="text-[11px] text-purple-200/80">
                                    Envoi instantané Web & Application Mobile
                                </p>
                            </div>
                        </div>

                        <button type="button" @click="closeModal()"
                            class="p-2 rounded-xl text-purple-200 hover:text-white hover:bg-white/10 transition">
                            ✕
                        </button>
                    </div>

                    @if ($isAdmin)
                        <div class="px-6 pt-3 bg-[#141A2D] border-b border-purple-950/60 flex gap-2">
                            <button type="button" @click="modalTab = 'direct'"
                                :class="modalTab === 'direct'
                                    ? 'bg-[#0F1424] text-amber-400 border-b-2 border-amber-400 font-black'
                                    : 'text-slate-400 hover:text-white font-bold'"
                                class="py-2 px-4 rounded-t-xl text-xs transition flex items-center gap-2">
                                <span>✉️</span> Message Individuel
                            </button>
                            <button type="button" @click="modalTab = 'broadcast'"
                                :class="modalTab === 'broadcast'
                                    ? 'bg-[#0F1424] text-amber-400 border-b-2 border-amber-400 font-black'
                                    : 'text-slate-400 hover:text-white font-bold'"
                                class="py-2 px-4 rounded-t-xl text-xs transition flex items-center gap-2">
                                <span>📢</span> Diffuser une Annonce Ciblée
                            </button>
                        </div>
                    @endif

                    <div class="p-6">
                        {{-- 1. MESSAGE DIRECT --}}
                        <div x-show="modalTab === 'direct'" class="space-y-4">
                            <form method="POST" action="{{ route('messages.store') }}" class="space-y-4">
                                @csrf

                                @if ($isAdmin)
                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                            Parent / Tuteur destinataire <span class="text-rose-400">*</span>
                                        </label>
                                        <select name="guardian_id" x-model="modalParentId" required
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                            <option value="">-- Sélectionner le parent destinataire --</option>
                                            @foreach ($guardians as $g)
                                                <option value="{{ $g->id }}">
                                                    {{ $g->first_name }} {{ $g->last_name }} (Élève(s) :
                                                    {{ $g->students->pluck('first_name')->join(', ') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">Catégorie</label>
                                        <select name="category" x-model="modalDirectCategory"
                                            @change="applyDirectModalTemplate($event.target.value)"
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                            <option value="MESSAGE">💬 Message direct / Cahier de liaison</option>
                                            <option value="CONVOCATION">📑 Convocation / Rendez-vous</option>
                                            <option value="SCOLARITE">💳 Scolarité / Rappel administratif</option>
                                            <option value="ABSENCE">⚠️ Assiduité / Absence & Retard</option>
                                            <option value="BULLETIN">📄 Bulletin & Notes</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                            Objet du message <span class="text-rose-400">*</span>
                                        </label>
                                        <input type="text" name="subject" x-model="modalSubject" required
                                            placeholder="Ex: Convocation pour suivi pédagogique"
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                        Message <span class="text-rose-400">*</span>
                                    </label>
                                    <textarea name="body" x-model="modalDirectBody" rows="4" required placeholder="Rédigez votre message..."
                                        class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-amber-400"></textarea>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-2">
                                    <button type="button" @click="closeModal()"
                                        class="px-4 py-2 rounded-xl text-slate-300 hover:text-white font-bold text-xs">
                                        Annuler
                                    </button>
                                    <button type="submit"
                                        class="px-6 py-2.5 rounded-2xl bg-amber-400 hover:bg-amber-300 text-purple-950 font-black text-xs uppercase tracking-wider shadow-md transition">
                                        ➤ Envoyer le message
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- 2. ANNONCE CIBLÉE --}}
                        @if ($isAdmin)
                            <div x-show="modalTab === 'broadcast'" class="space-y-4" style="display: none;">
                                <form method="POST" action="{{ route('messages.broadcast') }}" class="space-y-4">
                                    @csrf

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                                Cible de diffusion <span class="text-rose-400">*</span>
                                            </label>
                                            <select name="target" required
                                                class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                                <option value="all">📢 Toute l'école (Tous les parents)</option>
                                                <option value="maternelle">🧸 Cycle Maternelle uniquement</option>
                                                <option value="primaire">📚 Cycle Primaire uniquement</option>
                                                <option value="college">🎓 Cycle Collège uniquement</option>
                                                <option value="lycee">🏛️ Cycle Lycée uniquement</option>
                                                <option value="class">🏫 Une classe spécifique</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                                Classe spécifique (si choisie)
                                            </label>
                                            <select name="class_id"
                                                class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                                <option value="">-- Toutes les classes du filtre --</option>
                                                @foreach ($classes as $c)
                                                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-extrabold text-slate-300 mb-1">Catégorie</label>
                                            <select name="category" x-model="modalBroadcastCategory"
                                                @change="applyBroadcastModalTemplate($event.target.value)"
                                                class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                                <option value="ANNONCE">📢 Annonce générale</option>
                                                <option value="REUNION">👥 Réunion de parents</option>
                                                <option value="EXAMEN">📝 Examens & Compositions</option>
                                                <option value="SCOLARITE">💳 Échéance Scolarité</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                                Titre / Objet officiel <span class="text-rose-400">*</span>
                                            </label>
                                            <input type="text" name="title" x-model="modalBroadcastTitle" required
                                                placeholder="Ex: Réunion générale des parents d'élèves"
                                                class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                            Contenu du communiqué <span class="text-rose-400">*</span>
                                        </label>
                                        <textarea name="content" x-model="modalBroadcastContent" rows="4" required placeholder="Rédigez le texte du communiqué..."
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-amber-400"></textarea>
                                    </div>

                                    <div class="flex items-center justify-end gap-3 pt-2">
                                        <button type="button" @click="closeModal()"
                                            class="px-4 py-2 rounded-xl text-slate-300 hover:text-white font-bold text-xs">
                                            Annuler
                                        </button>
                                        <button type="submit"
                                            class="px-6 py-2.5 rounded-2xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-purple-950 font-black text-xs uppercase tracking-wider shadow-md transition">
                                            📢 Diffuser l'annonce
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </div>

    <script>
        function whatsappWebApp(config) {
            return {
                discussions: config.discussions || [],
                directory: config.directory || [],
                activeId: config.initialActiveId || 'broadcast',
                isAdmin: config.isAdmin,
                filterMode: 'all',
                searchQuery: '',
                chatSearchOpen: false,
                chatSearchQuery: '',
                contactDrawerOpen: false,
                newChatDrawerOpen: false,
                newChatSearch: '',
                emojiPickerOpen: false,
                replyingTo: null,
                quickBody: '',
                quickCategory: 'MESSAGE',
                lastAutoTemplate: '',
                isSending: false,
                isLoadingChat: false,
                toastMessage: '',
                showMobileChat: false,

                initApp() {
                    // Sur mobile : toujours afficher d'abord la liste des discussions
                    if (window.innerWidth < 768) {
                        this.showMobileChat = false;
                    }

                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (this.activeId && (window.innerWidth >= 768 || this.showMobileChat)) {
                            this.markConversationAsRead(this.activeId);
                        }
                    });
                },

                get activeDiscussion() {
                    return this.discussions.find(d => d.id === this.activeId) || this.discussions[0] || null;
                },

                get activeMessages() {
                    const msgs = this.activeDiscussion?.messages || [];
                    if (!this.chatSearchQuery.trim()) {
                        return msgs;
                    }
                    const q = this.chatSearchQuery.toLowerCase();
                    return msgs.filter(m =>
                        (m.body && m.body.toLowerCase().includes(q)) ||
                        (m.subject && m.subject.toLowerCase().includes(q)) ||
                        (m.sender_name && m.sender_name.toLowerCase().includes(q)) ||
                        (m.date_label && m.date_label.toLowerCase().includes(q))
                    );
                },

                get totalUnread() {
                    return this.discussions.reduce((sum, d) => sum + (Number(d.unread_count) || 0), 0);
                },

                get filteredDiscussions() {
                    const q = this.searchQuery.trim().toLowerCase();
                    return this.discussions.filter(d => {
                        if (this.filterMode === 'unread' && (d.unread_count || 0) <= 0) return false;
                        if (this.filterMode === 'broadcast' && d.type !== 'broadcast') return false;
                        if (this.filterMode === 'parent' && (d.type !== 'direct' || d.contact_role === 'teacher')) return false;
                        if (this.filterMode === 'teacher' && (d.type !== 'direct' || d.contact_role !== 'teacher')) return false;
                        if (!q) return true;
                        return (d.title && d.title.toLowerCase().includes(q)) ||
                            (d.subtitle && d.subtitle.toLowerCase().includes(q)) ||
                            (d.latest_message_text && d.latest_message_text.toLowerCase().includes(q));
                    });
                },

                get filteredDirectory() {
                    const q = this.newChatSearch.trim().toLowerCase();
                    if (!q) return this.directory;
                    return this.directory.filter(g =>
                        (g.title && g.title.toLowerCase().includes(q)) ||
                        (g.subtitle && g.subtitle.toLowerCase().includes(q)) ||
                        (g.phone && g.phone.toLowerCase().includes(q))
                    );
                },

                get directorySearchMatches() {
                    const q = this.searchQuery.trim().toLowerCase();
                    if (q.length < 2) return [];
                    const existingIds = new Set(this.discussions.map(d => d.id));
                    return this.directory.filter(g =>
                        !existingIds.has(g.discussion_id) &&
                        ((g.title && g.title.toLowerCase().includes(q)) ||
                         (g.subtitle && g.subtitle.toLowerCase().includes(q)))
                    ).slice(0, 8);
                },

                async selectDiscussion(id) {
                    this.activeId = id;
                    this.showMobileChat = true;
                    this.replyingTo = null;
                    this.chatSearchOpen = false;
                    this.chatSearchQuery = '';

                    // Mettre à jour l'URL sans recharger la page
                    const url = new URL(window.location.href);
                    url.searchParams.set('conversation', id);
                    window.history.replaceState({}, '', url);

                    const disc = this.discussions.find(d => d.id === id);
                    if (disc && !disc.messages_loaded) {
                        await this.loadConversationMessages(id);
                    }

                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (window.innerWidth >= 768) {
                            this.$refs.quickInput?.focus();
                        }
                    });

                    this.markConversationAsRead(id);
                },

                async loadConversationMessages(conversationId) {
                    const disc = this.discussions.find(d => d.id === conversationId);
                    if (!disc) return;

                    this.isLoadingChat = true;
                    try {
                        const res = await fetch(config.baseUrl + '?load_conversation=' + encodeURIComponent(conversationId), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (data && data.success && Array.isArray(data.messages)) {
                                disc.messages = data.messages;
                                disc.messages_loaded = true;
                            }
                        }
                    } catch (e) {
                        console.error('Erreur chargement conversation:', e);
                    } finally {
                        this.isLoadingChat = false;
                    }
                },

                startChatWithGuardian(g) {
                    let existing = this.discussions.find(d => d.id === g.discussion_id);
                    if (!existing) {
                        existing = {
                            id: g.discussion_id,
                            type: 'direct',
                            contact_role: g.contact_role || 'parent',
                            title: g.title,
                            subtitle: g.subtitle,
                            phone: g.phone,
                            email: g.email,
                            relationship: g.relationship,
                            students_list: g.students_list || [],
                            avatar_text: g.avatar_text,
                            avatar_bg: g.contact_role === 'teacher' ? 'from-amber-500 to-amber-600 text-purple-950 font-black' : 'from-purple-950 to-indigo-950 text-amber-300 font-black',
                            avatar_ring: g.contact_role === 'teacher' ? 'ring-2 ring-amber-400/50' : 'ring-2 ring-purple-600/40',
                            latest_message_text: 'Nouvelle discussion...',
                            latest_message_sender: 'Nouveau',
                            latest_message_time: 'Maintenant',
                            latest_message_timestamp: Math.floor(Date.now() / 1000),
                            latest_message_is_mine: false,
                            latest_message_is_read: false,
                            unread_count: 0,
                            is_pinned: false,
                            guardian_id: g.contact_role === 'teacher' ? null : g.id,
                            recipient_user_id: g.recipient_user_id || null,
                            student_id: g.student_id,
                            default_subject: 'Message direct',
                            messages_loaded: true,
                            messages: []
                        };
                        this.discussions.splice(1, 0, existing);
                    }
                    this.newChatDrawerOpen = false;
                    this.newChatSearch = '';
                    this.searchQuery = '';
                    this.selectDiscussion(g.discussion_id);
                },

                setReply(msg) {
                    this.replyingTo = msg;
                    this.$nextTick(() => this.$refs.quickInput?.focus());
                },

                selectQuickCategory(catId) {
                    this.quickCategory = catId;
                    const disc = this.activeDiscussion;
                    const isDirectParent = disc && disc.type === 'direct' && disc.contact_role !== 'teacher';
                    const parentName = isDirectParent ? disc.title : 'cher parent';
                    const studentName = isDirectParent && disc.students_list && disc.students_list.length > 0
                        ? disc.students_list.map(s => s.name).join(', ')
                        : null;
                    const studentRef = studentName ? `votre enfant ${studentName}` : 'votre enfant';

                    const templates = {
                        'MESSAGE': '',
                        'CONVOCATION': `Bonjour ${parentName}, vous êtes convoqué(e) à la Direction du CSP Les Rois du Sahel concernant ${studentRef} le [date] à [heure]. Merci de confirmer votre présence.`,
                        'SCOLARITE': `Bonjour ${parentName}, nous vous rappelons de bien vouloir régulariser les frais de scolarité de ${studentRef} auprès de la comptabilité du CSP Les Rois du Sahel. Merci de votre compréhension.`,
                        'ABSENCE': `Bonjour ${parentName}, nous vous informons que ${studentRef} a été signalé(e) absent(e) / en retard aujourd'hui. Merci de contacter la surveillance générale pour justification.`,
                        'ANNONCE': `Chers parents, la Direction du CSP Les Rois du Sahel vous informe que [objet de l'annonce]. Merci pour votre attention.`
                    };

                    const nextTemplate = templates[catId] ?? '';
                    if (catId === 'MESSAGE') {
                        if (this.quickBody === this.lastAutoTemplate) {
                            this.quickBody = '';
                        }
                    } else {
                        this.quickBody = nextTemplate;
                    }
                    this.lastAutoTemplate = nextTemplate;

                    this.$nextTick(() => {
                        if (this.$refs.quickInput) {
                            this.$refs.quickInput.focus();
                        }
                    });
                },

                async sendQuickMessage() {
                    const text = this.quickBody.trim();
                    if (!text || !this.activeDiscussion || this.isSending) return;

                    this.isSending = true;
                    const disc = this.activeDiscussion;
                    const subject = this.replyingTo
                        ? ('Re: ' + (this.replyingTo.subject || 'Message direct'))
                        : (disc.default_subject || 'Message direct');

                    const finalBody = this.replyingTo
                        ? `> « ${this.replyingTo.body.substring(0, 90)}${this.replyingTo.body.length > 90 ? '...' : ''} »\n\n${text}`
                        : text;

                    try {
                        const res = await fetch(config.storeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({
                                guardian_id: disc.guardian_id,
                                recipient_id: disc.recipient_user_id || null,
                                student_id: disc.student_id,
                                category: disc.type === 'broadcast' ? 'ANNONCE' : this.quickCategory,
                                subject: subject,
                                body: finalBody,
                                conversation: disc.id
                            })
                        });

                        const data = await res.json();
                        if (data && data.success && data.message) {
                            disc.messages.push(data.message);
                            disc.latest_message_text = data.message.body;
                            disc.latest_message_sender = 'Vous';
                            disc.latest_message_time = data.message.time;
                            disc.latest_message_timestamp = Math.floor(Date.now() / 1000);
                            disc.latest_message_is_mine = true;
                            disc.latest_message_is_read = false;

                            // Remonter la discussion en haut (juste après le canal épinglé)
                            if (disc.id !== 'broadcast') {
                                const idx = this.discussions.findIndex(d => d.id === disc.id);
                                if (idx > 1) {
                                    const [moved] = this.discussions.splice(idx, 1);
                                    this.discussions.splice(1, 0, moved);
                                }
                            }

                            this.quickBody = '';
                            this.replyingTo = null;
                            this.$nextTick(() => {
                                this.scrollToBottom();
                                this.$refs.quickInput?.focus();
                            });
                        }
                    } catch (e) {
                        console.error('Erreur envoi message WhatsApp:', e);
                    } finally {
                        this.isSending = false;
                    }
                },

                async markConversationAsRead(conversationId) {
                    const disc = this.discussions.find(d => d.id === conversationId);
                    if (!disc || (disc.unread_count || 0) <= 0) return;

                    disc.unread_count = 0;
                    (disc.messages || []).forEach(m => {
                        if (!m.is_mine) m.is_read = true;
                    });

                    try {
                        await fetch(config.readConvUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: JSON.stringify({ conversation: conversationId })
                        });
                    } catch (e) {
                        // Silencieux en arrière-plan
                    }
                },

                async pollMessages() {
                    if (this.isSending) return;
                    try {
                        const res = await fetch(config.pollUrl + '&conversation=' + encodeURIComponent(this.activeId), {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        if (data && data.success && Array.isArray(data.discussions)) {
                            const prevCount = this.activeDiscussion?.messages?.length || 0;
                            this.discussions = data.discussions;
                            const newCount = this.activeDiscussion?.messages?.length || 0;
                            if (newCount > prevCount) {
                                this.$nextTick(() => this.scrollToBottom());
                                this.markConversationAsRead(this.activeId);
                            }
                        }
                    } catch (e) {
                        // Ignorer les erreurs réseau temporaires
                    }
                },

                scrollToBottom() {
                    const el = this.$refs.chatContainer;
                    if (el) {
                        el.scrollTop = el.scrollHeight;
                    }
                },

                isModalOpen: false,
                modalTab: 'direct',
                modalParentId: '',
                modalSubject: '',
                modalDirectCategory: 'MESSAGE',
                modalDirectBody: '',
                modalBroadcastCategory: 'ANNONCE',
                modalBroadcastTitle: '',
                modalBroadcastContent: '',

                applyDirectModalTemplate(category) {
                    this.modalDirectCategory = category;
                    const parent = this.directory.find(g => String(g.id) === String(this.modalParentId));
                    const parentName = parent ? parent.title : 'cher parent';
                    const studentNames = parent && parent.students_list && parent.students_list.length > 0
                        ? parent.students_list.map(s => s.name).join(', ')
                        : null;
                    const studentRef = studentNames ? `votre enfant ${studentNames}` : 'votre enfant';

                    const templates = {
                        'MESSAGE': {
                            subject: '',
                            body: ''
                        },
                        'CONVOCATION': {
                            subject: 'Convocation à la Direction',
                            body: `Bonjour ${parentName}, vous êtes convoqué(e) à la Direction du CSP Les Rois du Sahel concernant ${studentRef} le [date] à [heure]. Merci de confirmer votre présence.`
                        },
                        'SCOLARITE': {
                            subject: 'Rappel des frais de scolarité',
                            body: `Bonjour ${parentName}, nous vous rappelons de bien vouloir régulariser les frais de scolarité de ${studentRef} auprès de la comptabilité du CSP Les Rois du Sahel. Merci de votre compréhension.`
                        },
                        'ABSENCE': {
                            subject: 'Signalement d\'absence / retard',
                            body: `Bonjour ${parentName}, nous vous informons que ${studentRef} a été signalé(e) absent(e) / en retard aujourd'hui. Merci de contacter la surveillance générale pour justification.`
                        },
                        'BULLETIN': {
                            subject: 'Disponibilité du bulletin scolaire',
                            body: `Bonjour ${parentName}, nous vous informons que le bulletin de notes de ${studentRef} est disponible. Vous pouvez le consulter sur l'application mobile ou le retirer auprès de la Direction.`
                        }
                    };

                    const tpl = templates[category];
                    if (tpl) {
                        this.modalSubject = tpl.subject;
                        this.modalDirectBody = tpl.body;
                    }
                },

                applyBroadcastModalTemplate(category) {
                    this.modalBroadcastCategory = category;
                    const templates = {
                        'ANNONCE': {
                            title: 'Communiqué officiel de la Direction',
                            content: `Chers parents, la Direction du CSP Les Rois du Sahel vous informe que [objet du communiqué]. Nous vous remercions pour votre compréhension et votre collaboration.`
                        },
                        'REUNION': {
                            title: 'Invitation à la réunion des parents d\'élèves',
                            content: `Chers parents, vous êtes cordialement invités à la réunion des parents d'élèves qui se tiendra le [date] à [heure] au sein du CSP Les Rois du Sahel. Votre présence est vivement souhaitée.`
                        },
                        'EXAMEN': {
                            title: 'Calendrier des examens et compositions',
                            content: `Chers parents, la Direction du CSP Les Rois du Sahel vous informe que les examens et compositions débuteront le [date]. Nous vous prions de veiller à la bonne préparation et à la ponctualité de vos enfants.`
                        },
                        'SCOLARITE': {
                            title: 'Rappel d\'échéance des frais de scolarité',
                            content: `Chers parents, nous vous rappelons que la prochaine échéance des frais de scolarité est fixée au [date]. Merci de bien vouloir vous rapprocher de la comptabilité du CSP Les Rois du Sahel pour la régularisation.`
                        }
                    };

                    const tpl = templates[category];
                    if (tpl) {
                        this.modalBroadcastTitle = tpl.title;
                        this.modalBroadcastContent = tpl.content;
                    }
                },

                openModal(tab = 'direct', parentId = '', subject = '') {
                    this.modalTab = tab;
                    if (parentId) this.modalParentId = parentId;
                    if (subject) this.modalSubject = subject;
                    if (tab === 'broadcast' && !this.modalBroadcastTitle && !this.modalBroadcastContent) {
                        this.applyBroadcastModalTemplate(this.modalBroadcastCategory || 'ANNONCE');
                    }
                    this.isModalOpen = true;
                },

                closeModal() {
                    this.isModalOpen = false;
                },

                handleEscape() {
                    if (this.isModalOpen) this.closeModal();
                    else if (this.emojiPickerOpen) this.emojiPickerOpen = false;
                    else if (this.replyingTo) this.replyingTo = null;
                    else if (this.chatSearchOpen) this.chatSearchOpen = false;
                    else if (this.contactDrawerOpen) this.contactDrawerOpen = false;
                    else if (this.newChatDrawerOpen) this.newChatDrawerOpen = false;
                }
            };
        }
    </script>
</x-app-layout>

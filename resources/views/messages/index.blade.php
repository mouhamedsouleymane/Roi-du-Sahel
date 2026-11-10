<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div
                    class="w-9 h-9 rounded-2xl bg-purple-900 text-amber-400 flex items-center justify-center font-black text-lg shadow-sm border border-purple-800">
                    💬
                </div>
                <div>
                    <h2 class="font-black text-xl text-purple-950 leading-tight">
                        Messagerie & Diffusion Officielle
                    </h2>
                    <p class="text-[11px] text-slate-500">
                        Échanges directs et sécurisés (CSP Les Rois du Sahel ↔ Parents & Élèves)
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span
                    class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-purple-100 text-purple-900 text-xs font-bold border border-purple-200">
                    🔒 Cloisonnement strict
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-2.5 px-2 sm:px-4 lg:px-6 max-w-7xl mx-auto" x-data="{
        activeTab: '{{ $selectedDiscussionId }}',
        filterMode: 'all',
        searchQuery: '',
        isModalOpen: false,
        modalTab: 'direct',
        modalParentId: '',
        modalSubject: '',
        modalBody: '',
        showMobileChat: {{ $selectedDiscussionId ? 'true' : 'false' }},
        openModal(tab = 'direct', parentId = '', subject = '') {
            this.modalTab = tab;
            if (parentId) this.modalParentId = parentId;
            if (subject) this.modalSubject = subject;
            this.isModalOpen = true;
        },
        closeModal() {
            this.isModalOpen = false;
        },
        matchesFilter(d) {
            if (this.filterMode === 'unread' && d.unread_count <= 0) return false;
            if (this.filterMode === 'broadcast' && d.type !== 'broadcast') return false;
            if (this.filterMode === 'parent' && d.type !== 'direct') return false;
            if (!this.searchQuery) return true;
            const q = this.searchQuery.toLowerCase();
            return (d.title && d.title.toLowerCase().includes(q)) ||
                (d.subtitle && d.subtitle.toLowerCase().includes(q)) ||
                (d.latest_message_text && d.latest_message_text.toLowerCase().includes(q));
        }
    }"
        x-on:keydown.escape.window="closeModal()">

        {{-- ── NOTIFICATION FLASH ───────────────────────────────────────── --}}
        @if (session('status'))
            <div
                class="mb-3 p-3.5 rounded-2xl bg-emerald-900/90 border border-emerald-500/40 text-emerald-100 text-xs font-bold flex items-center justify-between shadow-md">
                <div class="flex items-center gap-2">
                    <span class="text-base">✅</span>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" @click="$el.parentElement.remove()"
                    class="text-emerald-300 hover:text-white font-black text-xs">✕</button>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- ── CONTENEUR PRINCIPAL SPLIT SCREEN (STYLE WHATSAPP WEB) ──────── --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div
            class="bg-[#0D111D] rounded-3xl shadow-2xl border border-purple-950/60 overflow-hidden flex flex-col md:flex-row h-[650px] lg:h-[680px] text-slate-200">

            {{-- ────────────────────────────────────────────────────────────── --}}
            {{-- ── 1. PANNEAU DE GAUCHE : LISTE DES DISCUSSIONS ─────────────── --}}
            {{-- ────────────────────────────────────────────────────────────── --}}
            <div class="w-full md:w-[360px] lg:w-[410px] flex-shrink-0 flex flex-col bg-[#0F1424] border-r border-purple-950/70"
                :class="showMobileChat ? 'hidden md:flex' : 'flex'">

                {{-- En-tête Discussions --}}
                <div class="px-5 py-3.5 bg-[#141A2D] border-b border-purple-950/60 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <h3 class="text-lg font-black text-white tracking-wide">
                            Discussions
                        </h3>
                        @if ($stats['unread'] > 0)
                            <span
                                class="px-2 py-0.5 rounded-full bg-emerald-500 text-slate-950 font-black text-[11px] shadow-sm">
                                {{ $stats['unread'] }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        {{-- Bouton '+' circulaire style WhatsApp (Couleur Sahel Or & Violet Royal) --}}
                        <button type="button" @click="openModal('direct')" title="Nouvelle discussion / Annonce"
                            class="w-9 h-9 rounded-full bg-amber-400 hover:bg-amber-300 text-purple-950 flex items-center justify-center font-black shadow-lg shadow-amber-400/25 transition-all transform hover:scale-105 active:scale-95 text-base">
                            ➕
                        </button>

                        <button type="button" @click="openModal('broadcast')" title="Diffuser une annonce officielle"
                            class="w-8 h-8 rounded-full bg-[#1F273E] hover:bg-purple-900/60 text-amber-300 flex items-center justify-center transition text-sm">
                            📢
                        </button>
                    </div>
                </div>

                {{-- Barre de recherche --}}
                <div class="px-3.5 py-2.5 bg-[#0F1424]">
                    <div class="relative">
                        <span
                            class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-slate-400 text-xs">
                            🔍
                        </span>
                        <input type="text" x-model="searchQuery" placeholder="Rechercher ou démarrer ..."
                            class="w-full bg-[#1A2238] border-none text-slate-100 placeholder-slate-400 text-xs rounded-xl pl-8 pr-3 py-2 focus:ring-1 focus:ring-amber-400 focus:bg-[#202944] transition">
                    </div>
                </div>

                {{-- Filtres sous forme de pastilles (Pills) comme sur WhatsApp --}}
                <div class="px-3.5 pb-2.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar text-xs">
                    <button type="button" @click="filterMode = 'all'"
                        :class="filterMode === 'all'
                            ?
                            'bg-amber-400/20 text-amber-300 border border-amber-400/40 font-black shadow-xs' :
                            'bg-[#182033] text-slate-400 hover:text-slate-200 border border-transparent font-semibold'"
                        class="px-3 py-1 rounded-full text-[11px] transition whitespace-nowrap">
                        Toutes
                    </button>

                    <button type="button" @click="filterMode = 'unread'"
                        :class="filterMode === 'unread'
                            ?
                            'bg-emerald-950/90 text-emerald-300 border border-emerald-500/50 font-black shadow-xs' :
                            'bg-[#182033] text-slate-400 hover:text-slate-200 border border-transparent font-semibold'"
                        class="px-3 py-1 rounded-full text-[11px] transition whitespace-nowrap flex items-center gap-1">
                        <span>Non lues</span>
                        @if ($stats['unread'] > 0)
                            <span
                                class="px-1.5 py-0.2 rounded-full bg-emerald-500 text-slate-950 font-black text-[9px]">
                                {{ $stats['unread'] }}
                            </span>
                        @endif
                    </button>

                    <button type="button" @click="filterMode = 'broadcast'"
                        :class="filterMode === 'broadcast'
                            ?
                            'bg-purple-900/60 text-purple-200 border border-purple-600/40 font-black shadow-xs' :
                            'bg-[#182033] text-slate-400 hover:text-slate-200 border border-transparent font-semibold'"
                        class="px-3 py-1 rounded-full text-[11px] transition whitespace-nowrap">
                        📢 Annonces
                    </button>

                    <button type="button" @click="filterMode = 'parent'"
                        :class="filterMode === 'parent'
                            ?
                            'bg-indigo-900/60 text-indigo-200 border border-indigo-600/40 font-black shadow-xs' :
                            'bg-[#182033] text-slate-400 hover:text-slate-200 border border-transparent font-semibold'"
                        class="px-3 py-1 rounded-full text-[11px] transition whitespace-nowrap">
                        👨‍👩‍👧 Parents
                    </button>
                </div>

                {{-- Liste des discussions défilable --}}
                <div class="flex-1 overflow-y-auto divide-y divide-slate-800/40">
                    @forelse ($discussions as $disc)
                        <a href="{{ route('messages.index', ['conversation' => $disc['id']]) }}"
                            x-show="matchesFilter({
                                id: '{{ $disc['id'] }}',
                                type: '{{ $disc['type'] }}',
                                title: '{{ addslashes($disc['title']) }}',
                                subtitle: '{{ addslashes($disc['subtitle']) }}',
                                latest_message_text: '{{ addslashes($disc['latest_message_text']) }}',
                                unread_count: {{ $disc['unread_count'] }}
                            })"
                            @click="showMobileChat = true"
                            class="px-3.5 py-3 flex items-center gap-3 transition cursor-pointer group {{ $selectedDiscussionId === $disc['id'] ? 'bg-[#22173B] border-l-4 border-amber-400' : 'hover:bg-[#151C2F]' }}">

                            {{-- Avatar circulaire --}}
                            <div class="relative flex-shrink-0">
                                <div
                                    class="w-12 h-12 rounded-full bg-gradient-to-br {{ $disc['avatar_bg'] }} {{ $disc['avatar_ring'] }} flex items-center justify-center text-sm shadow-md">
                                    {{ $disc['avatar_text'] }}
                                </div>
                                @if ($disc['unread_count'] > 0)
                                    <span
                                        class="absolute -top-1 -right-1 w-3 h-3 bg-emerald-500 rounded-full ring-2 ring-[#0F1424]"></span>
                                @endif
                            </div>

                            {{-- Contenu résumé --}}
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1">
                                    <h4
                                        class="text-xs font-bold truncate text-slate-100 group-hover:text-amber-300 transition">
                                        {{ $disc['title'] }}
                                    </h4>
                                    <span class="text-[10px] text-slate-400 whitespace-nowrap">
                                        {{ $disc['latest_message_time'] }}
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-2 mt-1">
                                    <p class="text-[11px] text-slate-400 truncate flex items-center gap-1">
                                        <span
                                            class="font-bold text-slate-300">{{ $disc['latest_message_sender'] }}:</span>
                                        <span>{{ Str::limit($disc['latest_message_text'], 36) }}</span>
                                    </p>

                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        @if ($disc['is_pinned'])
                                            <span class="text-amber-400 text-xs"
                                                title="Canal officiel épinglé">📌</span>
                                        @endif
                                        @if ($disc['unread_count'] > 0)
                                            <span
                                                class="min-w-5 h-5 px-1 rounded-full bg-emerald-500 text-slate-950 font-black text-[10px] flex items-center justify-center">
                                                {{ $disc['unread_count'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-8 text-center text-slate-400 space-y-2">
                            <div class="text-3xl">📬</div>
                            <p class="text-xs font-bold">Aucune discussion trouvée.</p>
                            <button type="button" @click="openModal('direct')"
                                class="text-xs text-amber-400 font-bold hover:underline">
                                ➕ Démarrer une conversation
                            </button>
                        </div>
                    @endforelse
                </div>

                {{-- Recherche dans l'annuaire complet des parents (si recherche active) --}}
                @if ($isAdmin)
                    <div x-show="searchQuery.trim().length > 1"
                        class="p-3 border-t border-purple-950/70 bg-[#111728] space-y-2">
                        <div
                            class="text-[10px] font-black text-amber-400 uppercase tracking-wider flex items-center justify-between">
                            <span>Annuaire des parents</span>
                            <span class="text-[9px] text-slate-400">Cliquez pour démarrer un chat</span>
                        </div>
                        <div class="space-y-1 max-h-44 overflow-y-auto divide-y divide-slate-800/40">
                            @foreach ($guardians as $g)
                                @php
                                    $gStudents = $g->students->pluck('first_name')->join(', ');
                                @endphp
                                <a href="{{ route('messages.index', ['conversation' => 'guardian_' . $g->id]) }}"
                                    x-show="'{{ strtolower(addslashes($g->first_name . ' ' . $g->last_name . ' ' . $gStudents)) }}'.includes(searchQuery.toLowerCase())"
                                    class="p-2 rounded-xl hover:bg-[#1A2238] flex items-center justify-between text-xs text-slate-200 transition group block">
                                    <div class="truncate">
                                        <div class="font-bold text-white group-hover:text-amber-300">
                                            {{ $g->first_name }} {{ $g->last_name }}</div>
                                        <div class="text-[10px] text-slate-400 truncate">Élève(s) :
                                            {{ $gStudents ?: 'Non rattaché' }}</div>
                                    </div>
                                    <span class="text-xs text-amber-400 font-bold ml-2 flex-shrink-0">💬</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- ────────────────────────────────────────────────────────────── --}}
            {{-- ── 2. PANNEAU DE DROITE : FLUX DE DISCUSSION ACTIF ─────────── --}}
            {{-- ────────────────────────────────────────────────────────────── --}}
            <div class="flex-1 flex flex-col bg-[#0A0D18] relative min-w-0"
                :class="showMobileChat ? 'flex' : 'hidden md:flex'">

                @if ($activeDiscussion)
                    {{-- ── En-tête de la discussion active ── --}}
                    <div
                        class="px-5 py-3 bg-[#13192B] border-b border-purple-950/60 flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            {{-- Bouton retour mobile --}}
                            <button type="button" @click="showMobileChat = false"
                                class="md:hidden p-1.5 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 text-base">
                                ◀
                            </button>

                            <div
                                class="w-10 h-10 rounded-full bg-gradient-to-br {{ $activeDiscussion['avatar_bg'] }} {{ $activeDiscussion['avatar_ring'] }} flex items-center justify-center text-xs font-black shadow-md flex-shrink-0">
                                {{ $activeDiscussion['avatar_text'] }}
                            </div>

                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-white truncate flex items-center gap-1.5">
                                    <span>{{ $activeDiscussion['title'] }}</span>
                                    @if ($activeDiscussion['is_pinned'])
                                        <span class="text-xs text-amber-400" title="Canal officiel épinglé">📌</span>
                                    @endif
                                </h3>
                                <p class="text-[11px] text-slate-400 truncate">
                                    {{ $activeDiscussion['subtitle'] }}
                                    @if (!empty($activeDiscussion['phone']))
                                        <span class="text-amber-400/80 font-mono ml-1">•
                                            {{ $activeDiscussion['phone'] }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Icônes d'actions supérieures (comme sur WhatsApp Web) --}}
                        <div class="flex items-center gap-2">
                            <button type="button"
                                @click="openModal('direct', '{{ $activeDiscussion['guardian_id'] ?? '' }}', '{{ $activeDiscussion['default_subject'] ?? '' }}')"
                                title="Répondre / Écrire un message complet"
                                class="p-2 rounded-xl text-amber-400 hover:text-amber-300 hover:bg-purple-900/40 transition text-sm">
                                ✍️
                            </button>

                            @if ($isAdmin)
                                <button type="button" @click="openModal('broadcast')"
                                    title="Diffuser une annonce ciblée"
                                    class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-950 hover:bg-purple-900 text-amber-400 border border-amber-400/30 text-xs font-bold transition">
                                    <span>📢</span>
                                    <span>Annonce</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- ── Zone de défilement des messages (Fond d'écran sombre style WhatsApp) ── --}}
                    <div
                        class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 bg-radial from-[#120B24] via-[#0B0F1C] to-[#070913]">

                        @if ($activeDiscussion['messages']->isEmpty())
                            <div
                                class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-400 space-y-3">
                                <div
                                    class="w-16 h-16 rounded-full bg-purple-950/80 text-amber-400 flex items-center justify-center text-3xl border border-purple-800/40">
                                    💬
                                </div>
                                <h4 class="text-base font-bold text-white">Discussion ouverte avec
                                    {{ $activeDiscussion['title'] }}</h4>
                                <p class="text-xs max-w-sm">
                                    Tapez votre premier message ci-dessous ou cliquez sur le bouton pour rédiger un
                                    message officiel.
                                </p>
                            </div>
                        @else
                            {{-- Date pill centrée --}}
                            <div class="flex justify-center">
                                <span
                                    class="px-3 py-1 rounded-full bg-[#161D2F] border border-slate-700/50 text-slate-400 text-[10px] font-bold uppercase tracking-wider shadow-xs">
                                    Échanges officiels sécurisés
                                </span>
                            </div>

                            @foreach ($activeDiscussion['messages'] as $msg)
                                @php
                                    $isMine =
                                        ($isAdmin && $msg->is_from_school) || (!$isAdmin && !$msg->is_from_school);
                                @endphp

                                <div class="flex flex-col {{ $isMine ? 'items-end' : 'items-start' }}">
                                    {{-- Bulle de message --}}
                                    <div
                                        class="max-w-[85%] sm:max-w-xl rounded-2xl p-4 shadow-md text-xs space-y-2 relative transition
                                        {{ $isMine
                                            ? 'bg-gradient-to-br from-[#2D1453] via-[#240F44] to-[#1B0B33] text-slate-100 border border-purple-600/30 rounded-tr-xs'
                                            : 'bg-[#1C2438] text-slate-100 border border-slate-700/60 rounded-tl-xs' }}">

                                        {{-- En-tête de la bulle (Expéditeur / Catégorie) --}}
                                        <div
                                            class="flex items-center justify-between gap-3 border-b pb-1.5 {{ $isMine ? 'border-purple-800/40' : 'border-slate-700/40' }}">
                                            <span
                                                class="font-black text-[11px] {{ $isMine ? 'text-amber-300' : 'text-amber-400' }} flex items-center gap-1">
                                                @if ($msg->is_broadcast)
                                                    <span>📢</span>
                                                @elseif ($msg->is_from_school)
                                                    <span>🏛️</span>
                                                @else
                                                    <span>👨‍👩‍👧</span>
                                                @endif
                                                <span>{{ $msg->is_from_school ? $msg->sender?->name ?? 'Direction CSP Les Rois du Sahel' : ($msg->guardian ? $msg->guardian->full_name : 'Parent d\'élève') }}</span>
                                            </span>

                                            <span
                                                class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider {{ $isMine ? 'bg-purple-950 text-amber-300' : 'bg-slate-800 text-slate-300' }}">
                                                {{ $msg->category ?? 'MESSAGE' }}
                                            </span>
                                        </div>

                                        {{-- Objet du message --}}
                                        @if ($msg->subject)
                                            <div class="font-extrabold text-white text-[12px]">
                                                {{ $msg->subject }}
                                            </div>
                                        @endif

                                        {{-- Corps du message (formaté avec paragraphes et retours à la ligne) --}}
                                        <div
                                            class="text-slate-200 leading-relaxed whitespace-pre-line text-xs font-normal">
                                            {{ $msg->body }}
                                        </div>

                                        {{-- Pied de bulle : Horodatage + Accusé de lecture + Épingle --}}
                                        <div
                                            class="flex items-center justify-end gap-2 pt-1 text-[10px] text-slate-400">
                                            @if ($msg->is_broadcast)
                                                <span title="Annonce diffusée">📌</span>
                                            @endif
                                            <span>{{ $msg->created_at?->format('H:i') }}</span>
                                            @if ($isMine)
                                                @if ($msg->is_read)
                                                    <span class="text-emerald-400 font-bold" title="Lu">✓✓</span>
                                                @else
                                                    <span class="text-slate-400 font-bold" title="Envoyé">✓</span>
                                                @endif
                                            @endif
                                        </div>

                                        {{-- Pastille Réaction 👍 attachée en bas comme dans la capture --}}
                                        <div class="absolute -bottom-2.5 {{ $isMine ? 'left-3' : 'right-3' }}">
                                            <span
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#131928] border border-slate-700/80 text-amber-400 text-[10px] font-bold shadow-xs">
                                                👍
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Actions contextuelles discrètes --}}
                                    <div class="flex items-center gap-2 mt-3 px-1 text-[10px] text-slate-400">
                                        @if (!$msg->is_read && !$isMine)
                                            <form method="POST" action="{{ route('messages.read', $msg->id) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="hover:text-emerald-400 transition font-bold">
                                                    ✓ Marquer comme lu
                                                </button>
                                            </form>
                                            <span>•</span>
                                        @endif
                                        <button type="button"
                                            @click="openModal('direct', '{{ $msg->guardian_id ?? '' }}', 'Re: {{ addslashes($msg->subject) }}')"
                                            class="hover:text-amber-300 transition font-bold">
                                            ↩ Répondre
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        @endif

                    </div>

                    {{-- ── 3. BARRE INFÉRIEURE DE SAISIE DE MESSAGE (STYLE WHATSAPP) ── --}}
                    <div class="px-4 py-3 bg-[#13192B] border-t border-purple-950/60 flex items-center gap-2.5">
                        {{-- Bouton Trombone / Pièce jointe --}}
                        <button type="button"
                            @click="openModal('direct', '{{ $activeDiscussion['guardian_id'] ?? '' }}', '{{ $activeDiscussion['default_subject'] ?? '' }}')"
                            title="Rédiger avec options / Joindre document"
                            class="p-2 rounded-full text-slate-400 hover:text-amber-400 hover:bg-slate-800 transition text-base">
                            📎
                        </button>

                        {{-- Bouton Émoticône --}}
                        <button type="button" @click="$refs.quickInput.value += ' 👍 '"
                            title="Insérer réaction rapide"
                            class="p-2 rounded-full text-slate-400 hover:text-amber-400 hover:bg-slate-800 transition text-base">
                            😀
                        </button>

                        {{-- Formulaire d'envoi rapide --}}
                        <form method="POST" action="{{ route('messages.store') }}"
                            class="flex-1 flex items-center gap-2">
                            @csrf
                            <input type="hidden" name="guardian_id"
                                value="{{ $activeDiscussion['guardian_id'] ?? '' }}">
                            <input type="hidden" name="student_id"
                                value="{{ $activeDiscussion['student_id'] ?? '' }}">
                            <input type="hidden" name="subject"
                                value="{{ $activeDiscussion['default_subject'] ?? 'Message direct' }}">
                            <input type="hidden" name="category"
                                value="{{ $activeDiscussion['type'] === 'broadcast' ? 'ANNONCE' : 'MESSAGE' }}">
                            <input type="hidden" name="conversation" value="{{ $activeDiscussion['id'] }}">

                            <input type="text" name="body" x-ref="quickInput" required
                                placeholder="Entrez un message..."
                                class="w-full bg-[#1C243A] border border-slate-700/60 text-slate-100 placeholder-slate-400 text-xs rounded-2xl px-4 py-2.5 focus:ring-1 focus:ring-amber-400 focus:bg-[#202944] transition">

                            {{-- Bouton d'envoi circulaire style WhatsApp --}}
                            <button type="submit" title="Envoyer le message"
                                class="w-10 h-10 rounded-full bg-amber-400 hover:bg-amber-300 text-purple-950 font-black flex items-center justify-center shadow-lg shadow-amber-400/20 active:scale-95 transition-transform flex-shrink-0 text-base">
                                ➤
                            </button>
                        </form>
                    </div>
                @else
                    {{-- Si aucune discussion active n'est trouvée --}}
                    <div
                        class="h-full flex flex-col items-center justify-center text-center p-8 text-slate-400 space-y-3">
                        <div class="text-5xl">💬</div>
                        <h4 class="text-base font-bold text-white">Sélectionnez une discussion</h4>
                        <p class="text-xs max-w-sm">
                            Choisissez une conversation dans la liste à gauche ou cliquez sur le bouton ➕ pour composer
                            un nouveau message.
                        </p>
                    </div>
                @endif

            </div>

        </div>

        {{-- ══════════════════════════════════════════════════════════════════ --}}
        {{-- ── 4. BOÎTE MODALE COMPLETE (COMPOSER MESSAGE / ANNONCE) ───────── --}}
        {{-- ══════════════════════════════════════════════════════════════════ --}}
        <div x-show="isModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title"
            role="dialog" aria-modal="true" style="display: none;">

            {{-- Fond sombre flouté --}}
            <div x-show="isModalOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="closeModal()"
                class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm transition-opacity">
            </div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                <div x-show="isModalOpen" x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" @click.stop
                    class="relative transform overflow-hidden rounded-3xl bg-[#0F1424] text-left shadow-2xl transition-all w-full max-w-2xl border border-purple-800/60 text-slate-100">

                    {{-- En-tête de la modale --}}
                    <div
                        class="px-6 py-5 bg-gradient-to-r from-purple-950 via-purple-900 to-indigo-950 text-white flex items-center justify-between border-b border-purple-800/40">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-10 h-10 rounded-2xl bg-amber-400/20 ring-1 ring-amber-400/40 text-amber-300 flex items-center justify-center text-xl flex-shrink-0">
                                💬
                            </div>
                            <div>
                                <h3 class="text-base font-black text-white" id="modal-title">
                                    Nouveau Message / Diffusion Officielle
                                </h3>
                                <p class="text-xs text-purple-200/80">
                                    Envoi confidentiel et instantané (Web ↔ Application Mobile Flutter)
                                </p>
                            </div>
                        </div>

                        <button type="button" @click="closeModal()"
                            class="p-2 rounded-xl text-purple-200 hover:text-white hover:bg-white/10 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Onglets de bascule (Message Direct vs Annonce) --}}
                    @if ($isAdmin)
                        <div class="px-6 pt-3 bg-[#141A2D] border-b border-purple-950/60 flex gap-2">
                            <button type="button" @click="modalTab = 'direct'"
                                :class="modalTab === 'direct' ?
                                    'bg-[#0F1424] text-amber-400 border-b-2 border-amber-400 font-black' :
                                    'text-slate-400 hover:text-white font-bold'"
                                class="py-2.5 px-4 rounded-t-xl text-xs transition flex items-center gap-2">
                                <span>✉️</span> Message Direct Individuel
                            </button>
                            <button type="button" @click="modalTab = 'broadcast'"
                                :class="modalTab === 'broadcast' ?
                                    'bg-[#0F1424] text-amber-400 border-b-2 border-amber-400 font-black' :
                                    'text-slate-400 hover:text-white font-bold'"
                                class="py-2.5 px-4 rounded-t-xl text-xs transition flex items-center gap-2">
                                <span>📢</span> Diffuser une Annonce Ciblée
                            </button>
                        </div>
                    @endif

                    {{-- Formulaires --}}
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
                                        <label
                                            class="block text-xs font-extrabold text-slate-300 mb-1">Catégorie</label>
                                        <select name="category"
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
                                    <textarea name="body" rows="5" required placeholder="Rédigez le message destiné au parent..."
                                        class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-amber-400"></textarea>
                                </div>

                                <div class="flex items-center justify-end gap-3 pt-3">
                                    <button type="button" @click="closeModal()"
                                        class="px-4 py-2.5 rounded-xl text-slate-300 hover:text-white font-bold text-xs">
                                        Annuler
                                    </button>
                                    <button type="submit"
                                        class="px-6 py-2.5 rounded-2xl bg-amber-400 hover:bg-amber-300 text-purple-950 font-black text-xs uppercase tracking-wider shadow-md transition transform active:scale-95">
                                        🚀 Envoyer dans l'application
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- 2. ANNONCE CIBLÉE --}}
                        @if ($isAdmin)
                            <div x-show="modalTab === 'broadcast'" class="space-y-4" style="display: none;">
                                <form method="POST" action="{{ route('messages.broadcast') }}" class="space-y-4">
                                    @csrf

                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                            Cible de diffusion <span class="text-rose-400">*</span>
                                        </label>
                                        <select name="target" required
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                            <option value="all">📢 Toute l'école (Tous les parents & élèves)
                                            </option>
                                            <option value="maternelle">🧸 Cycle Maternelle uniquement</option>
                                            <option value="primaire">📚 Cycle Primaire uniquement</option>
                                            <option value="college">🎓 Cycle Collège uniquement</option>
                                            <option value="lycee">🏛️ Cycle Lycée uniquement</option>
                                            <option value="class">🏫 Une classe spécifique</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                            Classe spécifique (si sélectionné ci-dessus)
                                        </label>
                                        <select name="class_id"
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                            <option value="">-- Sélectionner une classe --</option>
                                            @foreach ($classes as $c)
                                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <label
                                                class="block text-xs font-extrabold text-slate-300 mb-1">Catégorie</label>
                                            <select name="category"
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
                                            <input type="text" name="title" required
                                                placeholder="Ex: COMMUNIQUÉ DE SERVICE : Coordination"
                                                class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs font-bold text-white focus:ring-2 focus:ring-amber-400 py-2.5">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-extrabold text-slate-300 mb-1">
                                            Contenu de l'annonce <span class="text-rose-400">*</span>
                                        </label>
                                        <textarea name="content" rows="5" required placeholder="Rédigez le texte du communiqué..."
                                            class="w-full rounded-2xl bg-[#1A2238] border-slate-700 text-xs text-white placeholder-slate-400 focus:ring-2 focus:ring-amber-400"></textarea>
                                    </div>

                                    <div class="flex items-center justify-end gap-3 pt-3">
                                        <button type="button" @click="closeModal()"
                                            class="px-4 py-2.5 rounded-xl text-slate-300 hover:text-white font-bold text-xs">
                                            Annuler
                                        </button>
                                        <button type="submit"
                                            class="px-6 py-2.5 rounded-2xl bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-purple-950 font-black text-xs uppercase tracking-wider shadow-md transition transform active:scale-95">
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
</x-app-layout>

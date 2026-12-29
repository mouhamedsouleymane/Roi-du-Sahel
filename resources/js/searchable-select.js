/**
 * Searchable Select Component for Laravel & Alpine.js
 * Renders an exact match to the custom searchable select UI:
 * - Rounded trigger with green border/ring on focus/open
 * - Floating dropdown menu with search bar "🔍 Rechercher..."
 * - Instant accent-insensitive search filtering
 * - Mint-green highlighted active item (bg-emerald-100)
 * - Full reactivity with Alpine.js x-model & dynamic <option> updates
 */

function removeAccents(str) {
    return (str || '')
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

export function enhanceSelect(select) {
    if (!select || select.dataset.searchableEnhanced === 'true') return;
    if (select.dataset.native !== undefined || select.classList.contains('no-search') || select.multiple) return;

    // Ne pas transformer les simples filtres GET de tableaux de bord / barres de recherche
    const form = select.closest('form');
    if (form && (form.method.toUpperCase() === 'GET' || form.getAttribute('method')?.toUpperCase() === 'GET')) {
        return;
    }

    select.dataset.searchableEnhanced = 'true';

    // Rendre le select natif invisible mais focusable pour la validation HTML5
    select.style.cssText = 'position: absolute !important; opacity: 0 !important; pointer-events: none !important; width: 1px !important; height: 1px !important; margin: -1px !important; clip: rect(0,0,0,0) !important;';

    // Création du wrapper custom
    const wrapper = document.createElement('div');
    wrapper.className = 'custom-searchable-select relative w-full text-left font-sans';
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    // Bouton Déclencheur (Trigger)
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'custom-select-trigger w-full flex items-center justify-between px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-800 shadow-xs transition-all duration-150 focus:outline-none';
    
    const triggerLabel = document.createElement('span');
    triggerLabel.className = 'truncate select-none';
    
    const chevronSvg = document.createElement('div');
    chevronSvg.className = 'ml-2 text-slate-500 transition-transform duration-200 flex-shrink-0';
    chevronSvg.innerHTML = `
        <svg class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    `;

    trigger.appendChild(triggerLabel);
    trigger.appendChild(chevronSvg);
    wrapper.appendChild(trigger);

    // Panneau Déroulant (Dropdown Menu) — toujours ouvert vers le bas
    const dropdown = document.createElement('div');
    dropdown.className = 'custom-select-dropdown hidden absolute left-0 right-0 top-full mt-1.5 z-50 bg-white border border-slate-200 rounded-xl shadow-xl p-2.5 text-sm transition-all duration-150';
    dropdown.style.minWidth = '220px';

    // Barre de recherche "🔍 Rechercher..."
    const searchContainer = document.createElement('div');
    searchContainer.className = 'relative mb-2 flex items-center';
    searchContainer.innerHTML = `
        <span class="absolute left-3 text-slate-400 pointer-events-none flex items-center">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </span>
    `;

    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Rechercher...';
    searchInput.className = 'w-full pl-9 pr-3 py-2 bg-slate-50/70 border border-slate-300 rounded-lg text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-500 transition-colors';
    searchContainer.appendChild(searchInput);
    dropdown.appendChild(searchContainer);

    // Liste des options
    const optionsList = document.createElement('div');
    optionsList.className = 'custom-select-options max-h-60 overflow-y-auto space-y-0.5 pr-0.5';
    dropdown.appendChild(optionsList);

    wrapper.appendChild(dropdown);

    let isOpen = false;
    let optionsData = [];

    // Met à jour les options internes à partir du select natif
    function syncOptions() {
        optionsData = Array.from(select.options).map((opt, idx) => ({
            index: idx,
            value: opt.value,
            text: opt.textContent.trim(),
            group: opt.parentElement && opt.parentElement.tagName === 'OPTGROUP' ? (opt.parentElement.label || '') : '',
            selected: opt.selected,
            disabled: opt.disabled,
        }));

        // Mise à jour de l'état désactivé du déclencheur
        if (select.disabled) {
            trigger.disabled = true;
            trigger.classList.add('opacity-60', 'bg-slate-100', 'cursor-not-allowed');
            closeDropdown();
        } else {
            trigger.disabled = false;
            trigger.classList.remove('opacity-60', 'bg-slate-100', 'cursor-not-allowed');
        }

        updateTriggerDisplay();
        renderOptions(searchInput.value);
    }

    // Affiche le libellé de l'option actuellement sélectionnée
    function updateTriggerDisplay() {
        const selectedOpt = select.selectedOptions[0] || select.options[0];
        const label = selectedOpt ? selectedOpt.textContent.trim() : 'Sélectionner...';
        triggerLabel.textContent = label || 'Sélectionner...';
        
        if (!selectedOpt || selectedOpt.value === '') {
            triggerLabel.classList.add('text-slate-500');
            triggerLabel.classList.remove('text-slate-900', 'font-semibold');
        } else {
            triggerLabel.classList.remove('text-slate-500');
            triggerLabel.classList.add('text-slate-900', 'font-semibold');
        }
    }

    // Rend les éléments d'options en fonction du terme recherché
    function renderOptions(query = '') {
        const normalizedQuery = removeAccents(query);
        optionsList.innerHTML = '';

        const filtered = optionsData.filter(item => {
            if (!normalizedQuery) return true;
            return removeAccents(item.text).includes(normalizedQuery)
                || (item.group && removeAccents(item.group).includes(normalizedQuery));
        });

        if (filtered.length === 0) {
            const emptyState = document.createElement('div');
            emptyState.className = 'py-4 text-center text-xs text-slate-400 italic';
            emptyState.textContent = 'Aucun résultat trouvé';
            optionsList.appendChild(emptyState);
            return;
        }

        let lastGroup = null;
        filtered.forEach(item => {
            if (item.group && item.group !== lastGroup) {
                const groupHeader = document.createElement('div');
                groupHeader.className = 'px-3 pt-2 pb-1 text-[10px] font-black uppercase tracking-wider text-purple-800 bg-purple-50/60 rounded-md mt-1 first:mt-0 select-none';
                groupHeader.textContent = item.group;
                optionsList.appendChild(groupHeader);
                lastGroup = item.group;
            } else if (!item.group) {
                lastGroup = null;
            }

            const optBtn = document.createElement('button');
            optBtn.type = 'button';
            optBtn.dataset.value = item.value;
            
            const isCurrent = String(select.value) === String(item.value);
            
            // Style de l'élément : vert menthe si sélectionné, sinon hover discret
            if (isCurrent) {
                optBtn.className = 'w-full text-left px-3 py-2 rounded-lg text-sm font-semibold bg-emerald-100 text-emerald-950 transition-colors flex items-center justify-between';
            } else {
                optBtn.className = 'w-full text-left px-3 py-2 rounded-lg text-sm text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors flex items-center justify-between';
            }

            if (item.disabled) {
                optBtn.classList.add('opacity-40', 'cursor-not-allowed');
                optBtn.disabled = true;
            }

            const textSpan = document.createElement('span');
            textSpan.className = 'truncate';
            textSpan.textContent = item.text || 'Sélectionner...';
            optBtn.appendChild(textSpan);

            if (isCurrent && item.value !== '') {
                const checkmark = document.createElement('span');
                checkmark.className = 'text-emerald-700 font-black text-xs ml-2';
                checkmark.innerHTML = '✓';
                optBtn.appendChild(checkmark);
            }

            optBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                selectOption(item.value);
            });

            optionsList.appendChild(optBtn);
        });
    }

    function selectOption(val) {
        select.value = val;
        // Déclencher les événements input et change pour Alpine x-model & listeners
        select.dispatchEvent(new Event('input', { bubbles: true }));
        select.dispatchEvent(new Event('change', { bubbles: true }));

        trigger.classList.remove('border-red-500', 'ring-2', 'ring-red-500/20');
        updateTriggerDisplay();
        closeDropdown();
    }

    function openDropdown() {
        if (select.disabled || isOpen) return;
        
        // Fermer tous les autres custom selects ouverts
        document.querySelectorAll('.custom-select-dropdown:not(.hidden)').forEach(d => {
            d.classList.add('hidden');
        });
        document.querySelectorAll('.custom-select-trigger').forEach(t => {
            t.classList.remove('border-emerald-600', 'ring-2', 'ring-emerald-500/20');
            const svg = t.querySelector('svg');
            if (svg) svg.style.transform = 'rotate(0deg)';
        });

        isOpen = true;
        dropdown.classList.remove('hidden');
        
        // Mise en valeur verte du déclencheur (exactement comme dans la capture)
        trigger.classList.add('border-emerald-600', 'ring-2', 'ring-emerald-500/20');
        trigger.classList.remove('border-slate-300');
        
        // Rotation chevron vers le haut
        const svg = chevronSvg.querySelector('svg');
        if (svg) svg.style.transform = 'rotate(180deg)';

        searchInput.value = '';
        renderOptions('');

        setTimeout(() => {
            searchInput.focus();
        }, 50);
    }

    function closeDropdown() {
        if (!isOpen) return;
        isOpen = false;
        dropdown.classList.add('hidden');
        
        trigger.classList.remove('border-emerald-600', 'ring-2', 'ring-emerald-500/20');
        trigger.classList.add('border-slate-300');
        
        const svg = chevronSvg.querySelector('svg');
        if (svg) svg.style.transform = 'rotate(0deg)';
    }

    // Toggle au clic sur le trigger
    trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (isOpen) {
            closeDropdown();
        } else {
            openDropdown();
        }
    });

    // Filtre de recherche dynamique en direct
    searchInput.addEventListener('input', () => {
        renderOptions(searchInput.value);
    });

    searchInput.addEventListener('click', (e) => e.stopPropagation());

    // Navigation clavier
    searchInput.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDropdown();
            trigger.focus();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const firstOption = optionsList.querySelector('button:not([disabled])');
            if (firstOption) {
                firstOption.click();
            }
        }
    });

    // Fermeture au clic extérieur
    document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target)) {
            closeDropdown();
        }
    });

    // Écoute de l'événement invalid du select natif (validation HTML5 requise)
    select.addEventListener('invalid', () => {
        trigger.classList.add('border-red-500', 'ring-2', 'ring-red-500/20');
        trigger.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    // Écoute du changement natif (si modifié par Alpine ou du code externe)
    select.addEventListener('change', () => {
        updateTriggerDisplay();
        renderOptions(searchInput.value);
    });

    // Observation des mutations du select (ex: <template x-for="..."> d'Alpine qui ajoute/retire des options)
    const observer = new MutationObserver(() => {
        syncOptions();
    });
    observer.observe(select, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['disabled'],
    });

    // Initialisation
    syncOptions();
}

/**
 * Initialise tous les sélecteurs déroulants de la page ou d'un conteneur
 */
export function initSearchableSelects(root = document) {
    // Cibler les formulaires POST/PUT/PATCH (création & modification de données)
    const forms = root.querySelectorAll('form:not([method="GET"]):not([method="get"])');
    forms.forEach(form => {
        const selects = form.querySelectorAll('select:not([data-native]):not(.no-search):not([multiple])');
        selects.forEach(select => enhanceSelect(select));
    });

    // Sélecteurs explicitement déclarés avec classe ou attribut searchable
    const explicitSelects = root.querySelectorAll('select.searchable, select.searchable-select, select[data-searchable]');
    explicitSelects.forEach(select => enhanceSelect(select));
}


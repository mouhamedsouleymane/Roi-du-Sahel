

import Alpine from 'alpinejs';
import { initSearchableSelects, enhanceSelect } from './searchable-select.js';

// Gestionnaire global de notifications toast avec barre de progression
window.toastManager = function(initialToasts = []) {
    return {
        toasts: initialToasts.map(t => ({
            ...t,
            visible: true,
            timer: null,
            remaining: t.duration || 5000,
            start: Date.now(),
        })),

        init() {
            this.toasts.forEach(t => this.startTimer(t));
        },

        addToast(detail) {
            const toast = {
                id: 'toast_' + Date.now() + '_' + Math.random().toString(36).substr(2, 5),
                type: detail.type || 'success',
                title: detail.title || (detail.type === 'error' ? 'Erreur' : detail.type === 'warning' ? 'Attention' : detail.type === 'info' ? 'Information' : 'Succès'),
                message: detail.message || '',
                duration: detail.duration || 5000,
                visible: true,
                timer: null,
                remaining: detail.duration || 5000,
                start: Date.now(),
            };
            this.toasts.push(toast);
            this.startTimer(toast);
        },

        startTimer(t) {
            t.start = Date.now();
            t.timer = setTimeout(() => {
                this.removeToast(t.id);
            }, t.remaining);
        },

        pauseToast(t) {
            if (t.timer) {
                clearTimeout(t.timer);
                t.timer = null;
                t.remaining -= (Date.now() - t.start);
            }
        },

        resumeToast(t) {
            if (!t.timer && t.remaining > 0) {
                this.startTimer(t);
            }
        },

        removeToast(id) {
            const target = this.toasts.find(t => t.id === id);
            if (!target) return;
            target.visible = false;
            setTimeout(() => {
                this.toasts = this.toasts.filter(t => t.id !== id);
            }, 300);
        }
    };
};

window.toast = {
    success(message, title = 'Succès') {
        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'success', title, message } }));
    },
    error(message, title = 'Erreur') {
        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'error', title, message, duration: 6000 } }));
    },
    warning(message, title = 'Attention') {
        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'warning', title, message, duration: 6000 } }));
    },
    info(message, title = 'Information') {
        window.dispatchEvent(new CustomEvent('toast', { detail: { type: 'info', title, message } }));
    }
};

window.Alpine = Alpine;
window.initSearchableSelects = initSearchableSelects;
window.enhanceSelect = enhanceSelect;

// Directive Alpine personnalisée x-searchable
Alpine.directive('searchable', (el) => {
    enhanceSelect(el);
});

Alpine.start();

// Auto-soumission instantanée des formulaires de filtre GET sur les pages index
function initAutoFilterForms() {
    const focusKey = 'auto_filter_focus_state';
    try {
        const saved = sessionStorage.getItem(focusKey);
        if (saved) {
            sessionStorage.removeItem(focusKey);
            const state = JSON.parse(saved);
            if (state && state.path === window.location.pathname && state.name) {
                const target = document.querySelector(`form[method="GET"] input[name="${CSS.escape(state.name)}"], form[method="get"] input[name="${CSS.escape(state.name)}"]`);
                if (target) {
                    target.focus();
                    if (typeof target.setSelectionRange === 'function' && typeof state.pos === 'number') {
                        target.setSelectionRange(state.pos, state.pos);
                    }
                }
            }
        }
    } catch (_) {
        // Ignorer si sessionStorage indisponible
    }

    document.querySelectorAll('form[method="GET"], form[method="get"]').forEach((form) => {
        if (form.dataset.autoFilterBound === 'true' || form.dataset.noAutoFilter === 'true') {
            return;
        }
        form.dataset.autoFilterBound = 'true';

        let timer = null;

        form.querySelectorAll('select').forEach((select) => {
            if (!select.getAttribute('onchange')) {
                select.addEventListener('change', () => form.submit());
            }
        });

        form.querySelectorAll('input[type="text"], input[type="search"], input[type="date"], input[type="number"], input:not([type])').forEach((input) => {
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => {
                    try {
                        sessionStorage.setItem(focusKey, JSON.stringify({
                            path: window.location.pathname,
                            name: input.name || '',
                            pos: typeof input.selectionStart === 'number' ? input.selectionStart : (input.value || '').length,
                        }));
                    } catch (_) {}
                    form.submit();
                }, 350);
            });
        });
    });
}

// Initialisation globale sur tous les formulaires (création & modification)
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initSearchableSelects();
        initAutoFilterForms();
    });
} else {
    initSearchableSelects();
    initAutoFilterForms();
}

// Ré-initialisation lors des ouvertures de modales ou injections dynamiques
window.addEventListener('pageshow', () => initSearchableSelects());
window.addEventListener('turbo:load', () => initSearchableSelects());


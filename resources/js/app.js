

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

// Initialisation globale sur tous les formulaires (création & modification)
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initSearchableSelects());
} else {
    initSearchableSelects();
}

// Ré-initialisation lors des ouvertures de modales ou injections dynamiques
window.addEventListener('pageshow', () => initSearchableSelects());
window.addEventListener('turbo:load', () => initSearchableSelects());


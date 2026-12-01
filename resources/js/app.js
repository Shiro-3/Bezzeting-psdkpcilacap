import 'bootstrap/dist/js/bootstrap.bundle.min.js';
import Chart from 'chart.js/auto';

// 1. Mobile sidebar toggle
function initSidebarDrawer() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-open-btn');
    const closeBtn = document.getElementById('sidebar-close-btn');

    if (!sidebar || !backdrop || !openBtn) return;

    const setOpen = (open) => {
        sidebar.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    openBtn.addEventListener('click', () => setOpen(true));
    closeBtn?.addEventListener('click', () => setOpen(false));
    backdrop.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setOpen(false);
        }
    });
}

// 2. Sidebar submenu disclosure toggles
function initSidebarGroups() {
    document.querySelectorAll('.sidebar-group-btn[data-submenu-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.submenuTarget;
            const list = document.getElementById(targetId);
            if (!list) return;
            const expanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', expanded ? 'false' : 'true');
            list.hidden = expanded;
        });
    });
}

// 3. Native <dialog> light-dismiss fallback & declarative triggers
function initDialogs() {
    document.querySelectorAll('[data-dialog-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = document.getElementById(btn.dataset.dialogOpen);
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = btn.closest('dialog');
            dialog?.close('cancel');
        });
    });

    // Fallback for browsers without closedby="any"
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e, dialog) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
            let pressedOutside = false;
            dialog.addEventListener('pointerdown', (e) => {
                pressedOutside = outside(e, dialog);
            });
            dialog.addEventListener('pointerup', (e) => {
                if (pressedOutside && outside(e, dialog)) dialog.close('cancel');
            });
        });
    }

    // Confirmation dialog for destructive forms
    const confirmDialog = document.getElementById('global-confirm-dialog');
    const confirmMsg = document.getElementById('global-confirm-message');
    const confirmProceed = document.getElementById('global-confirm-proceed');
    let pendingForm = null;

    if (confirmDialog && confirmMsg && confirmProceed) {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            const msg = form.dataset.confirm;
            if (!msg || form.dataset.confirmed === 'true') return;

            e.preventDefault();
            pendingForm = form;
            confirmMsg.textContent = msg;
            confirmDialog.showModal();
        });

        confirmProceed.addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = 'true';
                confirmDialog.close('confirm');
                pendingForm.submit();
                pendingForm = null;
            }
        });

        confirmDialog.addEventListener('close', () => {
            confirmDialog.returnValue = '';
            pendingForm = null;
        });
    }
}

// 4. Accessible Form Validation Sync (:user-invalid + aria-invalid + fallback)
function initFormValidation() {
    const supportsUserInvalid = CSS.supports('selector(:user-invalid)');
    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.className = 'visually-hidden-accessible';
    document.body.append(announcer);

    let announceTimer;
    const dirtyState = new WeakMap();

    const syncAria = (el, isInvalid) => {
        if (!el.matches?.('input, select, textarea')) return;
        el.setAttribute('aria-invalid', isInvalid ? 'true' : 'false');
        const errorId = el.dataset.error;
        if (!errorId) return;
        const ids = (el.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((id) => id && id !== errorId);
        if (isInvalid) ids.push(errorId);
        if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
        else el.removeAttribute('aria-describedby');
    };

    const announceError = (el) => {
        const errorId = el.dataset.error;
        if (!errorId) return;
        const errorNode = document.getElementById(errorId);
        if (!errorNode) return;
        clearTimeout(announceTimer);
        announceTimer = setTimeout(() => {
            announcer.textContent = errorNode.textContent.trim();
        }, 400);
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => {
        if (!el.hasAttribute('aria-invalid')) {
            el.setAttribute('aria-invalid', 'false');
        }
    });

    document.addEventListener('blur', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        if (supportsUserInvalid) {
            const invalid = el.matches(':user-invalid');
            syncAria(el, invalid);
            if (invalid) announceError(el);
        } else {
            const state = dirtyState.get(el) || { interacted: false, blurred: false };
            state.blurred = true;
            dirtyState.set(el, state);
            if (state.interacted) {
                const invalid = !el.validity.valid;
                el.classList.toggle('user-invalid-fallback', invalid);
                el.classList.toggle('user-valid-fallback', !invalid);
                syncAria(el, invalid);
                if (invalid) announceError(el);
            }
        }
    }, true);

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        if (supportsUserInvalid) {
            syncAria(el, el.matches(':user-invalid'));
        } else {
            const state = dirtyState.get(el) || { interacted: false, blurred: false };
            state.interacted = true;
            dirtyState.set(el, state);
            if (state.blurred) {
                const invalid = !el.validity.valid;
                el.classList.toggle('user-invalid-fallback', invalid);
                el.classList.toggle('user-valid-fallback', !invalid);
                syncAria(el, invalid);
            }
        }
    });

    document.addEventListener('invalid', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        if (!supportsUserInvalid) {
            dirtyState.set(el, { interacted: true, blurred: true });
            el.classList.add('user-invalid-fallback');
        }
        syncAria(el, true);
    }, true);

    // Password toggle buttons with aria-pressed
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) return;
            const isMasked = input.type === 'password';
            input.type = isMasked ? 'text' : 'password';
            btn.setAttribute('aria-pressed', isMasked ? 'true' : 'false');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isMasked ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
        });
    });
}

// 5. Accessible Tabs with hidden="until-found" & beforematch support
function initTabs() {
    document.querySelectorAll('[data-ebz-tabs]').forEach((container) => {
        const tabs = [...container.querySelectorAll('[role="tab"]')];
        const panels = [...container.querySelectorAll('[role="tabpanel"]')];

        const selectTab = (targetTab, focusTab = false) => {
            const targetPanelId = targetTab.dataset.panel;
            tabs.forEach((t) => {
                const selected = t === targetTab;
                t.setAttribute('aria-selected', selected ? 'true' : 'false');
                t.setAttribute('tabindex', selected ? '0' : '-1');
            });
            panels.forEach((p) => {
                const match = p.id === targetPanelId;
                if (match) {
                    p.removeAttribute('hidden');
                } else {
                    p.setAttribute('hidden', 'until-found');
                }
            });
            if (focusTab) targetTab.focus();
        };

        tabs.forEach((tab, idx) => {
            tab.addEventListener('click', () => selectTab(tab, false));
            tab.addEventListener('keydown', (e) => {
                let next = null;
                if (e.key === 'ArrowRight') next = tabs[(idx + 1) % tabs.length];
                if (e.key === 'ArrowLeft') next = tabs[(idx - 1 + tabs.length) % tabs.length];
                if (e.key === 'Home') next = tabs[0];
                if (e.key === 'End') next = tabs[tabs.length - 1];
                if (next) {
                    e.preventDefault();
                    selectTab(next, true);
                }
            });
        });

        panels.forEach((panel) => {
            panel.addEventListener('beforematch', () => {
                const matchingTab = tabs.find((t) => t.dataset.panel === panel.id);
                if (matchingTab) selectTab(matchingTab, false);
            });
        });
    });
}

// 6. Chart.js Declarative Renderer
function initCharts() {
    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        try {
            const config = JSON.parse(canvas.dataset.chart || '{}');
            new Chart(canvas, config);
        } catch (err) {
            console.error('Gagal merender grafik:', err);
        }
    });
}

// 7. Edit Modal Populator (for Master Data / User / Kewenangan modals)
function initEditModalTriggers() {
    document.querySelectorAll('[data-edit-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const dialog = document.getElementById(btn.dataset.editModal);
            const form = dialog?.querySelector('form');
            if (!dialog || !form) return;

            if (btn.dataset.action) {
                form.setAttribute('action', btn.dataset.action);
            }

            const payload = JSON.parse(btn.dataset.payload || '{}');
            Object.entries(payload).forEach(([key, val]) => {
                const field = form.querySelector(`[name="${key}"]`);
                if (!field) return;
                if (field.type === 'checkbox') {
                    field.checked = Boolean(val);
                } else {
                    field.value = val ?? '';
                }
            });

            dialog.showModal();
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSidebarDrawer();
    initSidebarGroups();
    initDialogs();
    initFormValidation();
    initTabs();
    initCharts();
    initEditModalTriggers();
});

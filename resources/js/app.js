const themeKey = 'klinik-theme';
const sidebarKey = 'klinik-sidebar-collapsed';
const validThemes = new Set(['system', 'light', 'dark']);

function storedTheme() {
    try {
        const value = window.localStorage.getItem(themeKey);

        return validThemes.has(value) ? value : 'system';
    } catch {
        return 'system';
    }
}

function applyTheme(theme) {
    const selected = validThemes.has(theme) ? theme : 'system';
    document.documentElement.dataset.theme = selected;

    document.querySelectorAll('[data-theme-select]').forEach((select) => {
        select.value = selected;
    });
}

function applySidebarPreference() {
    try {
        document.querySelectorAll('[data-app-shell]').forEach((shell) => {
            shell.dataset.sidebarCollapsed = window.localStorage.getItem(sidebarKey) === 'true' ? 'true' : 'false';
            shell.querySelector('[data-sidebar-toggle]')?.setAttribute('aria-expanded', shell.dataset.sidebarCollapsed === 'true' ? 'false' : 'true');
        });
    } catch {
        document.querySelectorAll('[data-app-shell]').forEach((shell) => {
            shell.dataset.sidebarCollapsed = 'false';
            shell.querySelector('[data-sidebar-toggle]')?.setAttribute('aria-expanded', 'true');
        });
    }
}

applyTheme(storedTheme());
applySidebarPreference();

function setupDialogsAndNavigation() {
    const commandDialog = document.getElementById('command-dialog');
    const commandSearch = document.getElementById('command-search');

    const openDialog = (dialog, focusTarget = null) => {
        if (!(dialog instanceof HTMLDialogElement) || dialog.open) {
            return;
        }

        dialog.showModal();
        window.requestAnimationFrame(() => {
            (focusTarget ?? dialog.querySelector('button, input, a[href]'))?.focus();
        });
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-dialog-open]') : null;
        if (trigger instanceof HTMLElement) {
            event.preventDefault();
            const dialog = document.getElementById(trigger.dataset.dialogOpen ?? '');
            openDialog(dialog, dialog?.querySelector('[data-dialog-focus]'));
        }

        const closeTrigger = event.target instanceof Element ? event.target.closest('[data-dialog-close]') : null;
        if (closeTrigger instanceof HTMLElement) {
            const dialog = closeTrigger.closest('dialog');
            if (dialog instanceof HTMLDialogElement) {
                dialog.close();
            }
        }

        const sidebarToggle = event.target instanceof Element ? event.target.closest('[data-sidebar-toggle]') : null;
        if (sidebarToggle instanceof HTMLElement) {
            document.querySelectorAll('[data-app-shell]').forEach((shell) => {
                shell.dataset.sidebarCollapsed = shell.dataset.sidebarCollapsed === 'true' ? 'false' : 'true';
                sidebarToggle.setAttribute('aria-expanded', shell.dataset.sidebarCollapsed === 'true' ? 'false' : 'true');
                try {
                    window.localStorage.setItem(sidebarKey, shell.dataset.sidebarCollapsed);
                } catch {
                    // Pilihan tetap berlaku pada halaman ini jika penyimpanan tidak tersedia.
                }
            });
        }
    });

    document.querySelectorAll('[data-theme-select]').forEach((select) => {
        select.addEventListener('change', () => {
            const theme = select.value;
            applyTheme(theme);
            try {
                window.localStorage.setItem(themeKey, theme);
            } catch {
                // Tema tetap berlaku sampai halaman ini ditutup.
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof HTMLDialogElement && event.target.open) {
            const bounds = event.target.getBoundingClientRect();
            const outside = event.clientX < bounds.left || event.clientX > bounds.right
                || event.clientY < bounds.top || event.clientY > bounds.bottom;
            if (outside) {
                event.target.close();
            }
        }
    });

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && commandDialog) {
            event.preventDefault();
            openDialog(commandDialog, commandSearch);
        }
    });

    if (commandSearch && commandDialog) {
        const commandItems = [...commandDialog.querySelectorAll('[data-command-item]')];
        const commandEmpty = commandDialog.querySelector('[data-command-empty]');
        let selectedIndex = -1;

        const visibleItems = () => commandItems.filter((item) => !item.hidden);
        const selectItem = (index) => {
            const visible = visibleItems();
            selectedIndex = visible.length === 0 ? -1 : (index + visible.length) % visible.length;
            visible.forEach((item, itemIndex) => {
                item.classList.toggle('bg-muted', itemIndex === selectedIndex);
            });
        };

        commandSearch.addEventListener('input', () => {
            const term = commandSearch.value.trim().toLocaleLowerCase('id');
            commandItems.forEach((item) => {
                item.hidden = !item.textContent.toLocaleLowerCase('id').includes(term);
            });
            if (commandEmpty instanceof HTMLElement) {
                commandEmpty.hidden = visibleItems().length > 0;
            }
            selectItem(0);
        });

        commandDialog.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                selectItem(selectedIndex + 1);
                visibleItems()[selectedIndex]?.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                selectItem(selectedIndex - 1);
                visibleItems()[selectedIndex]?.focus();
            } else if (event.key === 'Enter' && document.activeElement === commandSearch && selectedIndex >= 0) {
                event.preventDefault();
                visibleItems()[selectedIndex]?.click();
            }
        });

        commandDialog.querySelectorAll('[data-command-item]').forEach((item) => {
            item.addEventListener('click', () => commandDialog.close());
        });

        commandDialog.addEventListener('close', () => {
            commandSearch.value = '';
            commandSearch.dispatchEvent(new Event('input', { bubbles: true }));
            selectItem(-1);
        });
    }

    document.querySelectorAll('[data-ticket-lookup]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const input = form.querySelector('[name="ticket_token"]');
            if (!(input instanceof HTMLInputElement)) {
                return;
            }

            const token = input.value.trim();
            if (!/^[A-Za-z0-9]{40}$/.test(token)) {
                input.setCustomValidity('Masukkan token tiket 40 karakter dari tautan yang Anda terima.');
                input.reportValidity();

                return;
            }

            input.setCustomValidity('');
            window.location.assign(`/tiket/${encodeURIComponent(token)}`);
        });

        form.querySelector('[name="ticket_token"]')?.addEventListener('input', (event) => {
            if (event.target instanceof HTMLInputElement) {
                event.target.setCustomValidity('');
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', setupDialogsAndNavigation, { once: true });
} else {
    setupDialogsAndNavigation();
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/service-worker.js').catch(() => {});
}

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || new URL(form.action, window.location.origin).pathname !== '/logout') {
        return;
    }

    if (!('serviceWorker' in navigator)) {
        return;
    }

    event.preventDefault();

    let submitted = false;
    const submitLogout = () => {
        if (submitted) {
            return;
        }

        submitted = true;
        HTMLFormElement.prototype.submit.call(form);
    };

    const timeout = window.setTimeout(submitLogout, 3000);
    const activeWorker = navigator.serviceWorker.controller
        ? Promise.resolve(navigator.serviceWorker.controller)
        : navigator.serviceWorker.ready.then((registration) => registration.active);

    activeWorker.then((worker) => {
        if (!worker) {
            window.clearTimeout(timeout);
            submitLogout();

            return;
        }

        const channel = new MessageChannel();
        channel.port1.onmessage = () => {
            window.clearTimeout(timeout);
            submitLogout();
            channel.port1.close();
        };

        worker.postMessage({ type: 'CLEAR_APP_CACHE' }, [channel.port2]);
    }).catch(() => {
        window.clearTimeout(timeout);
        submitLogout();
    });
});

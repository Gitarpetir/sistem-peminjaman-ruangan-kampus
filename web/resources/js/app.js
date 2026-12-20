/**
 * Interaksi UI dasar Sistem Peminjaman Ruangan Kampus.
 * Digunakan bersama oleh tampilan Mahasiswa, PJ, Dosen, dan Admin.
 */

document.addEventListener('DOMContentLoaded', () => {
    initMobileSidebar();
    initDropdowns();
    initPasswordToggles();
    initPasswordConfirmationHint();
    initDismissibleAlerts();
    initModals();
});

function initMobileSidebar() {
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const openButtons = document.querySelectorAll('[data-sidebar-open]');
    const closeButtons = document.querySelectorAll('[data-sidebar-close]');

    if (!sidebar) return;

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebar.setAttribute('aria-hidden', 'false');
        backdrop?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
        openButtons.forEach((btn) => btn.setAttribute('aria-expanded', 'true'));
    };

    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        sidebar.setAttribute('aria-hidden', 'true');
        backdrop?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        openButtons.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    };

    openButtons.forEach((btn) => btn.addEventListener('click', openSidebar));
    closeButtons.forEach((btn) => btn.addEventListener('click', closeSidebar));
    backdrop?.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
            closeSidebar();
        }
    });
}

function initDropdowns() {
    const triggers = document.querySelectorAll('[data-dropdown-toggle]');

    const closeAll = (exceptId = null) => {
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            if (exceptId && menu.id === exceptId) return;
            menu.classList.add('hidden');
        });
        triggers.forEach((trigger) => {
            const targetId = trigger.getAttribute('data-dropdown-toggle');
            if (exceptId && targetId === exceptId) return;
            trigger.setAttribute('aria-expanded', 'false');
        });
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            const targetId = trigger.getAttribute('data-dropdown-toggle');
            const menu = targetId ? document.getElementById(targetId) : null;
            if (!menu) return;

            const isHidden = menu.classList.contains('hidden');
            closeAll(targetId);

            if (isHidden) {
                menu.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
            } else {
                menu.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown-root]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAll();
        }
    });
}

function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isPassword));
            button.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');

            const eyeShow = button.querySelector('[data-eye-show]');
            const eyeHide = button.querySelector('[data-eye-hide]');
            eyeShow?.classList.toggle('hidden', isPassword);
            eyeHide?.classList.toggle('hidden', !isPassword);
        });
    });
}

function initPasswordConfirmationHint() {
    const passwordInput = document.querySelector('[data-password-primary]');
    const confirmInput = document.querySelector('[data-password-confirm]');
    const hint = document.querySelector('[data-password-match-hint]');

    if (!passwordInput || !confirmInput || !hint) return;

    const updateHint = () => {
        const primary = passwordInput.value;
        const confirm = confirmInput.value;

        if (!confirm) {
            hint.textContent = '';
            hint.className = 'mt-1.5 hidden text-xs font-medium';
            return;
        }

        if (primary === confirm) {
            hint.textContent = 'Konfirmasi kata sandi cocok.';
            hint.className = 'mt-1.5 block text-xs font-medium text-emerald-700';
        } else {
            hint.textContent = 'Konfirmasi kata sandi belum cocok.';
            hint.className = 'mt-1.5 block text-xs font-medium text-rose-600';
        }
    };

    passwordInput.addEventListener('input', updateHint);
    confirmInput.addEventListener('input', updateHint);
}

function initDismissibleAlerts() {
    document.querySelectorAll('[data-alert-dismiss]').forEach((button) => {
        button.addEventListener('click', () => {
            const alert = button.closest('[data-alert]');
            alert?.remove();
        });
    });
}

function initModals() {
    const openModal = (modalId) => {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    };

    const closeModal = (modal) => {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    };

    document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const modalId = trigger.getAttribute('data-modal-open');
            if (modalId) openModal(modalId);
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach((button) => {
        button.addEventListener('click', () => {
            closeModal(button.closest('[data-modal]'));
        });
    });

    document.querySelectorAll('[data-modal]').forEach((modal) => {
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-modal]:not(.hidden)').forEach((modal) => {
            closeModal(modal);
        });
    });
}

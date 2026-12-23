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
    initScheduleEventModal();
    initAvailabilityFormValidation();
    initBookingFormValidation();
    initCancelBookingModal();
    initResignPjModal();
    initPjScheduleFormValidation();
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
    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    let activeTrigger = null;

    const getMenuForTrigger = (trigger) => {
        const targetId = trigger.getAttribute('data-dropdown-toggle');
        return targetId ? document.getElementById(targetId) : null;
    };

    const getFocusableItems = (menu) => {
        return Array.from(menu.querySelectorAll(focusableSelector)).filter(
            (el) => !el.closest('.hidden') && el.offsetParent !== null
        );
    };

    const closeAll = (exceptId = null, restoreFocus = false) => {
        const triggerToFocus = restoreFocus ? activeTrigger : null;

        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            if (exceptId && menu.id === exceptId) return;
            menu.classList.add('hidden');
        });

        triggers.forEach((trigger) => {
            const targetId = trigger.getAttribute('data-dropdown-toggle');
            if (exceptId && targetId === exceptId) return;
            trigger.setAttribute('aria-expanded', 'false');
        });

        if (!exceptId) {
            activeTrigger = null;
        }

        if (triggerToFocus && typeof triggerToFocus.focus === 'function') {
            triggerToFocus.focus();
        }
    };

    const toggleDropdown = (trigger, { focusFirstItem = false } = {}) => {
        const targetId = trigger.getAttribute('data-dropdown-toggle');
        const menu = getMenuForTrigger(trigger);
        if (!menu) return;

        const isHidden = menu.classList.contains('hidden');
        closeAll(targetId);

        if (isHidden) {
            menu.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            activeTrigger = trigger;

            if (focusFirstItem) {
                const items = getFocusableItems(menu);
                items[0]?.focus();
            }
        } else {
            menu.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
            if (activeTrigger === trigger) {
                activeTrigger = null;
            }
        }
    };

    triggers.forEach((trigger) => {
        trigger.addEventListener('click', (event) => {
            event.stopPropagation();
            toggleDropdown(trigger);
        });

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                event.stopPropagation();
                toggleDropdown(trigger, { focusFirstItem: true });
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                event.stopPropagation();
                const menu = getMenuForTrigger(trigger);
                if (!menu) return;

                if (menu.classList.contains('hidden')) {
                    toggleDropdown(trigger, { focusFirstItem: true });
                } else {
                    const items = getFocusableItems(menu);
                    items[0]?.focus();
                }
                return;
            }

            if (event.key === 'Escape') {
                const menu = getMenuForTrigger(trigger);
                if (menu && !menu.classList.contains('hidden')) {
                    event.preventDefault();
                    event.stopPropagation();
                    closeAll(null, true);
                }
            }
        });

        const menu = getMenuForTrigger(trigger);
        if (!menu) return;

        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                activeTrigger = trigger;
                closeAll(null, true);
                return;
            }

            if (event.key === 'ArrowDown' || event.key === 'ArrowUp' || event.key === 'Home' || event.key === 'End') {
                const items = getFocusableItems(menu);
                if (!items.length) return;

                event.preventDefault();
                const currentIndex = items.indexOf(document.activeElement);

                if (event.key === 'Home') {
                    items[0].focus();
                } else if (event.key === 'End') {
                    items[items.length - 1].focus();
                } else if (event.key === 'ArrowDown') {
                    const nextIndex = currentIndex >= 0 ? (currentIndex + 1) % items.length : 0;
                    items[nextIndex].focus();
                } else if (event.key === 'ArrowUp') {
                    const prevIndex = currentIndex > 0 ? currentIndex - 1 : items.length - 1;
                    items[prevIndex].focus();
                }
            }
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown-root]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeTrigger) {
            closeAll(null, true);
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

function initScheduleEventModal() {
    const modal = document.getElementById('schedule-event-modal');
    if (!modal) return;

    const badge = document.getElementById('event-modal-badge');
    const title = document.getElementById('event-modal-title');
    const ruangan = document.getElementById('event-modal-ruangan');
    const tanggal = document.getElementById('event-modal-tanggal');
    const jam = document.getElementById('event-modal-jam');

    const rowKelas = document.getElementById('event-modal-row-kelas');
    const valKelas = document.getElementById('event-modal-kelas');
    const rowPj = document.getElementById('event-modal-row-pj');
    const valPj = document.getElementById('event-modal-pj');
    const rowPerubahan = document.getElementById('event-modal-row-perubahan');
    const valPerubahan = document.getElementById('event-modal-perubahan');
    const rowPeminjam = document.getElementById('event-modal-row-peminjam');
    const valPeminjam = document.getElementById('event-modal-peminjam');
    const rowKeperluan = document.getElementById('event-modal-row-keperluan');
    const valKeperluan = document.getElementById('event-modal-keperluan');
    const privacyNote = document.getElementById('event-modal-privacy-note');

    const toggleRow = (el, show, displayClass = 'flex') => {
        if (!el) return;
        el.classList.toggle('hidden', !show);
        if (displayClass) el.classList.toggle(displayClass, show);
    };

    const badgeStyles = {
        kuliah: 'bg-blue-100 text-blue-800',
        praktikum: 'bg-purple-100 text-purple-800',
        perubahan_sementara: 'bg-orange-100 text-orange-800',
        peminjaman: 'bg-amber-100 text-amber-900',
    };

    document.querySelectorAll('[data-event-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const raw = trigger.getAttribute('data-event-detail');
            if (!raw) return;

            let data;
            try {
                data = JSON.parse(raw);
            } catch {
                return;
            }

            const isBooking = data.jenis === 'peminjaman';

            if (badge) {
                badge.textContent = data.jenis_label || 'Kegiatan';
                badge.className = `inline-flex rounded-md px-2 py-0.5 text-[11px] font-semibold ${badgeStyles[data.jenis] || 'bg-slate-100 text-slate-700'}`;
            }

            if (title) title.textContent = data.judul || 'Detail Jadwal';
            if (ruangan) ruangan.textContent = data.ruangan || '-';
            if (tanggal) tanggal.textContent = data.tanggal || '-';
            if (jam) jam.textContent = data.jam || '-';

            toggleRow(rowKelas, !isBooking && Boolean(data.kelas), 'flex');
            if (valKelas) valKelas.textContent = data.kelas || '-';

            toggleRow(rowPj, !isBooking, 'flex');
            if (valPj) valPj.textContent = data.pj || 'Belum ada PJ';

            toggleRow(rowPerubahan, !isBooking && Boolean(data.keterangan_perubahan), 'block');
            if (valPerubahan) valPerubahan.textContent = data.keterangan_perubahan || '';

            const showBorrower = isBooking && Boolean(data.can_view_borrower);
            toggleRow(rowPeminjam, showBorrower && Boolean(data.peminjam), 'flex');
            if (valPeminjam) valPeminjam.textContent = data.peminjam || '-';

            toggleRow(rowKeperluan, showBorrower && Boolean(data.keperluan), 'block');
            if (valKeperluan) valKeperluan.textContent = data.keperluan || '-';

            toggleRow(privacyNote, isBooking && !showBorrower, 'block');

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
        });
    });
}

function initAvailabilityFormValidation() {
    const form = document.querySelector('[data-availability-form]');
    if (!form) return;

    const dateInput = form.querySelector('[data-availability-date]');
    const startInput = form.querySelector('[data-availability-start]');
    const endInput = form.querySelector('[data-availability-end]');
    const warningBox = form.querySelector('[data-availability-warning]');
    const saturdayNote = form.querySelector('[data-availability-saturday-note]');
    const submitBtn = form.querySelector('[data-availability-submit]');

    const validate = () => {
        let errorMessage = '';
        let isSaturday = false;

        if (dateInput?.value) {
            const [year, month, day] = dateInput.value.split('-').map(Number);
            const selectedDate = new Date(year, month - 1, day);
            const dayOfWeek = selectedDate.getDay();

            if (dayOfWeek === 0) {
                errorMessage = 'Hari Minggu tutup dan tidak dapat dipilih untuk peminjaman (FR-02 & FR-04).';
            } else if (dayOfWeek === 6) {
                isSaturday = true;
            }
        }

        const startVal = startInput?.value || '';
        const endVal = endInput?.value || '';

        if (!errorMessage && startVal && endVal) {
            if (startVal < '06:00' || endVal > '18:00') {
                errorMessage = 'Jam penggunaan harus berada dalam jam operasional 06.00–18.00 WITA.';
            } else if (endVal <= startVal) {
                errorMessage = 'Jam selesai harus lebih akhir dari jam mulai.';
            }
        }

        if (saturdayNote) {
            saturdayNote.classList.toggle('hidden', !isSaturday);
        }

        if (warningBox) {
            warningBox.textContent = errorMessage;
            warningBox.classList.toggle('hidden', !errorMessage);
        }

        if (submitBtn) {
            submitBtn.disabled = Boolean(errorMessage);
        }

        return !errorMessage;
    };

    [dateInput, startInput, endInput].forEach((el) => {
        el?.addEventListener('change', validate);
        el?.addEventListener('input', validate);
    });

    form.addEventListener('submit', (event) => {
        if (!validate()) {
            event.preventDefault();
        }
    });

    validate();
}

function initBookingFormValidation() {
    const form = document.querySelector('[data-booking-form]');
    if (!form) return;

    const roomSelect = form.querySelector('[data-booking-room]');
    const dateInput = form.querySelector('[data-booking-date]');
    const startInput = form.querySelector('[data-booking-start]');
    const endInput = form.querySelector('[data-booking-end]');
    const warningBox = form.querySelector('[data-booking-warning]');
    const submitBtn = form.querySelector('[data-booking-submit]');

    const validate = () => {
        let errorMessage = '';
        const selectedOption = roomSelect?.selectedOptions?.[0];
        const roomJenis = selectedOption?.getAttribute('data-room-jenis') || '';

        if (dateInput?.value) {
            const [year, month, day] = dateInput.value.split('-').map(Number);
            const dayOfWeek = new Date(year, month - 1, day).getDay();

            if (dayOfWeek === 0) {
                errorMessage = 'Hari Minggu tutup dan tidak dapat dipilih untuk peminjaman (FR-02 & FR-09).';
            } else if (dayOfWeek === 6 && roomJenis === 'kelas') {
                errorMessage = 'Ruangan digunakan untuk perkuliahan mahasiswa magister pada hari Sabtu. Silakan pilih laboratorium.';
            }
        }

        const startVal = startInput?.value || '';
        const endVal = endInput?.value || '';

        if (!errorMessage && startVal && endVal) {
            if (startVal < '06:00' || endVal > '18:00') {
                errorMessage = 'Seluruh durasi peminjaman harus berada dalam jam operasional 06.00–18.00 WITA.';
            } else if (endVal <= startVal) {
                errorMessage = 'Jam selesai harus lebih akhir dari jam mulai.';
            }
        }

        if (warningBox) {
            warningBox.textContent = errorMessage;
            warningBox.classList.toggle('hidden', !errorMessage);
        }

        if (submitBtn) {
            submitBtn.disabled = Boolean(errorMessage);
        }

        return !errorMessage;
    };

    [roomSelect, dateInput, startInput, endInput].forEach((el) => {
        el?.addEventListener('change', validate);
        el?.addEventListener('input', validate);
    });

    form.addEventListener('submit', (event) => {
        if (!validate()) {
            event.preventDefault();
        }
    });

    validate();
}

function initCancelBookingModal() {
    const modal = document.getElementById('cancel-booking-modal');
    const form = document.getElementById('cancel-booking-form');
    const summary = document.getElementById('cancel-booking-summary');
    const note = document.getElementById('cancel-booking-note');

    if (!modal || !form) return;

    document.querySelectorAll('[data-cancel-booking-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const url = trigger.getAttribute('data-cancel-url') || '#';
            const room = trigger.getAttribute('data-cancel-room') || 'Ruangan';
            const schedule = trigger.getAttribute('data-cancel-schedule') || '';
            const wasApproved = trigger.getAttribute('data-cancel-approved') === '1';

            form.setAttribute('action', url);

            if (summary) {
                summary.textContent = schedule ? `${room} · ${schedule}` : room;
            }

            if (note) {
                note.textContent = wasApproved
                    ? 'Peminjaman yang sudah disetujui akan berubah menjadi Dibatalkan dan slot waktu langsung dibebaskan kembali.'
                    : 'Pengajuan berstatus Menunggu akan berubah menjadi Dibatalkan dan tidak akan diproses oleh Admin Prodi.';
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
        });
    });
}

function initResignPjModal() {
    const modal = document.getElementById('resign-pj-modal');
    const form = document.getElementById('resign-pj-form');
    const kelasLabel = document.getElementById('resign-pj-kelas');
    const checkbox = document.getElementById('resign-pj-checkbox');
    const submitBtn = document.getElementById('resign-pj-submit');

    if (!modal || !form) return;

    checkbox?.addEventListener('change', () => {
        if (submitBtn) submitBtn.disabled = !checkbox.checked;
    });

    document.querySelectorAll('[data-resign-pj-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            form.setAttribute('action', trigger.getAttribute('data-resign-url') || '#');
            if (kelasLabel) {
                kelasLabel.textContent = trigger.getAttribute('data-resign-kelas') || 'Kelas PJ';
            }
            if (checkbox) checkbox.checked = false;
            if (submitBtn) submitBtn.disabled = true;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
        });
    });
}

function initPjScheduleFormValidation() {
    document.querySelectorAll('[data-pj-schedule-form]').forEach((form) => {
        const roomSelect = form.querySelector('[data-pj-room]');
        const dateInput = form.querySelector('[data-pj-date]');
        const daySelect = form.querySelector('[data-pj-day]');
        const startInput = form.querySelector('[data-pj-start]');
        const endInput = form.querySelector('[data-pj-end]');
        const warningBox = form.querySelector('[data-pj-warning]');
        const submitBtn = form.querySelector('[data-pj-submit]');

        const validate = () => {
            let errorMessage = '';
            const selectedOption = roomSelect?.selectedOptions?.[0];
            const roomJenis = selectedOption?.getAttribute('data-room-jenis') || '';

            if (dateInput?.value) {
                const [year, month, day] = dateInput.value.split('-').map(Number);
                const dayOfWeek = new Date(year, month - 1, day).getDay();

                if (dayOfWeek === 0) {
                    errorMessage = 'Hari Minggu tutup dan tidak dapat dipilih (FR-02).';
                } else if (dayOfWeek === 6 && roomJenis === 'kelas') {
                    errorMessage = 'Ruangan digunakan untuk perkuliahan mahasiswa magister pada hari Sabtu. Pilih laboratorium untuk jadwal hari Sabtu.';
                }
            }

            if (!errorMessage && daySelect?.value === '6' && roomJenis === 'kelas') {
                errorMessage = 'Pada hari Sabtu, ruang kelas A12–A16 digunakan mahasiswa magister. Silakan pilih laboratorium.';
            }

            const startVal = startInput?.value || '';
            const endVal = endInput?.value || '';

            if (!errorMessage && startVal && endVal) {
                if (startVal < '06:00' || endVal > '18:00') {
                    errorMessage = 'Jam pelaksanaan harus berada dalam jam operasional 06.00–18.00 WITA.';
                } else if (endVal <= startVal) {
                    errorMessage = 'Jam selesai harus lebih akhir dari jam mulai.';
                }
            }

            if (warningBox) {
                warningBox.textContent = errorMessage;
                warningBox.classList.toggle('hidden', !errorMessage);
            }

            if (submitBtn) {
                submitBtn.disabled = Boolean(errorMessage);
            }

            return !errorMessage;
        };

        [roomSelect, dateInput, daySelect, startInput, endInput].forEach((el) => {
            el?.addEventListener('change', validate);
            el?.addEventListener('input', validate);
        });

        form.addEventListener('submit', (event) => {
            if (!validate()) {
                event.preventDefault();
            }
        });

        validate();
    });
}

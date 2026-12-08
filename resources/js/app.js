// Feature-detect Popover API polyfill only if needed
if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
    import('@oddbird/popover-polyfill').catch(() => {});
}

document.addEventListener('DOMContentLoaded', () => {
    initResponsiveNavbar();
    initPasswordToggles();
    initAccessibleValidation();
    initConfirmDialogs();
    initAnggotaRepeater();
    initFileSummary();
    initPrintButtons();
    initDoubleSubmitGuard();
});

function initResponsiveNavbar() {
    const header = document.querySelector('.site-header');
    if (!header) return;

    const inner = header.querySelector('.header-inner');
    const menu = header.querySelector('.site-menu');
    if (!inner || !menu) return;

    let lastWidth = inner.getBoundingClientRect().width;

    const syncLayout = () => {
        const wasWide = header.classList.contains('is-wide');
        const wasOpen = !wasWide && menu.matches(':popover-open');

        header.classList.add('is-measuring');
        header.classList.add('is-wide');
        menu.removeAttribute('popover');

        const fits = inner.scrollWidth <= inner.clientWidth + 2;

        if (!fits) {
            header.classList.remove('is-wide');
            menu.setAttribute('popover', 'auto');
            if (wasOpen && typeof menu.showPopover === 'function') {
                try {
                    menu.showPopover();
                } catch (_) {
                    // Ignore if already open
                }
            }
        }

        requestAnimationFrame(() => header.classList.remove('is-measuring'));
    };

    syncLayout();

    if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver((entries) => {
            const currentWidth = entries[0]?.contentRect?.width ?? inner.getBoundingClientRect().width;
            if (header.classList.contains('is-wide') || currentWidth > lastWidth) {
                syncLayout();
            }
            lastWidth = currentWidth;
        });
        ro.observe(inner);
    } else {
        window.addEventListener('resize', syncLayout);
    }
}

function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-toggle-password');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;

            const isShown = input.type === 'text';
            input.type = isShown ? 'password' : 'text';
            btn.setAttribute('aria-pressed', isShown ? 'false' : 'true');
            btn.setAttribute('aria-label', isShown ? 'Tampilkan password' : 'Sembunyikan password');

            const labelSpan = btn.querySelector('[data-toggle-label]');
            if (labelSpan) {
                labelSpan.textContent = isShown ? 'Lihat' : 'Tutup';
            }
        });
    });
}

function initAccessibleValidation() {
    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.classList.add('visually-hidden');
    document.body.append(announcer);

    let announceTimer;
    let announcedField;
    const flagged = new WeakSet();
    const announced = new WeakSet();
    const supportsUserInvalid = typeof CSS !== 'undefined' && CSS.supports && CSS.supports('selector(:user-invalid)');
    const dirtyState = new WeakMap();

    const linkError = (el, shown) => {
        const errorId = el.dataset.error;
        if (!errorId) return;
        const ids = (el.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((id) => id && id !== errorId);
        if (shown) ids.push(errorId);
        if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
        else el.removeAttribute('aria-describedby');
    };

    const announceError = (el) => {
        const error = el.dataset.error ? document.getElementById(el.dataset.error) : null;
        if (!error) return;
        const label = el.labels?.[0] ? `${el.labels[0].textContent.trim()}: ` : '';
        clearTimeout(announceTimer);
        announcer.textContent = '';
        announcedField = el;
        announceTimer = setTimeout(() => {
            announcer.textContent = label + error.textContent.replace(/\s+/g, ' ').trim();
        }, 450);
    };

    const syncAria = (el, shouldAnnounce = false) => {
        if (!el.matches?.('input, select, textarea')) return;

        let invalid = false;
        if (supportsUserInvalid) {
            invalid = el.matches(':user-invalid');
        } else {
            const st = dirtyState.get(el);
            invalid = Boolean(st?.hasBlurred && !el.validity.valid);
            el.classList.toggle('user-invalid-fallback', invalid);
        }

        if (invalid) {
            if (shouldAnnounce && !announced.has(el)) {
                announceError(el);
                announced.add(el);
            }
            el.setAttribute('aria-invalid', 'true');
            linkError(el, true);
            flagged.add(el);
        } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
            el.setAttribute('aria-invalid', 'false');
            linkError(el, false);
            flagged.delete(el);
            announced.delete(el);
            if (announcedField === el) {
                clearTimeout(announceTimer);
                announcer.textContent = '';
            }
        }
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => {
        if (!el.hasAttribute('aria-invalid')) {
            el.setAttribute('aria-invalid', 'false');
        }
    });

    document.addEventListener(
        'blur',
        (e) => {
            const el = e.target;
            if (!el.matches?.('input, select, textarea')) return;
            const st = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
            st.hasBlurred = true;
            dirtyState.set(el, st);
            syncAria(el, true);
        },
        true
    );

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!el.matches?.('input, select, textarea')) return;
        const st = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
        st.hasInteracted = true;
        dirtyState.set(el, st);
        if (el.hasAttribute('aria-invalid')) syncAria(el, false);
    });

    document.addEventListener(
        'change',
        (e) => {
            const el = e.target;
            if (!el.matches?.('input, select, textarea')) return;
            const st = dirtyState.get(el) || { hasInteracted: false, hasBlurred: false };
            st.hasInteracted = true;
            st.hasBlurred = true;
            dirtyState.set(el, st);
            syncAria(el, true);
        },
        true
    );

    document.addEventListener(
        'invalid',
        (e) => {
            const el = e.target;
            dirtyState.set(el, { hasInteracted: true, hasBlurred: true });
            announced.add(el);
            syncAria(el, false);
        },
        true
    );
}

function initConfirmDialogs() {
    const dialog = document.getElementById('siap-confirm-dialog');
    if (!dialog) return;

    const titleEl = dialog.querySelector('[data-dialog-title]');
    const messageEl = dialog.querySelector('[data-dialog-message]');
    const confirmBtn = dialog.querySelector('[data-dialog-confirm]');
    let pendingForm = null;

    // Fallback light dismiss if closedBy is not supported
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        const outside = (e) => {
            const r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
            pressedOutside = outside(e);
        });
        dialog.addEventListener('pointerup', (e) => {
            if (pressedOutside && outside(e)) {
                dialog.close('');
            }
        });
    }

    document.querySelectorAll('form[data-confirm-message]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }
            e.preventDefault();
            pendingForm = form;
            if (titleEl) {
                titleEl.textContent = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
            }
            if (messageEl) {
                messageEl.textContent = form.dataset.confirmMessage || 'Apakah Anda yakin ingin melanjutkan?';
            }
            if (confirmBtn) {
                confirmBtn.textContent = form.dataset.confirmAction || 'Ya, Lanjutkan';
            }
            dialog.showModal();
        });
    });

    dialog.addEventListener('close', () => {
        const val = dialog.returnValue;
        dialog.returnValue = '';
        if (val === 'confirm' && pendingForm) {
            pendingForm.dataset.confirmed = 'true';
            pendingForm.requestSubmit();
        }
        pendingForm = null;
    });
}

function initAnggotaRepeater() {
    const container = document.querySelector('[data-anggota-list]');
    const addBtn = document.querySelector('[data-anggota-add]');
    const template = document.getElementById('anggota-row-template');
    const summaryEl = document.querySelector('[data-peserta-total]');
    const bidangSelect = document.getElementById('bidang_id');

    if (!container || !addBtn || !template) return;

    const updateTotal = () => {
        const rows = container.querySelectorAll('[data-anggota-row]').length;
        const total = 1 + rows;
        if (summaryEl) {
            summaryEl.textContent = `${total} orang (1 Pendaftar + ${rows} Anggota)`;
        }

        if (bidangSelect) {
            const selectedOpt = bidangSelect.options[bidangSelect.selectedIndex];
            const sisa = selectedOpt ? Number(selectedOpt.dataset.sisa ?? -1) : -1;
            const warning = document.querySelector('[data-kuota-warning]');
            if (warning) {
                if (sisa >= 0 && total > sisa) {
                    warning.textContent = `Perhatian: Jumlah peserta (${total}) melebihi sisa kuota bidang terpilih (${sisa}).`;
                    warning.classList.remove('hidden');
                } else {
                    warning.textContent = '';
                    warning.classList.add('hidden');
                }
            }
        }
    };

    const reindexRows = () => {
        container.querySelectorAll('[data-anggota-row]').forEach((row, idx) => {
            const badge = row.querySelector('[data-anggota-number]');
            if (badge) badge.textContent = `Anggota #${idx + 1}`;
            row.querySelectorAll('[data-field]').forEach((input) => {
                const field = input.getAttribute('data-field');
                input.name = `anggota[${idx}][${field}]`;
                input.id = `anggota_${idx}_${field}`;
            });
            row.querySelectorAll('label[data-for-field]').forEach((lbl) => {
                const field = lbl.getAttribute('data-for-field');
                lbl.setAttribute('for', `anggota_${idx}_${field}`);
            });
        });
        updateTotal();
    };

    addBtn.addEventListener('click', () => {
        const count = container.querySelectorAll('[data-anggota-row]').length;
        if (count >= 10) return;
        const fragment = template.content.cloneNode(true);
        container.appendChild(fragment);
        reindexRows();
        const lastRow = container.lastElementChild;
        lastRow?.querySelector('input')?.focus();
    });

    container.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('[data-anggota-remove]');
        if (!removeBtn) return;
        removeBtn.closest('[data-anggota-row]')?.remove();
        reindexRows();
    });

    bidangSelect?.addEventListener('change', updateTotal);
    reindexRows();
}

function initFileSummary() {
    document.querySelectorAll('input[type="file"][data-file-preview]').forEach((input) => {
        const targetId = input.getAttribute('data-file-preview');
        const label = targetId ? document.getElementById(targetId) : null;
        if (!label) return;

        input.addEventListener('change', () => {
            const file = input.files?.[0];
            if (!file) {
                label.textContent = 'Belum ada berkas dipilih';
                return;
            }
            const sizeKb = Math.max(1, Math.round(file.size / 1024));
            label.textContent = `${file.name} (${sizeKb} KB)`;
        });
    });
}

function initPrintButtons() {
    document.querySelectorAll('[data-print-report]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });
}

function initDoubleSubmitGuard() {
    document.querySelectorAll('form:not([data-allow-multi-submit])').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmMessage && form.dataset.confirmed !== 'true') {
                return;
            }
            if (form.checkValidity() && !e.defaultPrevented) {
                const submitBtns = form.querySelectorAll('button[type="submit"]');
                submitBtns.forEach((btn) => {
                    btn.dataset.originalText = btn.textContent;
                    btn.disabled = true;
                });
            }
        });
    });
}

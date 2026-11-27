(function () {
    const app = document.getElementById('plateHistorialApp');
    if (!app) return;

    const searchForm = document.getElementById('plateSearchForm');
    const plateInput = document.getElementById('plate_query');
    const notFoundPanel = document.getElementById('plateNotFound');
    const resultsPanel = document.getElementById('plateResults');
    const notFoundLabel = document.getElementById('plateNotFoundLabel');
    const btnEnsurePlate = document.getElementById('btnEnsurePlate');
    const interactionForm = document.getElementById('plateInteractionForm');
    const clientForm = document.getElementById('plateClientForm');
    const toast = document.getElementById('historialToast');
    const noteForm = document.getElementById('plateNoteForm');
    const btnToggleNote = document.getElementById('btnTogglePlateNote');
    const btnCancelNote = document.getElementById('btnCancelPlateNote');
    const notesList = document.getElementById('plateNotesList');
    const notesEmpty = document.getElementById('plateNotesEmpty');
    const notesAlert = document.getElementById('plateNotesAlert');
    const notesAlertList = document.getElementById('plateNotesAlertList');
    const notesAlertCount = document.getElementById('plateNotesAlertCount');

    let currentPlate = '';

    function showToast(msg, isError) {
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.toggle('is-error', !!isError);
        toast.classList.remove('historial-hidden');
        setTimeout(() => toast.classList.add('historial-hidden'), 3200);
    }

    function fmtDateTime(iso) {
        if (!iso) return '—';
        const d = new Date(iso.replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return iso;
        return d.toLocaleString('es-CR', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function fmtColones(n) {
        if (n == null || n === '') return '';
        return '₡' + Number(n).toLocaleString('es-CR', { maximumFractionDigits: 0 });
    }

    function fmtDate(ymd) {
        if (!ymd) return '—';
        const d = new Date(`${ymd}T00:00:00`);
        if (Number.isNaN(d.getTime())) return ymd;
        return d.toLocaleDateString('es-CR', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function hideAll() {
        notFoundPanel?.classList.add('historial-hidden');
        resultsPanel?.classList.add('historial-hidden');
        currentPlate = '';
        window.BoletaHistorial?.onPlateHidden?.();
    }

    let editingBirthday = false;
    let lastBirthday = null;

    function applyBirthdayUi() {
        const birthday = lastBirthday || {};
        const hasDate = birthday.has_date === true;
        const showForm = !hasDate || editingBirthday;

        const form = document.getElementById('loyaltyBirthForm');
        const dateInput = document.getElementById('loyalty_birth_date');
        const submitBtn = document.getElementById('loyaltyBirthSubmit');
        const cancelBtn = document.getElementById('loyaltyBirthCancel');
        const editBtn = document.getElementById('loyaltyEditBirthBtn');
        const redeemBtn = document.getElementById('loyaltyRedeemBtn');
        const dateLine = document.getElementById('loyaltyBirthDateLine');
        const card = document.getElementById('loyaltyBirthdayCard');

        form?.classList.toggle('historial-hidden', !showForm);
        cancelBtn?.classList.toggle('historial-hidden', !hasDate || !editingBirthday);
        editBtn?.classList.toggle('historial-hidden', !hasDate || editingBirthday);
        redeemBtn?.classList.toggle('historial-hidden', !birthday.can_redeem);
        if (submitBtn) submitBtn.textContent = hasDate ? 'Guardar cambios' : 'Agregar cumpleanos';
        if (dateInput && showForm) dateInput.value = birthday.birth_date || '';

        if (dateLine) {
            dateLine.classList.toggle('historial-hidden', !hasDate);
            dateLine.textContent = hasDate ? `Cumpleanos: ${fmtDate(birthday.birth_date)}` : '';
        }

        if (card) card.dataset.state = birthday.status || 'sin_fecha';

        const headline = document.getElementById('loyaltyBirthdayHeadline');
        if (headline) headline.textContent = birthday.headline || 'Lavada de cumpleanos';

        const detail = document.getElementById('loyaltyBirthdayDetail');
        if (detail) detail.textContent = birthday.detail || '';

        const state = document.getElementById('loyaltyBirthdayState');
        if (state) state.textContent = birthday.state_label || '';
    }

    function rewardText(reward) {
        if (!reward || reward.type === 'none') return 'Sin premio';
        return reward.type === 'free' ? 'GRATIS' : reward.label;
    }

    function renderLoyalty(loyalty) {
        const panel = document.querySelector('.loyalty-panel');
        if (!panel || !loyalty) return;

        const setText = (id, value) => {
            const el = document.getElementById(id);
            if (el) el.textContent = value;
        };

        setText('loyaltyWashCount', String(loyalty.wash_count ?? 0));
        setText('loyaltyNextWashNumber', `#${loyalty.next_wash_number ?? 1}`);

        const previous = loyalty.previous_wash_count ?? 0;
        setText(
            'loyaltyProgramNote',
            `Cuenta desde el ${loyalty.program_start_label || ''}${previous > 0 ? ` · ${previous} lavada${previous === 1 ? '' : 's'} anteriores no cuentan` : ''}`
        );

        const nextWashReward = loyalty.next_wash_reward || {};
        setText('loyaltyNextWashReward', rewardText(nextWashReward));
        const nextBox = document.getElementById('loyaltyNextWashBox');
        if (nextBox) {
            nextBox.classList.remove('is-free', 'is-discount');
            if (nextWashReward.type === 'free') nextBox.classList.add('is-free');
            if (nextWashReward.type === 'discount_50') nextBox.classList.add('is-discount');
        }

        const next = loyalty.next_reward || {};
        setText(
            'loyaltyNextReward',
            next.wash_number
                ? `Lavada #${next.wash_number} · ${rewardText(next)}${next.washes_left > 0 ? ` (faltan ${next.washes_left})` : ''}`
                : '—'
        );

        const banner = document.getElementById('loyaltyBanner');
        if (banner) {
            let msg = '';
            let cls = '';
            if (nextWashReward.type === 'free') {
                msg = `🎁 Esta lavada (#${loyalty.next_wash_number}) es GRATIS por lealtad.`;
                cls = 'is-free';
            } else if (nextWashReward.type === 'discount_50') {
                msg = `🏷️ Esta lavada (#${loyalty.next_wash_number}) tiene 50% de descuento. Indicalo al cobrar, no se aplica automatico.`;
                cls = 'is-discount';
            }
            banner.className = `loyalty-banner${cls ? ` ${cls}` : ''}${msg ? '' : ' historial-hidden'}`;
            banner.textContent = msg;
        }

        lastBirthday = loyalty.birthday || {};
        editingBirthday = false;
        applyBirthdayUi();

        const rules = document.getElementById('loyaltyRulesList');
        if (rules) {
            rules.innerHTML = (loyalty.rules || []).map((r) => `<li>${escapeHtml(r)}</li>`).join('');
        }
    }

    function noteServicesHtml(note) {
        const services = note.services || [];
        if (services.length === 0) return '';
        const chips = services
            .map((s) => `<span class="plate-note-service">${escapeHtml(s.name)}</span>`)
            .join('');
        return `<div class="plate-note-services">${chips}</div>`;
    }

    function noteDateBadge(note) {
        if (!note.is_active) return '<span class="plate-note-badge is-done">Desactivada</span>';
        if (note.is_overdue) return '<span class="plate-note-badge is-overdue">Fecha vencida</span>';
        if (note.is_due) return '<span class="plate-note-badge is-due">Es hoy</span>';
        return '<span class="plate-note-badge is-future">Pendiente</span>';
    }

    function renderNotes(notes) {
        if (!notesList) return;
        notesList.innerHTML = '';
        const items = notes || [];
        if (items.length === 0) {
            notesEmpty?.classList.remove('historial-hidden');
            return;
        }
        notesEmpty?.classList.add('historial-hidden');
        items.forEach((note) => {
            const el = document.createElement('article');
            el.className = `plate-note-item${note.is_active ? '' : ' is-inactive'}`;
            let action = '';
            if (note.can_deactivate) {
                action = `<button type="button" class="btn-link plate-note-off" data-id="${note.id}">Desactivar</button>`;
            } else if (note.is_active) {
                action = `<span class="muted small">Se podra desactivar el ${escapeHtml(fmtDate(note.remind_on))}</span>`;
            } else {
                action = `<button type="button" class="btn-link plate-note-on" data-id="${note.id}">Reactivar</button>`;
            }
            el.innerHTML = `
                <div class="plate-note-main">
                    <div class="plate-note-head">
                        <time>${escapeHtml(fmtDate(note.remind_on))}</time>
                        ${noteDateBadge(note)}
                    </div>
                    <p>${escapeHtml(note.note)}</p>
                    ${noteServicesHtml(note)}
                </div>
                <div class="plate-note-actions">${action}</div>
            `;
            notesList.appendChild(el);
        });
    }

    function renderDueAlert(notes) {
        if (!notesAlert || !notesAlertList) return;
        const items = notes || [];
        if (items.length === 0) {
            notesAlert.classList.add('historial-hidden');
            notesAlertList.innerHTML = '';
            return;
        }
        if (notesAlertCount) notesAlertCount.textContent = String(items.length);
        notesAlertList.innerHTML = '';
        items.forEach((note) => {
            const el = document.createElement('article');
            el.className = `plate-note-alert-item${note.is_overdue ? ' is-overdue' : ''}`;
            el.innerHTML = `
                <div class="plate-note-alert-main">
                    <div class="plate-note-head">
                        <span class="plate-tag plate-tag-sm">${escapeHtml(note.plate_display)}</span>
                        <time>${escapeHtml(fmtDate(note.remind_on))}</time>
                        ${noteDateBadge(note)}
                    </div>
                    <p>${escapeHtml(note.note)}</p>
                    ${noteServicesHtml(note)}
                </div>
                <div class="plate-note-actions">
                    <button type="button" class="btn-link plate-note-alert-open" data-plate="${escapeHtml(note.plate_display)}">Ver placa</button>
                    <button type="button" class="btn-link plate-note-off" data-id="${note.id}">Desactivar</button>
                </div>
            `;
            notesAlertList.appendChild(el);
        });
        notesAlert.classList.remove('historial-hidden');
    }

    async function loadDueNotes() {
        try {
            const res = await fetch('plate_api.php?action=due_notes');
            const data = await res.json();
            if (data.ok) renderDueAlert(data.notes);
        } catch (err) {
            /* la alerta es informativa: si falla, no bloquea la busqueda */
        }
    }

    function renderHistory(data) {
        currentPlate = data.plate.display;
        window.renderPlateHistory = renderHistory;
        const hiddenPlates = [
            interactionForm?.querySelector('#interaction_plate'),
            clientForm?.querySelector('#client_plate'),
            noteForm?.querySelector('#note_plate'),
            document.getElementById('loyalty_plate'),
        ];
        hiddenPlates.forEach((el) => {
            if (el) el.value = currentPlate;
        });

        const badge = document.getElementById('resultPlateBadge');
        if (badge) {
            badge.innerHTML = `<span class="plate-tag">${data.plate.display}</span>${data.plate.vehicle_label ? `<span class="plate-vehicle">${data.plate.vehicle_label}</span>` : ''}`;
        }

        const statsEl = document.getElementById('resultStats');
        if (statsEl) {
            statsEl.innerHTML = `
                <div class="stat-box"><span class="stat-num">${data.stats.wash_count}</span><span class="stat-lbl">Lavados</span></div>
                <div class="stat-box"><span class="stat-num">${data.stats.approach_count}</span><span class="stat-lbl">Acercamientos</span></div>
                <div class="stat-box"><span class="stat-lbl">Ultimo servicio</span><span class="stat-val">${fmtDateTime(data.stats.last_service_at)}</span></div>
                <div class="stat-box"><span class="stat-lbl">Ultima interaccion</span><span class="stat-val">${fmtDateTime(data.stats.last_interaction_at)}</span></div>
            `;
        }

        const clientBlock = document.getElementById('resultClientBlock');
        const clientName = document.getElementById('resultClientName');
        const clientContact = document.getElementById('resultClientContact');
        if (data.client) {
            clientBlock?.classList.remove('historial-hidden');
            if (clientName) clientName.textContent = data.client.full_name || 'Sin nombre';
            if (clientContact) {
                const parts = [data.client.email, data.client.phone].filter(Boolean);
                clientContact.textContent = parts.join(' · ') || 'Sin contacto';
            }
            if (document.getElementById('client_full_name')) document.getElementById('client_full_name').value = data.client.full_name || '';
            if (document.getElementById('client_email')) document.getElementById('client_email').value = data.client.email || '';
            if (document.getElementById('client_phone')) document.getElementById('client_phone').value = data.client.phone || '';
        } else {
            clientBlock?.classList.add('historial-hidden');
        }
        if (document.getElementById('client_vehicle_label')) {
            document.getElementById('client_vehicle_label').value = data.plate.vehicle_label || '';
        }

        renderLoyalty(data.loyalty);
        renderNotes(data.notes);

        const timeline = document.getElementById('plateTimeline');
        const empty = document.getElementById('plateTimelineEmpty');
        if (timeline) {
            timeline.innerHTML = '';
            if (!data.timeline || data.timeline.length === 0) {
                empty?.classList.remove('historial-hidden');
            } else {
                empty?.classList.add('historial-hidden');
                data.timeline.forEach((item) => {
                    const el = document.createElement('article');
                    el.className = `timeline-item timeline-${item.type}`;
                    const amount = item.amount != null ? `<span class="timeline-amount">${fmtColones(item.amount)}</span>` : '';
                    let actions = '';
                    if (item.type === 'boleta' && item.ticket_id) {
                        actions = `<div class="timeline-actions">
                            <a href="boleta_view.php?id=${item.ticket_id}&resumen=1&staff=1" class="btn-link">Ver boleta</a>
                            ${item.ticket_status && item.ticket_status !== 'entregado' && item.ticket_status !== 'cancelado' && window.BoletaHistorial
                                ? `<button type="button" class="btn-link timeline-checkout" data-id="${item.ticket_id}" data-num="${item.ticket_number || ''}">Registrar entrega</button>`
                                : ''}
                        </div>`;
                    }
                    el.innerHTML = `
                        <div class="timeline-dot"></div>
                        <div class="timeline-body">
                            <div class="timeline-head">
                                <strong>${item.title}</strong>
                                <time>${fmtDateTime(item.at)}</time>
                            </div>
                            ${item.detail ? `<p>${item.detail}</p>` : ''}
                            ${item.meta ? `<p class="timeline-meta">${item.meta}</p>` : ''}
                            ${amount}
                            ${actions}
                        </div>
                    `;
                    el.querySelector('.timeline-checkout')?.addEventListener('click', (ev) => {
                        const btn = ev.currentTarget;
                        window.BoletaHistorial?.openCheckout(Number(btn.dataset.id), btn.dataset.num);
                    });
                    timeline.appendChild(el);
                });
            }
        }

        notifyBoletaPlateReady(currentPlate, data);
    }

    function notifyBoletaPlateReady(plate, data) {
        if (window.BoletaHistorial?.onPlateReady) {
            window.BoletaHistorial.onPlateReady(plate, data);
        } else {
            window.__pendingBoletaPlate = { plate, data, ready: true };
        }
    }

    window.getHistorialPlate = () => currentPlate || document.getElementById('plate_query')?.value?.trim() || '';

    async function apiSearch(plate) {
        const res = await fetch(`plate_api.php?action=search&plate=${encodeURIComponent(plate)}`);
        return res.json();
    }

    async function apiPost(action, formData) {
        formData.append('action', action);
        const res = await fetch('plate_api.php', { method: 'POST', body: formData });
        return res.json();
    }

    searchForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const plate = plateInput?.value.trim() || '';
        if (!plate) return;
        hideAll();
        try {
            const data = await apiSearch(plate);
            if (!data.ok) {
                showToast(data.error || 'Error al buscar', true);
                return;
            }
            if (!data.found) {
                notFoundLabel.textContent = data.plate_query || plate;
                notFoundPanel?.classList.remove('historial-hidden');
                currentPlate = data.plate_query || plate;
                window.BoletaHistorial?.onPlateHidden?.();
                return;
            }
            resultsPanel?.classList.remove('historial-hidden');
            renderHistory(data);
        } catch (err) {
            showToast('No se pudo conectar. Intenta de nuevo.', true);
        }
    });

    btnEnsurePlate?.addEventListener('click', async () => {
        const fd = new FormData();
        fd.append('plate', currentPlate || plateInput?.value.trim() || '');
        try {
            const data = await apiPost('ensure_plate', fd);
            if (data.ok && data.history) {
                notFoundPanel?.classList.add('historial-hidden');
                resultsPanel?.classList.remove('historial-hidden');
                renderHistory(data.history);
                showToast('Placa registrada.');
            } else {
                showToast(data.error || 'Error', true);
            }
        } catch (e) {
            showToast('Error de conexion', true);
        }
    });

    interactionForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(interactionForm);
        fd.set('plate', currentPlate);
        try {
            const data = await apiPost('add_interaction', fd);
            if (data.ok && data.history) {
                renderHistory(data.history);
                interactionForm.querySelector('#interaction_notes').value = '';
                showToast(data.message || 'Guardado');
            } else {
                showToast(data.error || 'Error', true);
            }
        } catch (err) {
            showToast('Error al guardar', true);
        }
    });

    clientForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(clientForm);
        fd.set('plate', currentPlate);
        try {
            const data = await apiPost('register_client', fd);
            if (data.ok && data.history) {
                renderHistory(data.history);
                showToast(data.message || 'Cliente actualizado');
            } else {
                showToast(data.error || 'Error', true);
            }
        } catch (err) {
            showToast('Error al guardar', true);
        }
    });

    function todayInput() {
        const now = new Date();
        const off = now.getTimezoneOffset();
        return new Date(now.getTime() - off * 60000).toISOString().slice(0, 10);
    }

    function toggleNoteForm(show) {
        if (!noteForm) return;
        noteForm.classList.toggle('historial-hidden', !show);
        if (show) {
            const dateInput = document.getElementById('note_remind_on');
            if (dateInput && !dateInput.value) dateInput.value = todayInput();
            document.getElementById('note_text')?.focus();
        }
    }

    btnToggleNote?.addEventListener('click', () => {
        toggleNoteForm(noteForm?.classList.contains('historial-hidden'));
    });

    btnCancelNote?.addEventListener('click', () => toggleNoteForm(false));

    noteForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(noteForm);
        fd.set('plate', currentPlate);
        try {
            const data = await apiPost('add_note', fd);
            if (data.ok) {
                if (data.history) renderHistory(data.history);
                renderDueAlert(data.due_notes);
                noteForm.reset();
                toggleNoteForm(false);
                showToast(data.message || 'Nota guardada');
            } else {
                showToast(data.error || 'Error al guardar la nota', true);
            }
        } catch (err) {
            showToast('Error al guardar la nota', true);
        }
    });

    async function updateNoteState(action, noteId) {
        const fd = new FormData();
        fd.append('note_id', String(noteId));
        fd.append('plate', currentPlate);
        try {
            const data = await apiPost(action, fd);
            if (data.ok) {
                if (data.history) renderHistory(data.history);
                renderDueAlert(data.due_notes);
                showToast(data.message || 'Nota actualizada');
            } else {
                showToast(data.error || 'Error al actualizar la nota', true);
            }
        } catch (err) {
            showToast('Error al actualizar la nota', true);
        }
    }

    document.addEventListener('click', (e) => {
        const off = e.target.closest('.plate-note-off');
        if (off) {
            updateNoteState('deactivate_note', Number(off.dataset.id));
            return;
        }
        const on = e.target.closest('.plate-note-on');
        if (on) {
            updateNoteState('reactivate_note', Number(on.dataset.id));
            return;
        }
        const open = e.target.closest('.plate-note-alert-open');
        if (open && plateInput) {
            plateInput.value = open.dataset.plate || '';
            searchForm?.requestSubmit();
        }
    });

    document.getElementById('loyaltyEditBirthBtn')?.addEventListener('click', () => {
        editingBirthday = true;
        applyBirthdayUi();
        document.getElementById('loyalty_birth_date')?.focus();
    });

    document.getElementById('loyaltyBirthCancel')?.addEventListener('click', () => {
        editingBirthday = false;
        applyBirthdayUi();
    });

    document.getElementById('loyaltyBirthForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        fd.set('plate', currentPlate);
        try {
            const data = await apiPost('set_birth_date', fd);
            if (data.ok && data.history) {
                renderHistory(data.history);
                showToast(data.message || 'Cumpleanos registrado');
            } else {
                showToast(data.error || 'Error al guardar el cumpleanos', true);
            }
        } catch (err) {
            showToast('Error al guardar el cumpleanos', true);
        }
    });

    document.getElementById('loyaltyRedeemBtn')?.addEventListener('click', async () => {
        const fd = new FormData();
        fd.append('plate', currentPlate);
        try {
            const data = await apiPost('redeem_birthday', fd);
            if (data.ok && data.history) {
                renderHistory(data.history);
                showToast(data.message || 'Beneficio marcado como usado');
            } else {
                showToast(data.error || 'No se pudo marcar el beneficio', true);
            }
        } catch (err) {
            showToast('Error de conexion', true);
        }
    });

    loadDueNotes();

    const urlPlate = new URLSearchParams(window.location.search).get('placa');
    if (urlPlate && plateInput) {
        plateInput.value = urlPlate;
        searchForm?.requestSubmit();
    }
})();

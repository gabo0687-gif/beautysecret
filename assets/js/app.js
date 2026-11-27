document.querySelectorAll('form.confirm').forEach((formEl) => {
    formEl.addEventListener('submit', (event) => {
        if (!confirm('¿Confirmar esta accion?')) {
            event.preventDefault();
        }
    });
});

document.querySelectorAll('.modal-trigger').forEach((btn) => {
    btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-modal-target');
        const modal = document.getElementById(target);
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
    });
});

document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-modal-close');
        const modal = document.getElementById(target);
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    });
});

document.querySelectorAll('.modal-overlay').forEach((overlay) => {
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            overlay.classList.remove('is-open');
            overlay.setAttribute('aria-hidden', 'true');
        }
    });
});

document.querySelectorAll('.modal-overlay[data-auto-open="1"]').forEach((modal) => {
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
});

const dateInput = document.getElementById('booking_date');
const slotsContainer = document.getElementById('availableSlots');
const slotStatus = document.getElementById('slotStatus');
const selectedTimeInput = document.getElementById('selected_time');
const startDateTimeInput = document.getElementById('start_datetime');
const bookingForm = document.getElementById('clientBookingForm');
const bookingTotalBox = document.getElementById('bookingTotalBox');

document.querySelectorAll('#bookingModal .booking-accordion-toggle').forEach((btn) => {
    btn.addEventListener('click', () => {
        const category = btn.closest('.booking-service-category');
        if (!category) return;
        const open = category.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});
const internalDateInput = document.getElementById('internal_booking_date');
const internalSlotsContainer = document.getElementById('internal_available_slots');
const internalSlotStatus = document.getElementById('internal_slot_status');
const internalSelectedTimeInput = document.getElementById('internal_selected_time');
const internalStartDateTimeInput = document.getElementById('internal_start_datetime');
const internalForm = document.getElementById('internalAppointmentForm');
const clientFullNameInput = document.getElementById('client_full_name');
const clientEmailInput = document.getElementById('client_email');
const clientPhoneInput = document.getElementById('client_phone');
const clientMatchHint = document.getElementById('client_match_hint');

function resetSlots(message) {
    if (!slotsContainer || !slotStatus || !selectedTimeInput || !startDateTimeInput) return;
    slotsContainer.innerHTML = '';
    slotStatus.textContent = message;
    selectedTimeInput.value = '';
    startDateTimeInput.value = '';
}

function buildSlots(slots, date) {
    if (!slotsContainer || !slotStatus || !selectedTimeInput || !startDateTimeInput) return;
    slotsContainer.innerHTML = '';
    if (!slots.length) {
        slotStatus.textContent = 'No hay horarios disponibles para esa combinacion.';
        return;
    }
    slotStatus.textContent = 'Selecciona un horario disponible:';
    slots.forEach((time) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn';
        btn.textContent = time;
        btn.addEventListener('click', () => {
            document.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('selected'));
            btn.classList.add('selected');
            selectedTimeInput.value = time;
            startDateTimeInput.value = `${date} ${time}:00`;
        });
        slotsContainer.appendChild(btn);
    });
}

function getBookingServiceIdsFromQty() {
    const ids = [];
    if (!bookingForm) return ids;
    bookingForm.querySelectorAll('.service-qty-input').forEach((input) => {
        const qty = Math.max(0, parseInt(input.value, 10) || 0);
        const match = input.name.match(/\[(\d+)\]/);
        if (!match) return;
        for (let i = 0; i < qty; i++) {
            ids.push(match[1]);
        }
    });
    return ids;
}

function getBookingQtyTotal() {
    let n = 0;
    if (!bookingForm) return n;
    bookingForm.querySelectorAll('.service-qty-input').forEach((input) => {
        n += Math.max(0, parseInt(input.value, 10) || 0);
    });
    return n;
}

function bindQtyControls() {
    if (!bookingForm) return;
    bookingForm.querySelectorAll('.booking-service-item').forEach((row) => {
        const input = row.querySelector('.service-qty-input');
        const minus = row.querySelector('.booking-qty-minus');
        const plus = row.querySelector('.booking-qty-plus');
        if (!input || !minus || !plus) return;
        minus.addEventListener('click', () => {
            input.value = String(Math.max(0, (parseInt(input.value, 10) || 0) - 1));
            updateBookingTotals();
            loadAvailability();
        });
        plus.addEventListener('click', () => {
            const max = parseInt(input.max, 10) || 20;
            input.value = String(Math.min(max, (parseInt(input.value, 10) || 0) + 1));
            updateBookingTotals();
            loadAvailability();
        });
        input.addEventListener('change', () => {
            const max = parseInt(input.max, 10) || 20;
            let v = Math.max(0, parseInt(input.value, 10) || 0);
            if (v > max) v = max;
            input.value = String(v);
            updateBookingTotals();
            loadAvailability();
        });
    });
}

function formatColones(amount) {
    return '₡' + Number(amount).toLocaleString('es-CR', { maximumFractionDigits: 0 });
}

function updateBookingTotals() {
    if (!bookingTotalBox || !bookingForm) return;
    let total = 0;
    let minutes = 0;
    let count = 0;
    const summaryParts = [];
    bookingForm.querySelectorAll('.service-qty-input').forEach((input) => {
        const qty = Math.max(0, parseInt(input.value, 10) || 0);
        const row = input.closest('.booking-service-item');
        if (qty === 0) {
            row?.classList.remove('is-selected');
            return;
        }
        row?.classList.add('is-selected');
        total += Number(input.dataset.price || 0) * qty;
        minutes += Number(input.dataset.duration || 0) * qty;
        count += qty;
        const label = input.dataset.label || 'Servicio';
        summaryParts.push(qty > 1 ? `${label} x${qty}` : label);
    });
    if (count === 0) {
        bookingTotalBox.innerHTML = '<span>Agrega al menos un servicio con +</span>';
        bookingTotalBox.classList.remove('has-total');
        return;
    }
    bookingTotalBox.classList.add('has-total');
    bookingTotalBox.innerHTML = `
        <div><strong>${count}</strong> servicio(s) en tu reserva</div>
        <div class="booking-total-line"><span>Total estimado</span><strong>${formatColones(total)}</strong></div>
        <div class="booking-total-line"><span>Duración estimada</span><strong>${minutes} min</strong></div>
        <p class="booking-total-names">${summaryParts.join(' · ')}</p>
    `;
}

async function loadAvailability() {
    if (!dateInput) return;
    const serviceIds = getBookingServiceIdsFromQty();
    const date = dateInput.value;

    if (!serviceIds.length || !date) {
        resetSlots('Selecciona servicios (cantidad) y fecha para cargar horarios.');
        return;
    }

    resetSlots('Cargando horarios...');
    try {
        const url = `available_slots.php?all_staff=1&service_ids=${encodeURIComponent(serviceIds.join(','))}&date=${encodeURIComponent(date)}`;
        const response = await fetch(url);
        const data = await response.json();
        const slots = Array.isArray(data.slots) ? data.slots : [];
        buildSlots(slots, date);
        if (slots.length && data.duration_minutes) {
            const cupos = data.parallel_capacity || 2;
            slotStatus.textContent = `Duración ${data.duration_minutes} min · hasta ${cupos} vehículos por horario. Elige un horario:`;
        }
    } catch (error) {
        resetSlots('No se pudieron cargar los horarios, intenta de nuevo.');
    }
}

if (dateInput) {
    dateInput.addEventListener('change', loadAvailability);
}

if (bookingForm) {
    bindQtyControls();
    updateBookingTotals();
}

if (bookingForm) {
    bookingForm.addEventListener('submit', (event) => {
        if (getBookingQtyTotal() === 0) {
            event.preventDefault();
            alert('Agrega al menos un servicio.');
            return;
        }
        if (!selectedTimeInput || !selectedTimeInput.value) {
            event.preventDefault();
            alert('Debes seleccionar un horario disponible.');
        }
    });
}

function setupAvailabilityModule(config) {
    const {
        staffEl,
        serviceEl,
        dateEl,
        slotsEl,
        statusEl,
        selectedTimeEl,
        startDateTimeEl,
        formEl
    } = config;

    if (!staffEl || !serviceEl || !dateEl || !slotsEl || !statusEl || !selectedTimeEl || !startDateTimeEl) {
        return;
    }

    const reset = (message) => {
        slotsEl.innerHTML = '';
        statusEl.textContent = message;
        selectedTimeEl.value = '';
        startDateTimeEl.value = '';
    };

    const render = (slots, date) => {
        slotsEl.innerHTML = '';
        if (!slots.length) {
            statusEl.textContent = 'No hay horarios disponibles para esa combinacion.';
            return;
        }
        statusEl.textContent = 'Selecciona un horario disponible:';
        slots.forEach((time) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'slot-btn';
            btn.textContent = time;
            btn.addEventListener('click', () => {
                slotsEl.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                selectedTimeEl.value = time;
                startDateTimeEl.value = `${date} ${time}:00`;
            });
            slotsEl.appendChild(btn);
        });
    };

    const load = async () => {
        const staffId = staffEl.value;
        const serviceId = serviceEl.value;
        const date = dateEl.value;
        if (!staffId || !serviceId || !date) {
            reset('Selecciona personal, servicio y fecha para cargar horarios.');
            return;
        }
        reset('Cargando horarios...');
        try {
            const url = `available_slots.php?staff_id=${encodeURIComponent(staffId)}&service_id=${encodeURIComponent(serviceId)}&date=${encodeURIComponent(date)}`;
            const response = await fetch(url);
            const data = await response.json();
            render(Array.isArray(data.slots) ? data.slots : [], date);
        } catch (error) {
            reset('No se pudieron cargar los horarios, intenta de nuevo.');
        }
    };

    [staffEl, serviceEl, dateEl].forEach((el) => el.addEventListener('change', load));

    if (formEl) {
        formEl.addEventListener('submit', (event) => {
            if (!selectedTimeEl.value) {
                event.preventDefault();
                alert('Debes seleccionar un horario disponible.');
            }
        });
    }
}

function getInternalServiceIdsFromQty() {
    const ids = [];
    document.querySelectorAll('.internal-service-qty-input').forEach((input) => {
        const qty = Math.max(0, parseInt(input.value, 10) || 0);
        const match = input.name.match(/\[(\d+)\]/);
        if (!match) return;
        for (let i = 0; i < qty; i++) {
            ids.push(match[1]);
        }
    });
    return ids;
}

function getInternalQtyTotal() {
    let n = 0;
    document.querySelectorAll('.internal-service-qty-input').forEach((input) => {
        n += Math.max(0, parseInt(input.value, 10) || 0);
    });
    return n;
}

function updateInternalTotals() {
    const box = document.getElementById('internalTotalBox');
    if (!box) return;
    let total = 0;
    let minutes = 0;
    let count = 0;
    const parts = [];
    document.querySelectorAll('.internal-service-qty-input').forEach((input) => {
        const qty = Math.max(0, parseInt(input.value, 10) || 0);
        const row = input.closest('.internal-service-item');
        if (qty === 0) {
            row?.classList.remove('is-selected');
            return;
        }
        row?.classList.add('is-selected');
        total += Number(input.dataset.price || 0) * qty;
        minutes += Number(input.dataset.duration || 0) * qty;
        count += qty;
        const label = input.dataset.label || 'Servicio';
        parts.push(qty > 1 ? `${label} x${qty}` : label);
    });
    if (count === 0) {
        box.innerHTML = '<span>Agrega al menos un servicio con +</span>';
        box.classList.remove('has-total');
        return;
    }
    box.classList.add('has-total');
    box.innerHTML = `
        <div><strong>${count}</strong> servicio(s)</div>
        <div class="booking-total-line"><span>Total</span><strong>${formatColones(total)}</strong></div>
        <div class="booking-total-line"><span>Duración</span><strong>${minutes} min</strong></div>
        <p class="booking-total-names">${parts.join(' · ')}</p>
    `;
}

function bindInternalQtyControls() {
    document.querySelectorAll('.internal-service-item').forEach((row) => {
        const input = row.querySelector('.internal-service-qty-input');
        const minus = row.querySelector('.internal-qty-minus');
        const plus = row.querySelector('.internal-qty-plus');
        if (!input || !minus || !plus) return;
        const change = () => {
            updateInternalTotals();
            loadInternalAvailability();
        };
        minus.addEventListener('click', () => {
            input.value = String(Math.max(0, (parseInt(input.value, 10) || 0) - 1));
            change();
        });
        plus.addEventListener('click', () => {
            const max = parseInt(input.max, 10) || 20;
            input.value = String(Math.min(max, (parseInt(input.value, 10) || 0) + 1));
            change();
        });
        input.addEventListener('change', () => {
            const max = parseInt(input.max, 10) || 20;
            let v = Math.max(0, parseInt(input.value, 10) || 0);
            if (v > max) v = max;
            input.value = String(v);
            change();
        });
    });
}

function resetInternalSlots(message) {
    if (!internalSlotsContainer || !internalSlotStatus || !internalSelectedTimeInput || !internalStartDateTimeInput) return;
    internalSlotsContainer.innerHTML = '';
    internalSlotStatus.textContent = message;
    internalSelectedTimeInput.value = '';
    internalStartDateTimeInput.value = '';
}

function buildInternalSlots(slots, date) {
    if (!internalSlotsContainer || !internalSlotStatus || !internalSelectedTimeInput || !internalStartDateTimeInput) return;
    internalSlotsContainer.innerHTML = '';
    if (!slots.length) {
        internalSlotStatus.textContent = 'No hay horarios disponibles.';
        return;
    }
    internalSlotStatus.textContent = 'Selecciona un horario:';
    slots.forEach((time) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn';
        btn.textContent = time;
        btn.addEventListener('click', () => {
            internalSlotsContainer.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('selected'));
            btn.classList.add('selected');
            internalSelectedTimeInput.value = time;
            internalStartDateTimeInput.value = `${date} ${time}:00`;
        });
        internalSlotsContainer.appendChild(btn);
    });
}

async function loadInternalAvailability() {
    if (!internalDateInput) return;
    const serviceIds = getInternalServiceIdsFromQty();
    const date = internalDateInput.value;

    if (!serviceIds.length || !date) {
        resetInternalSlots('Selecciona servicios y fecha.');
        return;
    }

    resetInternalSlots('Cargando horarios...');
    try {
        const url = `available_slots.php?all_staff=1&service_ids=${encodeURIComponent(serviceIds.join(','))}&date=${encodeURIComponent(date)}`;
        const response = await fetch(url);
        const data = await response.json();
        const slots = Array.isArray(data.slots) ? data.slots : [];
        buildInternalSlots(slots, date);
        if (slots.length && data.duration_minutes) {
            const cupos = data.parallel_capacity || 2;
            internalSlotStatus.textContent = `Duración ${data.duration_minutes} min · hasta ${cupos} vehículos por horario. Elige horario:`;
        }
    } catch (e) {
        resetInternalSlots('No se pudieron cargar los horarios.');
    }
}

if (internalDateInput) {
    internalDateInput.addEventListener('change', loadInternalAvailability);
}

if (internalForm) {
    bindInternalQtyControls();
    updateInternalTotals();
}

if (internalForm) {
    internalForm.addEventListener('submit', (event) => {
        if (getInternalQtyTotal() === 0) {
            event.preventDefault();
            alert('Agrega al menos un servicio.');
            return;
        }
        if (!internalSelectedTimeInput || !internalSelectedTimeInput.value) {
            event.preventDefault();
            alert('Selecciona un horario disponible.');
        }
    });
}

let clientLookupTimer = null;

async function lookupClientHint() {
    if (!clientMatchHint) return;
    const name = clientFullNameInput ? clientFullNameInput.value.trim() : '';
    const email = clientEmailInput ? clientEmailInput.value.trim() : '';
    const phone = clientPhoneInput ? clientPhoneInput.value.trim() : '';
    if (name === '' && email === '' && phone === '') {
        clientMatchHint.textContent = '';
        return;
    }
    try {
        const params = new URLSearchParams({ name, email, phone });
        const response = await fetch(`lookup_client.php?${params}`);
        const data = await response.json();
        if (data.found) {
            clientMatchHint.textContent = `Cliente existente: ${data.full_name}${data.email ? ' · ' + data.email : ''}${data.phone ? ' · ' + data.phone : ''}`;
            clientMatchHint.classList.add('is-found');
        } else {
            clientMatchHint.textContent = 'Cliente nuevo: se creara al guardar la reserva.';
            clientMatchHint.classList.remove('is-found');
        }
    } catch (e) {
        clientMatchHint.textContent = '';
    }
}

function scheduleClientLookup() {
    if (!clientMatchHint) return;
    clearTimeout(clientLookupTimer);
    clientLookupTimer = setTimeout(lookupClientHint, 400);
}

[clientFullNameInput, clientEmailInput, clientPhoneInput].forEach((el) => {
    if (el) {
        el.addEventListener('input', scheduleClientLookup);
        el.addEventListener('blur', lookupClientHint);
    }
});

const menuToggle = document.getElementById('menuToggle');
const appSidebar = document.getElementById('appSidebar');
const sidebarBackdrop = document.getElementById('sidebarBackdrop');

function closeSidebar() {
    if (!appSidebar) return;
    appSidebar.classList.remove('is-open');
    if (sidebarBackdrop) sidebarBackdrop.classList.remove('is-open');
}

if (menuToggle && appSidebar) {
    menuToggle.addEventListener('click', () => {
        appSidebar.classList.toggle('is-open');
        if (sidebarBackdrop) sidebarBackdrop.classList.toggle('is-open');
    });
}

if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', closeSidebar);
}

if (appSidebar) {
    appSidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 980) {
                closeSidebar();
            }
        });
    });
}

const calendarEditModal = document.getElementById('calendarEditModal');
const calendarEditForm = document.getElementById('calendarEditForm');
const editAppointmentId = document.getElementById('edit_appointment_id');
const editServiceId = document.getElementById('edit_service_id');
const editCustomAmount = document.getElementById('edit_custom_amount');
const editSelectedDate = document.getElementById('edit_selected_date');
const editSelectedTime = document.getElementById('edit_selected_time');
const editStatus = document.getElementById('edit_status');
const editSlotStatus = document.getElementById('edit_slot_status');
const editAvailableSlots = document.getElementById('edit_available_slots');
const calendarEditClient = document.getElementById('calendarEditClient');
const calendarEditSummary = document.getElementById('calendarEditSummary');
const calendarEditNotes = document.getElementById('calendarEditNotes');
const calendarNotesDataEl = document.getElementById('calendarNotesData');

let calendarNotesById = {};
if (calendarNotesDataEl) {
    try {
        calendarNotesById = JSON.parse(calendarNotesDataEl.textContent || '{}');
    } catch (e) {
        calendarNotesById = {};
    }
}

function renderCalendarEditSummary(btn) {
    if (!calendarEditSummary || !btn) return;
    const services = btn.dataset.apptServices || btn.dataset.apptServiceName || '';
    const staff = btn.dataset.apptStaffName || '';
    const amountVal = editCustomAmount?.value
        ? parseFloat(editCustomAmount.value)
        : (btn.dataset.apptAmount ? parseFloat(btn.dataset.apptAmount) : 0);
    const dur = currentCalendarDuration;
    calendarEditSummary.innerHTML = `
        <p><strong>Servicios:</strong> ${escapeHtml(services)}</p>
        <p><strong>Técnico:</strong> ${escapeHtml(staff)}</p>
        <p><strong>Duración:</strong> ${dur} min · <strong>Total:</strong> <span id="calendarEditAmountLabel">${formatColones(amountVal)}</span></p>
    `;
}

function syncCalendarEditAmountLabel() {
    const label = document.getElementById('calendarEditAmountLabel');
    if (!label || !editCustomAmount) return;
    const val = parseFloat(editCustomAmount.value);
    label.textContent = Number.isFinite(val) ? formatColones(val) : '—';
}

function escapeHtml(text) {
    const el = document.createElement('div');
    el.textContent = text;
    return el.innerHTML;
}

function renderCalendarEditNotes(appointmentId) {
    if (!calendarEditNotes) return;
    const raw = calendarNotesById[String(appointmentId)] || calendarNotesById[appointmentId] || '';
    const trimmed = String(raw).trim();
    if (trimmed === '') {
        calendarEditNotes.innerHTML = '<span class="muted">Sin comentarios del cliente.</span>';
        return;
    }
    let systemLine = '';
    let clientLine = '';
    const nl = trimmed.indexOf('\n');
    if (nl >= 0) {
        systemLine = trimmed.slice(0, nl).trim();
        clientLine = trimmed.slice(nl + 1).trim();
    } else if (/^Servicios:/i.test(trimmed)) {
        systemLine = trimmed;
    } else {
        clientLine = trimmed;
    }
    let html = '';
    if (clientLine) {
        html += `<p class="calendar-notes-client">${escapeHtml(clientLine).replace(/\n/g, '<br>')}</p>`;
    }
    if (systemLine) {
        html += `<p class="calendar-notes-system muted small">${escapeHtml(systemLine)}</p>`;
    }
    if (!html) {
        calendarEditNotes.innerHTML = '<span class="muted">Sin comentarios del cliente.</span>';
    } else {
        calendarEditNotes.innerHTML = html;
    }
}

let currentCalendarStaffId = '';
let currentCalendarDuration = 60;
let currentCalendarClientId = 0;
let currentCalendarOrigDate = '';
let currentCalendarOrigTime = '';

const calendarPlatesList = document.getElementById('calendarPlatesList');
const calendarAddPlateBtn = document.getElementById('calendarAddPlateBtn');
const calendarNewPlate = document.getElementById('calendar_new_plate');
const calendarNewPlateLabel = document.getElementById('calendar_new_plate_label');
const calendarPlatesMsg = document.getElementById('calendarPlatesMsg');

async function loadCalendarPlates(clientId) {
    if (!calendarPlatesList) return;
    if (clientId <= 0) {
        calendarPlatesList.innerHTML = '<li class="muted">Sin cliente en esta cita</li>';
        return;
    }
    try {
        const res = await fetch(`plate_manage.php?action=list&client_id=${encodeURIComponent(clientId)}`);
        const data = await res.json();
        if (!data.ok || !Array.isArray(data.plates)) {
            calendarPlatesList.innerHTML = '<li class="muted">No se pudieron cargar placas</li>';
            return;
        }
        if (data.plates.length === 0) {
            calendarPlatesList.innerHTML = '<li class="muted">Sin placas — agrega una abajo</li>';
            return;
        }
        calendarPlatesList.innerHTML = '';
        data.plates.forEach((p) => {
            const li = document.createElement('li');
            li.className = 'plate-chip';
            const label = p.vehicle_label ? ` <span class="muted">${p.vehicle_label}</span>` : '';
            li.innerHTML = `
                <a href="historial.php?placa=${encodeURIComponent(p.plate_display)}" target="_blank" rel="noopener">${p.plate_display}</a>
                ${label}
                <button type="button" class="plate-chip-remove" data-plate-id="${p.id}" aria-label="Quitar">×</button>
            `;
            li.querySelector('.plate-chip-remove')?.addEventListener('click', async () => {
                const fd = new FormData();
                fd.append('action', 'remove');
                fd.append('plate_id', String(p.id));
                fd.append('client_id', String(clientId));
                await fetch('plate_manage.php', { method: 'POST', body: fd });
                loadCalendarPlates(clientId);
            });
            calendarPlatesList.appendChild(li);
        });
    } catch (e) {
        calendarPlatesList.innerHTML = '<li class="muted">Error al cargar placas</li>';
    }
}

if (calendarAddPlateBtn) {
    calendarAddPlateBtn.addEventListener('click', async () => {
        const plate = calendarNewPlate?.value.trim() || '';
        const label = calendarNewPlateLabel?.value.trim() || '';
        if (!plate || currentCalendarClientId <= 0) {
            if (calendarPlatesMsg) calendarPlatesMsg.textContent = 'Ingresa placa y asegurate de tener cliente en la cita.';
            return;
        }
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('client_id', String(currentCalendarClientId));
        fd.append('plate', plate);
        fd.append('vehicle_label', label);
        try {
            const res = await fetch('plate_manage.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.ok) {
                if (calendarNewPlate) calendarNewPlate.value = '';
                if (calendarNewPlateLabel) calendarNewPlateLabel.value = '';
                if (calendarPlatesMsg) calendarPlatesMsg.textContent = 'Placa agregada.';
                loadCalendarPlates(currentCalendarClientId);
            } else if (calendarPlatesMsg) {
                calendarPlatesMsg.textContent = data.error || 'No se pudo agregar.';
            }
        } catch (err) {
            if (calendarPlatesMsg) calendarPlatesMsg.textContent = 'Error de conexion.';
        }
    });
}

async function loadCalendarEditSlots() {
    if (!editSelectedDate || !editAvailableSlots || !editSlotStatus || !editSelectedTime || !editAppointmentId) return;
    if (!editSelectedDate.value) {
        editAvailableSlots.innerHTML = '';
        editSlotStatus.textContent = 'Selecciona fecha para cargar horarios.';
        return;
    }
    editAvailableSlots.innerHTML = '';
    editSlotStatus.textContent = 'Cargando horarios...';
    const preservedTime = editSelectedTime.value;
    const duration = currentCalendarDuration > 0 ? currentCalendarDuration : 60;
    try {
        const url = `available_slots.php?all_staff=1&duration_minutes=${encodeURIComponent(duration)}&date=${encodeURIComponent(editSelectedDate.value)}&exclude_appointment_id=${encodeURIComponent(editAppointmentId.value)}`;
        const response = await fetch(url);
        const data = await response.json();
        const slots = Array.isArray(data.slots) ? data.slots : [];
        if (!slots.length) {
            editSlotStatus.textContent = 'No hay horarios disponibles para esa combinacion.';
            return;
        }
        editSlotStatus.textContent = 'Selecciona un horario disponible:';
        slots.forEach((time) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'slot-btn';
            btn.textContent = time;
            btn.addEventListener('click', () => {
                editAvailableSlots.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('selected'));
                btn.classList.add('selected');
                editSelectedTime.value = time;
            });
            editAvailableSlots.appendChild(btn);
        });
        if (preservedTime) {
            editSelectedTime.value = preservedTime;
            const preselected = Array.from(editAvailableSlots.querySelectorAll('.slot-btn')).find((b) => b.textContent === preservedTime);
            if (preselected) {
                preselected.classList.add('selected');
            }
        }
    } catch (error) {
        editSlotStatus.textContent = 'No se pudieron cargar los horarios.';
    }
}

if (calendarEditModal) {
    document.querySelectorAll('.appt-clickable').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (!editAppointmentId || !editServiceId || !editSelectedDate || !editSelectedTime || !editStatus || !editCustomAmount) return;
            editAppointmentId.value = btn.dataset.apptId || '';
            if (editServiceId) editServiceId.value = btn.dataset.apptServiceId || '';
            editSelectedDate.value = btn.dataset.apptDate || '';
            editSelectedTime.value = btn.dataset.apptTime || '';
            currentCalendarOrigDate = btn.dataset.apptDate || '';
            currentCalendarOrigTime = btn.dataset.apptTime || '';
            editStatus.value = btn.dataset.apptStatus || 'pendiente';
            editCustomAmount.value = btn.dataset.apptAmount ? Math.round(parseFloat(btn.dataset.apptAmount)) : '';
            currentCalendarStaffId = btn.dataset.apptStaffId || '';
            currentCalendarDuration = parseInt(btn.dataset.apptDuration, 10) || 60;
            currentCalendarClientId = parseInt(btn.dataset.apptClientId, 10) || 0;
            if (calendarPlatesMsg) calendarPlatesMsg.textContent = '';
            loadCalendarPlates(currentCalendarClientId);
            if (calendarEditClient) {
                calendarEditClient.textContent = btn.dataset.apptClient || '';
            }
            renderCalendarEditSummary(btn);
            renderCalendarEditNotes(editAppointmentId.value);
            calendarEditModal.classList.add('is-open');
            calendarEditModal.setAttribute('aria-hidden', 'false');
            await loadCalendarEditSlots();
        });
    });

    if (editSelectedDate) {
        editSelectedDate.addEventListener('change', loadCalendarEditSlots);
    }
    if (editCustomAmount) {
        editCustomAmount.addEventListener('input', syncCalendarEditAmountLabel);
    }
}

if (calendarEditForm) {
    calendarEditForm.addEventListener('submit', () => {
        if (editSelectedTime && !editSelectedTime.value && currentCalendarOrigTime) {
            editSelectedTime.value = currentCalendarOrigTime;
        }
    });
}

const moneyAppointmentSelect = document.getElementById('money_appointment_id');
const moneyAmountInput = document.getElementById('money_amount');

if (moneyAppointmentSelect && moneyAmountInput) {
    moneyAppointmentSelect.addEventListener('change', () => {
        const selected = moneyAppointmentSelect.options[moneyAppointmentSelect.selectedIndex];
        if (!selected) return;
        const amount = selected.getAttribute('data-amount');
        if (amount) {
            moneyAmountInput.value = amount;
        } else {
            moneyAmountInput.value = '';
        }
    });
}

const waChatItems = document.querySelectorAll('.wa-chat-item');
const waActiveName = document.getElementById('waActiveName');
const waActiveAvatar = document.getElementById('waActiveAvatar');
const waActiveStatus = document.getElementById('waActiveStatus');
const waMessages = document.getElementById('waMessages');

if (waChatItems.length && waActiveName && waActiveAvatar && waActiveStatus && waMessages) {
    waChatItems.forEach((item) => {
        item.addEventListener('click', () => {
            waChatItems.forEach((i) => i.classList.remove('active'));
            item.classList.add('active');

            waActiveName.textContent = item.dataset.chatName || 'Chat';
            waActiveAvatar.textContent = item.dataset.chatAvatar || '??';
            waActiveStatus.textContent = item.dataset.chatStatus || '';

            waMessages.innerHTML = '';
            let messages = [];
            try {
                messages = JSON.parse(item.dataset.chatMessages || '[]');
            } catch (error) {
                messages = [];
            }

            messages.forEach((msg) => {
                const bubble = document.createElement('div');
                bubble.className = `wa-bubble ${msg.type === 'out' ? 'out' : 'in'}`;
                bubble.append(document.createTextNode(msg.text || ''));

                const time = document.createElement('span');
                time.textContent = msg.time || '';
                bubble.appendChild(time);

                waMessages.appendChild(bubble);
            });

            waMessages.scrollTop = waMessages.scrollHeight;
        });
    });
}

const userEditButtons = document.querySelectorAll('.user-edit-btn');
const editUserId = document.getElementById('edit_user_id');
const editUserFullName = document.getElementById('edit_user_full_name');
const editUserEmail = document.getElementById('edit_user_email');
const editUserPhone = document.getElementById('edit_user_phone');
const editUserRoleId = document.getElementById('edit_user_role_id');
const editUserIsActive = document.getElementById('edit_user_is_active');

if (userEditButtons.length) {
    userEditButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (editUserId) editUserId.value = btn.dataset.userId || '';
            if (editUserFullName) editUserFullName.value = btn.dataset.fullName || '';
            if (editUserEmail) editUserEmail.value = btn.dataset.email || '';
            if (editUserPhone) editUserPhone.value = btn.dataset.phone || '';
            if (editUserRoleId) editUserRoleId.value = btn.dataset.roleId || '';
            if (editUserIsActive) editUserIsActive.value = btn.dataset.isActive || '1';
        });
    });
}

const permissionsButtons = document.querySelectorAll('.user-permissions-btn');
const permissionsUserId = document.getElementById('permissions_user_id');
const permissionsUserInfo = document.getElementById('permissionsUserInfo');
const permissionsSaveBtn = document.getElementById('permissionsSaveBtn');
const permissionCheckboxes = document.querySelectorAll('.permission-module-checkbox');

if (permissionsButtons.length && permissionsUserId) {
    permissionsButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const userId = btn.dataset.userId || '';
            const userName = btn.dataset.userName || 'Usuario';
            const roleName = btn.dataset.roleName || '';
            const permissions = (btn.dataset.permissions || '')
                .split(',')
                .map((x) => x.trim())
                .filter((x) => x.length > 0);

            permissionsUserId.value = userId;
            if (permissionsUserInfo) {
                permissionsUserInfo.textContent = `${userName} (${roleName})`;
            }

            permissionCheckboxes.forEach((checkbox) => {
                checkbox.checked = permissions.includes(checkbox.value);
            });

            const isAdminRole = roleName === 'admin';
            permissionCheckboxes.forEach((checkbox) => {
                checkbox.disabled = isAdminRole;
            });
            if (permissionsSaveBtn) {
                permissionsSaveBtn.disabled = isAdminRole;
                permissionsSaveBtn.textContent = isAdminRole ? 'Admin tiene acceso total' : 'Guardar permisos';
            }
        });
    });
}

/** Boleta de ingreso — historial publico · v20260524.1 */
(function () {
    const wizard = document.getElementById('boletaWizardPanel');
    if (!wizard) return;

    const form = document.getElementById('boletaForm');
    const stepsNav = document.getElementById('boletaStepsNav');
    const panes = wizard.querySelectorAll('.boleta-step-pane');
    const btnPrev = document.getElementById('boletaPrev');
    const btnNext = document.getElementById('boletaNext');
    const btnSubmit = document.getElementById('boletaSubmit');
    const btnNew = document.getElementById('btnNewBoleta');
    const btnClose = document.getElementById('boletaWizardClose');
    const servicesGrid = document.getElementById('boletaServicesGrid');
    const listEl = document.getElementById('plateBoletaList');
    const boletaSection = document.getElementById('boletaListSection');
    const checkoutModal = document.getElementById('boletaCheckoutModal');
    const checkoutForm = document.getElementById('boletaCheckoutForm');

    let currentStep = 1;
    let catalog = [];
    let pendingAppointment = null;
    let currentPlate = '';
    const sigPads = {};
    let sigPadsReady = false;
    let plateReadyForBoleta = false;

    function showBoletaSection(plate) {
        if (!boletaSection || !plate) return;
        boletaSection.classList.remove('historial-hidden');
        plateReadyForBoleta = true;
        const plateLbl = document.getElementById('boletaSectionPlate');
        if (plateLbl) plateLbl.textContent = plate;
    }

    function hideBoletaSection() {
        plateReadyForBoleta = false;
        boletaSection?.classList.add('historial-hidden');
        wizard?.classList.add('historial-hidden');
    }

    function resolveActivePlate() {
        if (currentPlate) return currentPlate;
        const fromHistorial = window.getHistorialPlate?.();
        if (fromHistorial) return fromHistorial;
        const q = document.getElementById('plate_query')?.value?.trim();
        if (q) return q;
        const hidden = document.getElementById('interaction_plate')?.value?.trim();
        if (hidden) return hidden;
        return '';
    }

    function readIntakeFromForm() {
        const intakeDateEl = document.getElementById('boleta_intake_date');
        const intakeTimeEl = document.getElementById('boleta_intake_time');
        const estTimeEl = document.getElementById('boleta_estimated_time');
        return {
            intake_date: intakeDateEl?.value?.trim() || '',
            intake_time: intakeTimeEl?.value?.trim() || '',
            estimated_time: estTimeEl?.value?.trim() || '',
        };
    }

    const CR_TZ = 'America/Costa_Rica';

    /** Fecha y hora actuales en Costa Rica (America/Costa_Rica), no UTC ni hora del navegador fuera de CR. */
    function costaRicaParts(date, includeDate = true, includeTime = true) {
        const opts = { timeZone: CR_TZ, hour12: false };
        if (includeDate) {
            opts.year = 'numeric';
            opts.month = '2-digit';
            opts.day = '2-digit';
        }
        if (includeTime) {
            opts.hour = '2-digit';
            opts.minute = '2-digit';
        }
        const parts = new Intl.DateTimeFormat('en-CA', opts).formatToParts(date);
        const get = (type) => parts.find((p) => p.type === type)?.value || '';
        const out = {};
        if (includeDate) {
            out.date = `${get('year')}-${get('month')}-${get('day')}`;
        }
        if (includeTime) {
            let hour = get('hour');
            if (hour === '24') hour = '00';
            out.time = `${hour}:${get('minute')}`;
        }
        return out;
    }

    function nowCostaRica() {
        return costaRicaParts(new Date(), true, true);
    }

    function costaRicaPlusHours(hours) {
        return costaRicaParts(new Date(Date.now() + hours * 3600000), true, true);
    }

    function fillIntakeDefaultsCostaRica() {
        const cr = nowCostaRica();
        const crPlus1 = costaRicaPlusHours(1);
        const intakeDate = document.getElementById('boleta_intake_date');
        const intakeTime = document.getElementById('boleta_intake_time');
        const est = document.getElementById('boleta_estimated_time');
        if (intakeDate) intakeDate.value = cr.date;
        if (intakeTime) intakeTime.value = cr.time;
        if (est) est.value = crPlus1.time;
    }

    function todayCr() {
        return nowCostaRica().date;
    }

    function nowTimeCr() {
        return nowCostaRica().time;
    }

    function fmtColones(n) {
        return '₡' + Number(n || 0).toLocaleString('es-CR', { maximumFractionDigits: 0 });
    }

    function fmtDateTime(iso) {
        if (!iso) return '—';
        const d = new Date(String(iso).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return iso;
        return d.toLocaleString('es-CR', {
            timeZone: CR_TZ,
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    }

    function showToast(msg, isError) {
        const toast = document.getElementById('historialToast');
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.toggle('is-error', !!isError);
        toast.classList.remove('historial-hidden');
        setTimeout(() => toast.classList.add('historial-hidden'), 3500);
    }

    function setCheckoutSaving(saving) {
        const overlay = document.getElementById('boletaCheckoutSavingOverlay');
        const modalCard = checkoutModal?.querySelector('.boleta-modal-card');
        const submitBtn = document.getElementById('boletaCheckoutSubmit');
        overlay?.classList.toggle('historial-hidden', !saving);
        overlay?.setAttribute('aria-busy', saving ? 'true' : 'false');
        modalCard?.classList.toggle('is-saving', saving);
        document.getElementById('boletaCheckoutClose')?.toggleAttribute('disabled', saving);
        if (submitBtn) {
            if (!submitBtn.dataset.labelDefault) {
                submitBtn.dataset.labelDefault = submitBtn.textContent || 'Confirmar entrega';
            }
            submitBtn.disabled = saving;
            submitBtn.textContent = saving ? 'Registrando...' : submitBtn.dataset.labelDefault;
        }
    }

    function setBoletaSaving(saving) {
        const overlay = document.getElementById('boletaSavingOverlay');
        overlay?.classList.toggle('historial-hidden', !saving);
        overlay?.setAttribute('aria-busy', saving ? 'true' : 'false');
        wizard?.classList.toggle('is-saving', saving);
        [btnSubmit, btnPrev, btnNext, btnClose].forEach((btn) => {
            if (btn) btn.disabled = saving;
        });
        if (btnSubmit) {
            if (!btnSubmit.dataset.labelDefault) {
                btnSubmit.dataset.labelDefault = btnSubmit.textContent || 'Crear boleta';
            }
            btnSubmit.textContent = saving ? 'Guardando...' : btnSubmit.dataset.labelDefault;
        }
        if (saving) {
            const savingText = overlay?.querySelector('.boleta-saving-text');
            const savingHint = overlay?.querySelector('.boleta-saving-hint');
            if (savingText) savingText.textContent = 'Guardando boleta...';
            if (savingHint) savingHint.textContent = 'Subiendo datos y reservacion';
        }
    }

    const STEP_TITLES = {
        1: 'Cliente y vehiculo',
        2: 'Servicio y pago',
        3: 'Revision de ingreso',
        4: 'Firma del cliente',
        5: 'Confirmar y guardar',
    };

    function initSigPad(canvasId) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return null;
        const wrap = canvas.closest('.sig-pad-wrap');
        let ctx = canvas.getContext('2d');
        let drawing = false;
        let pendingTouch = null;
        let logicalW = 400;
        let logicalH = 160;
        let snapshot = '';
        const TOUCH_THRESHOLD = 10;

        function isCanvasEmpty() {
            if (!canvas.width || !canvas.height) return true;
            const data = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
            for (let i = 3; i < data.length; i += 4) {
                if (data[i] > 0) return false;
            }
            return true;
        }

        function persistSnapshot() {
            if (!isCanvasEmpty()) {
                snapshot = canvas.toDataURL('image/png');
            }
        }

        function restoreSnapshot() {
            if (!snapshot) return;
            const img = new Image();
            img.onload = () => {
                ctx.drawImage(img, 0, 0, logicalW, logicalH);
                markSigned(true);
            };
            img.src = snapshot;
        }

        function fitCanvas() {
            const parent = wrap || canvas.parentElement;
            const parentW = parent?.clientWidth || 320;
            const viewportW = document.documentElement.clientWidth || window.innerWidth || 320;
            const newW = Math.max(200, Math.min(parentW, viewportW - 48));
            const newH = 160;

            if (newW === logicalW && newH === logicalH && canvas.width > 0) {
                return;
            }

            if (!isCanvasEmpty()) {
                snapshot = canvas.toDataURL('image/png');
            }

            logicalW = newW;
            logicalH = newH;
            const dpr = window.devicePixelRatio || 1;
            canvas.width = Math.floor(logicalW * dpr);
            canvas.height = Math.floor(logicalH * dpr);
            canvas.style.width = logicalW + 'px';
            canvas.style.height = logicalH + 'px';
            ctx = canvas.getContext('2d');
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.strokeStyle = '#111';
            ctx.lineWidth = 2.2;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            restoreSnapshot();
        }

        function pos(e) {
            const r = canvas.getBoundingClientRect();
            const cx = e.clientX ?? e.touches?.[0]?.clientX ?? 0;
            const cy = e.clientY ?? e.touches?.[0]?.clientY ?? 0;
            return { x: cx - r.left, y: cy - r.top };
        }

        function markSigned(signed) {
            wrap?.classList.toggle('is-signed', signed);
        }

        function beginStroke(x, y) {
            drawing = true;
            pendingTouch = null;
            markSigned(true);
            ctx.beginPath();
            ctx.moveTo(x, y);
        }

        function start(e) {
            if (e.touches?.length) {
                const p = pos(e);
                pendingTouch = { x: p.x, y: p.y };
                return;
            }
            beginStroke(pos(e).x, pos(e).y);
            e.preventDefault();
        }

        function move(e) {
            const p = pos(e);

            if (!drawing && pendingTouch && e.touches?.length) {
                const dx = p.x - pendingTouch.x;
                const dy = p.y - pendingTouch.y;
                if (Math.hypot(dx, dy) < TOUCH_THRESHOLD) return;
                beginStroke(pendingTouch.x, pendingTouch.y);
                e.preventDefault();
            }

            if (!drawing) return;
            ctx.lineTo(p.x, p.y);
            ctx.stroke();
            e.preventDefault();
        }

        function end() {
            if (drawing) {
                persistSnapshot();
            }
            drawing = false;
            pendingTouch = null;
        }

        canvas.addEventListener('mousedown', start);
        canvas.addEventListener('mousemove', move);
        canvas.addEventListener('mouseup', end);
        canvas.addEventListener('mouseleave', end);
        canvas.addEventListener('touchstart', start, { passive: true });
        canvas.addEventListener('touchmove', move, { passive: false });
        canvas.addEventListener('touchend', end);
        canvas.addEventListener('touchcancel', end);

        fitCanvas();

        return {
            resize: fitCanvas,
            clear() {
                snapshot = '';
                ctx.clearRect(0, 0, logicalW, logicalH);
                markSigned(false);
            },
            isEmpty() {
                return !snapshot && isCanvasEmpty();
            },
            toDataUrl() {
                if (!isCanvasEmpty()) {
                    snapshot = canvas.toDataURL('image/png');
                }
                return snapshot || '';
            },
        };
    }

    function ensureSigPads() {
        if (sigPadsReady) return;
        ['sigIntakeClient', 'sigCheckoutClient'].forEach((id) => {
            if (!sigPads[id]) {
                const pad = initSigPad(id);
                if (pad) sigPads[id] = pad;
            }
        });
        document.querySelectorAll('.sig-clear').forEach((btn) => {
            if (btn.dataset.bound) return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-target');
                sigPads[id]?.clear();
            });
        });
        sigPadsReady = true;
    }

    function refreshSigPadsForStep(step) {
        if (step === 4) {
            sigPads.sigIntakeClient?.resize();
        }
    }

    function refreshCheckoutSigPads() {
        setTimeout(() => sigPads.sigCheckoutClient?.resize(), 50);
    }

    function mapVehicleTier(type) {
        const v = (type || '').toLowerCase().replace(/\s+/g, '');
        if (v.includes('suv7') || v.includes('suvxl') || v.includes('7')) return 'suv_xl';
        if (v.includes('sedan')) return 'sedan';
        return 'suv_5';
    }

    function showPendingAppointment(appt) {
        pendingAppointment = appt || null;
        const banner = document.getElementById('boletaApptBanner');
        const submitBtn = document.getElementById('boletaSubmit');
        if (!banner) return;
        if (!appt) {
            banner.classList.add('historial-hidden');
            banner.innerHTML = '';
            if (submitBtn) submitBtn.textContent = 'Crear boleta y reservacion';
            if (submitBtn) submitBtn.dataset.labelDefault = submitBtn.textContent;
            return;
        }
        banner.classList.remove('historial-hidden');
        banner.innerHTML = `
            <span class="boleta-appt-banner-icon">📅</span>
            <span><strong>Reservacion existente</strong> · ${fmtDateTime(appt.start_datetime)} · status ${appt.status || '—'}.
            Al guardar, la boleta se vinculara a esta cita (no se creara una nueva).</span>`;
        if (submitBtn) submitBtn.textContent = 'Crear boleta (vincular reservacion)';
        if (submitBtn) submitBtn.dataset.labelDefault = submitBtn.textContent;
    }

    async function loadCatalog() {
        const tier = mapVehicleTier(document.getElementById('boleta_vehicle_type')?.value);
        const plate = encodeURIComponent(resolveActivePlate() || '');
        const res = await fetch(`boleta_api.php?action=catalog&tier=${encodeURIComponent(tier)}&plate=${plate}`);
        const data = await res.json();
        if (data.ok) {
            catalog = data.services || [];
            showPendingAppointment(data.pending_appointment);
            renderServicesGrid();
        }
    }

    function recalcAgreedPrice() {
        let total = 0;
        servicesGrid?.querySelectorAll('.boleta-svc-tile.is-selected').forEach((tile) => {
            const priceEl = tile.querySelector('.boleta-svc-price');
            total += Number(priceEl?.value || 0);
        });
        const agreed = document.getElementById('boleta_agreed_price');
        if (agreed) agreed.value = String(Math.round(total));
    }

    function toggleServiceTile(tile) {
        if (!tile) return;
        const selected = tile.classList.toggle('is-selected');
        tile.querySelector('.boleta-svc-tile-btn')?.setAttribute('aria-pressed', selected ? 'true' : 'false');
        tile.querySelector('.boleta-svc-tile-price-row')?.classList.toggle('historial-hidden', !selected);
        if (tile.dataset.other === '1') {
            document.getElementById('boletaOtherRow')?.classList.toggle('historial-hidden', !selected);
            if (!selected) {
                const otherInput = document.getElementById('boleta_service_other');
                if (otherInput) otherInput.value = '';
            }
        }
        recalcAgreedPrice();
    }

    function renderServicesGrid() {
        if (!servicesGrid) return;
        const selectedKeys = new Set();
        servicesGrid.querySelectorAll('.boleta-svc-tile.is-selected').forEach((tile) => {
            selectedKeys.add(tile.dataset.key);
        });
        const savedPrices = {};
        servicesGrid.querySelectorAll('.boleta-svc-price').forEach((inp) => {
            savedPrices[inp.dataset.key] = inp.value;
        });

        servicesGrid.innerHTML = catalog.map((svc) => {
            const price = savedPrices[svc.key] ?? svc.default_price ?? 0;
            const selected = selectedKeys.has(svc.key);
            const isExtra = svc.custom_price || svc.key === 'regalia' || svc.key === 'canje' || svc.key === 'otro';
            const priceLabel = isExtra && Number(price) <= 0 ? 'Precio editable' : fmtColones(price);
            const serviceId = svc.service_id ? String(svc.service_id) : '';
            return `
                <div class="boleta-svc-tile${selected ? ' is-selected' : ''}" data-key="${svc.key}" data-label="${svc.label.replace(/"/g, '&quot;')}" data-other="${svc.other_text ? '1' : '0'}" data-service-id="${serviceId}">
                    <button type="button" class="boleta-svc-tile-btn" aria-pressed="${selected ? 'true' : 'false'}">
                        <span class="boleta-svc-tile-check" aria-hidden="true"></span>
                        <span class="boleta-svc-tile-name">${svc.label}</span>
                        <span class="boleta-svc-tile-meta">${priceLabel}</span>
                    </button>
                    <div class="boleta-svc-tile-price-row${selected ? '' : ' historial-hidden'}">
                        <label class="muted small">Precio (₡)</label>
                        <input type="number" class="boleta-svc-price" data-key="${svc.key}" min="0" step="1" value="${price}">
                    </div>
                </div>`;
        }).join('');

        servicesGrid.querySelectorAll('.boleta-svc-tile-btn').forEach((btn) => {
            btn.addEventListener('click', () => toggleServiceTile(btn.closest('.boleta-svc-tile')));
        });
        servicesGrid.querySelectorAll('.boleta-svc-price').forEach((inp) => {
            inp.addEventListener('input', () => {
                const tile = inp.closest('.boleta-svc-tile');
                const meta = tile?.querySelector('.boleta-svc-tile-meta');
                if (meta) meta.textContent = fmtColones(inp.value);
                recalcAgreedPrice();
            });
        });
        recalcAgreedPrice();
    }

    function collectServices() {
        const items = [];
        servicesGrid?.querySelectorAll('.boleta-svc-tile').forEach((tile) => {
            const key = tile.dataset.key;
            const priceEl = tile.querySelector('.boleta-svc-price');
            const serviceId = tile.dataset.serviceId ? Number(tile.dataset.serviceId) : null;
            const item = {
                key,
                label: tile.dataset.label,
                checked: tile.classList.contains('is-selected'),
                custom_price: true,
                price: priceEl ? Number(priceEl.value || 0) : null,
            };
            if (serviceId) {
                item.service_id = serviceId;
            }
            items.push(item);
        });
        return items;
    }

    function validateStep(step) {
        if (step >= 2) {
            const name = document.getElementById('boleta_client_name')?.value?.trim();
            if (!name) {
                showToast('Indica el nombre del cliente.', true);
                setStep(1);
                return false;
            }
        }
        if (step >= 3) {
            const svcs = collectServices().filter((s) => s.checked);
            if (!svcs.length) {
                showToast('Selecciona al menos un servicio.', true);
                setStep(2);
                return false;
            }
            const otroSelected = svcs.some((s) => s.key === 'otro');
            if (otroSelected) {
                const otherText = document.getElementById('boleta_service_other')?.value?.trim();
                if (!otherText) {
                    showToast('Indica que servicio se realizo en Otro.', true);
                    setStep(2);
                    return false;
                }
            }
            if (!validateAromaSelection()) return false;
        }
        return true;
    }

    function scrollBoletaStepIntoView(step) {
        if (!wizard || wizard.classList.contains('historial-hidden')) return;

        requestAnimationFrame(() => {
            const activePane = wizard.querySelector(`.boleta-step-pane[data-step="${step}"]`);
            const sectionTitle = activePane?.querySelector('.boleta-block-title, .historial-section-title');
            const head = wizard.querySelector('.boleta-wizard-inline-head');
            const target = sectionTitle || head || wizard;
            const offset = 12;
            const top = target.getBoundingClientRect().top + window.pageYOffset - offset;
            const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
            window.scrollTo({ top: Math.max(0, top), behavior });
        });
    }

    function setStep(step) {
        currentStep = step;
        stepsNav?.querySelectorAll('li').forEach((li) => {
            li.classList.toggle('active', Number(li.dataset.step) === step);
            li.classList.toggle('done', Number(li.dataset.step) < step);
        });
        panes.forEach((p) => p.classList.toggle('active', Number(p.dataset.step) === step));
        btnPrev?.classList.toggle('historial-hidden', step <= 1);
        btnNext?.classList.toggle('historial-hidden', step >= 5);
        btnSubmit?.classList.toggle('historial-hidden', step !== 5);

        const progress = document.getElementById('boletaProgressBar');
        if (progress) progress.style.width = ((step / 5) * 100) + '%';
        const stepLabel = document.getElementById('boletaStepLabel');
        if (stepLabel) stepLabel.textContent = `Paso ${step} de 5 · ${STEP_TITLES[step] || ''}`;

        refreshSigPadsForStep(step);
        if (step === 5) renderSummary();
        scrollBoletaStepIntoView(step);
    }

    function renderSummary() {
        const el = document.getElementById('boletaSummary');
        const sigEl = document.getElementById('boletaSummarySigs');
        if (!el) return;
        const svcs = collectServices().filter((s) => s.checked).map((s) => {
            let t = s.label;
            if (Number(s.price) > 0) t += ' · ' + fmtColones(s.price);
            return t;
        });
        const intake = readIntakeFromForm();
        const ingresoLabel = [intake.intake_date, intake.intake_time].filter(Boolean).join(' ') || '—';
        el.innerHTML = `
            <dl class="boleta-summary-dl">
                <dt>Placa</dt><dd>${document.getElementById('boleta_plate_display')?.value || '—'}</dd>
                <dt>Cliente</dt><dd>${document.getElementById('boleta_client_name')?.value || '—'}</dd>
                <dt>Telefono</dt><dd>${document.getElementById('boleta_client_phone')?.value || '—'}</dd>
                <dt>Recibido por</dt><dd>${document.getElementById('boleta_received_by')?.value || '—'}</dd>
                <dt>Ingreso</dt><dd>${ingresoLabel}</dd>
                <dt>Servicios</dt><dd>${svcs.join(', ') || '—'}</dd>
                <dt>Precio</dt><dd>${fmtColones(document.getElementById('boleta_agreed_price')?.value)}</dd>
                <dt>Pago</dt><dd>${document.getElementById('boleta_payment_method')?.selectedOptions?.[0]?.textContent || '—'}</dd>
                <dt>Aroma</dt><dd>${aromaSummaryText()}</dd>
                ${pendingAppointment ? `<dt>Reservacion</dt><dd>Vincular cita #${pendingAppointment.id} (${fmtDateTime(pendingAppointment.start_datetime)})</dd>` : ''}
            </dl>`;

        if (sigEl) {
            const clientUrl = sigPads.sigIntakeClient?.toDataUrl() || '';
            sigEl.innerHTML = `
                <div class="boleta-summary-sig ${clientUrl ? '' : 'is-empty'}">
                    ${clientUrl ? `<img src="${clientUrl}" alt="Firma cliente ingreso">` : '<p class="muted">Sin firma de ingreso</p>'}
                    <p>Cliente · ingreso</p>
                </div>`;
        }
    }

    function closeWizard() {
        wizard?.classList.add('historial-hidden');
    }

    function resetBoletaWizardForm() {
        if (!form) return;
        ensureSigPads();
        form.reset();

        const plate = currentPlate || resolveActivePlate();
        if (plate) {
            document.getElementById('boleta_plate')?.setAttribute('value', plate);
            const plateDisp = document.getElementById('boleta_plate_display');
            if (plateDisp) plateDisp.value = plate;
        }

        ['boleta_intake_date', 'boleta_intake_time', 'boleta_estimated_time'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });

        clearIntakePhotos();

        sigPads.sigIntakeClient?.clear();

        const typeEl = document.getElementById('boleta_vehicle_type');
        if (typeEl) delete typeEl.dataset.userSet;

        const agreed = document.getElementById('boleta_agreed_price');
        if (agreed) {
            agreed.value = '0';
            agreed.removeAttribute('data-manual');
        }

        pendingAppointment = null;
        showPendingAppointment(null);
        if (servicesGrid) servicesGrid.innerHTML = '';
        document.getElementById('boletaOtherRow')?.classList.add('historial-hidden');
        document.getElementById('boletaAromaTypeRow')?.classList.add('historial-hidden');
        document.querySelectorAll('#boletaForm input[name="aroma_type"]').forEach((r) => { r.checked = false; });
        const otherInput = document.getElementById('boleta_service_other');
        if (otherInput) otherInput.value = '';

        const previewNum = document.getElementById('boleta_preview_number');
        if (previewNum) previewNum.value = '';

        const summary = document.getElementById('boletaSummary');
        const summarySigs = document.getElementById('boletaSummarySigs');
        if (summary) summary.innerHTML = '';
        if (summarySigs) summarySigs.innerHTML = '';

        setStep(1);
    }

    function showWizardPanel() {
        if (!wizard || !plateReadyForBoleta) return;
        ensureSigPads();
        wizard.classList.remove('historial-hidden');
        wizard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function applyVehicleType(typeEl, typeValue) {
        if (!typeEl || !typeValue) return;
        const options = [...typeEl.options].map((o) => o.value);
        if (options.includes(typeValue)) {
            typeEl.value = typeValue;
            return;
        }
        const vl = typeValue.toLowerCase();
        if (vl.includes('sedan')) typeEl.value = 'Sedan';
        else if (vl.includes('7') || vl.includes('xl')) typeEl.value = 'SUV XL 7 puestos';
        else if (vl.includes('suv') || vl.includes('5')) typeEl.value = 'SUV 5 puestos';
    }

    function applyVehicleFromHistory(data, overwrite) {
        const v = data?.vehicle;
        if (!v) return;

        const fields = {
            boleta_vehicle_brand: v.brand,
            boleta_vehicle_model: v.model,
            boleta_vehicle_color: v.color,
        };
        Object.entries(fields).forEach(([id, val]) => {
            const el = document.getElementById(id);
            if (!el || !val) return;
            if (overwrite || !el.value.trim()) el.value = val;
        });

        const typeEl = document.getElementById('boleta_vehicle_type');
        if (typeEl && v.type) {
            if (overwrite) delete typeEl.dataset.userSet;
            if (!typeEl.dataset.userSet) {
                applyVehicleType(typeEl, v.type);
                loadCatalog();
            }
        }
    }

    function prefillFromHistory(data, overwrite = false) {
        if (!data?.plate) return;
        document.getElementById('boleta_plate')?.setAttribute('value', data.plate.display);
        const plateDisp = document.getElementById('boleta_plate_display');
        if (plateDisp) plateDisp.value = data.plate.display;
        if (data.client) {
            const n = document.getElementById('boleta_client_name');
            const p = document.getElementById('boleta_client_phone');
            if (n && (overwrite || !n.value)) n.value = data.client.full_name || '';
            if (p && (overwrite || !p.value)) p.value = data.client.phone || '';
        }
        applyVehicleFromHistory(data, overwrite);
    }

    function openWizard(data) {
        try {
            if (!plateReadyForBoleta) {
                showToast('Busca la placa primero. Si no existe, crea la ficha de placa.', true);
                return;
            }
            const plate = resolveActivePlate();
            if (!plate) {
                showToast('Busca una placa primero en el campo de arriba.', true);
                return;
            }
            currentPlate = plate;
            document.getElementById('boleta_plate')?.setAttribute('value', plate);
            const plateDisp = document.getElementById('boleta_plate_display');
            if (plateDisp) plateDisp.value = data?.plate?.display || plate;
            fillIntakeDefaultsCostaRica();
            const rb = document.getElementById('boleta_received_by');
            if (rb && !rb.value) rb.value = document.body.dataset.staffName || '';
            if (data) prefillFromHistory(data, false);
            else prefillFromHistory(window.__lastPlateHistory, false);
            loadCatalog();
            showWizardPanel();
            setStep(1);
            setTimeout(() => refreshSigPadsForStep(4), 150);
        } catch (err) {
            console.error('openWizard', err);
            showToast('No se pudo abrir la boleta. Recarga la pagina (Ctrl+F5).', true);
        }
    }

    function escAttr(val) {
        return String(val ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    async function loadBoletasForPlate(plate) {
        if (!listEl || !plate) return;
        listEl.innerHTML = '<span>Cargando boletas...</span>';
        try {
            const res = await fetch(`boleta_api.php?action=list&plate=${encodeURIComponent(plate)}`);
            const data = await res.json();
            if (!data.ok) {
                listEl.textContent = data.error || 'Error al cargar';
                return;
            }
            if (!data.boletas?.length) {
                listEl.innerHTML = '<span class="muted">Sin boletas para esta placa.</span>';
                return;
            }
            listEl.innerHTML = data.boletas.map((b) => `
                <article class="boleta-mini-item">
                    <div>
                        <strong>${b.ticket_number}</strong>
                        <span class="boleta-status boleta-status-${b.status}">${b.status_label || b.status}</span>
                        <span class="muted">${fmtDateTime(b.intake_datetime)} · ${fmtColones(b.agreed_price)}</span>
                    </div>
                    <div class="boleta-mini-actions">
                        <a href="boleta_view.php?id=${b.id}&resumen=1&staff=1" class="btn-link">Ver</a>
                        ${b.whatsapp_href ? `<a href="${escAttr(b.whatsapp_href)}" class="btn-link btn-link-whatsapp" target="_blank" rel="noopener noreferrer">WhatsApp</a>` : ''}
                        ${b.status !== 'entregado' && b.status !== 'cancelado' ? `<button type="button" class="btn-link boleta-checkout-btn" data-id="${b.id}" data-num="${b.ticket_number}" data-agreed-price="${Math.round(Number(b.agreed_price) || 0)}" data-payment-method="${escAttr(b.payment_method || 'efectivo')}">Entregar</button>` : ''}
                    </div>
                </article>
            `).join('');
            listEl.querySelectorAll('.boleta-checkout-btn').forEach((btn) => {
                btn.addEventListener('click', () => openCheckout(
                    Number(btn.dataset.id),
                    btn.dataset.num,
                    btn.dataset.agreedPrice,
                    btn.dataset.paymentMethod
                ));
            });
        } catch (e) {
            listEl.textContent = 'No se pudo cargar el listado.';
        }
    }

    const paymentLabels = {
        efectivo: 'Efectivo',
        sinpe: 'SINPE',
        tarjeta: 'Tarjeta',
        transferencia: 'Transferencia',
        regalia: 'Regalia',
        canje: 'Canje',
        pendiente: 'Pendiente',
    };

    const aromaLabels = {
        carro_nuevo: 'Carro Nuevo',
        negro: 'Negro',
    };

    function toggleAromaTypeRow() {
        const checked = document.getElementById('boleta_wants_aroma')?.checked;
        const row = document.getElementById('boletaAromaTypeRow');
        row?.classList.toggle('historial-hidden', !checked);
        if (!checked) {
            row?.querySelectorAll('input[name="aroma_type"]').forEach((r) => { r.checked = false; });
        }
    }

    function selectedAromaType() {
        return document.querySelector('#boletaForm input[name="aroma_type"]:checked')?.value || '';
    }

    function aromaSummaryText() {
        if (!document.getElementById('boleta_wants_aroma')?.checked) return 'No';
        const type = selectedAromaType();
        return type ? 'Si · ' + (aromaLabels[type] || type) : 'Si';
    }

    function validateAromaSelection() {
        if (!document.getElementById('boleta_wants_aroma')?.checked) return true;
        if (selectedAromaType()) return true;
        showToast('Selecciona el tipo de aroma (Carro Nuevo o Negro).', true);
        setStep(3);
        return false;
    }

    function openCheckout(ticketId, ticketNum, agreedPrice, paymentMethod) {
        ensureSigPads();
        document.getElementById('checkout_ticket_id').value = String(ticketId);
        document.getElementById('checkoutTicketLabel').textContent = 'Boleta ' + ticketNum;
        document.getElementById('checkout_date').value = todayCr();
        document.getElementById('checkout_time').value = nowTimeCr();
        const priceEl = document.getElementById('checkout_agreed_price');
        const payEl = document.getElementById('checkout_payment_method');
        const hintEl = document.getElementById('checkoutIntakePaymentHint');
        const price = Math.round(Number(agreedPrice) || 0);
        const payment = paymentMethod || 'efectivo';
        if (priceEl) priceEl.value = String(price);
        if (payEl) payEl.value = payment;
        if (hintEl) {
            hintEl.textContent = 'Al ingreso: ' + fmtColones(price) + ' · ' + (paymentLabels[payment] || payment) + '. Ajuste aqui si cambio al entregar.';
        }
        sigPads.sigCheckoutClient?.clear();
        if (checkoutModal?.parentElement !== document.body) {
            document.body.appendChild(checkoutModal);
        }
        checkoutModal?.classList.remove('historial-hidden');
        document.body.classList.add('boleta-modal-open');
        refreshCheckoutSigPads();
    }

    function closeCheckout() {
        setCheckoutSaving(false);
        checkoutModal?.classList.add('historial-hidden');
        document.body.classList.remove('boleta-modal-open');
    }

    btnNew?.addEventListener('click', () => {
        openWizard(window.__lastPlateHistory || null);
    });

    btnClose?.addEventListener('click', closeWizard);

    stepsNav?.querySelectorAll('li').forEach((li) => {
        li.addEventListener('click', () => {
            const target = Number(li.dataset.step);
            if (target === currentStep) return;
            if (target > currentStep && !validateStep(target)) return;
            setStep(target);
        });
    });

    btnPrev?.addEventListener('click', () => setStep(Math.max(1, currentStep - 1)));
    btnNext?.addEventListener('click', () => {
        if (!validateStep(currentStep + 1)) return;
        setStep(Math.min(5, currentStep + 1));
    });

    document.getElementById('boleta_wants_aroma')?.addEventListener('change', toggleAromaTypeRow);

    const intakePhotos = [];
    const intakePhotoUrls = new Map();

    function intakePhotoKey(file) {
        return [file.name, file.size, file.lastModified].join('|');
    }

    function renderIntakePhotos() {
        const list = document.getElementById('boletaPhotoList');
        const nameEl = document.getElementById('boletaPhotoName');
        if (list) {
            list.innerHTML = '';
            intakePhotos.forEach((file, index) => {
                const item = document.createElement('div');
                item.className = 'boleta-photo-item';
                if (String(file.type || '').startsWith('image/')) {
                    if (!intakePhotoUrls.has(file)) {
                        intakePhotoUrls.set(file, URL.createObjectURL(file));
                    }
                    const img = document.createElement('img');
                    img.src = intakePhotoUrls.get(file);
                    img.alt = file.name || 'Foto del ingreso';
                    item.appendChild(img);
                } else {
                    const label = document.createElement('span');
                    label.className = 'boleta-photo-file';
                    label.textContent = file.name || 'Archivo';
                    item.appendChild(label);
                }
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'boleta-photo-remove';
                remove.dataset.index = String(index);
                remove.setAttribute('aria-label', 'Quitar foto');
                remove.textContent = '×';
                item.appendChild(remove);
                list.appendChild(item);
            });
        }
        if (nameEl) {
            const count = intakePhotos.length;
            nameEl.textContent = count === 0
                ? ''
                : count === 1
                    ? '1 foto lista. Puedes tomar otra.'
                    : count + ' fotos listas. Puedes seguir agregando.';
        }
    }

    function addIntakePhotos(fileList) {
        const known = new Set(intakePhotos.map(intakePhotoKey));
        Array.from(fileList || []).forEach((file) => {
            const key = intakePhotoKey(file);
            if (known.has(key)) return;
            known.add(key);
            intakePhotos.push(file);
        });
        renderIntakePhotos();
    }

    function clearIntakePhotos() {
        intakePhotos.splice(0).forEach((file) => {
            const url = intakePhotoUrls.get(file);
            if (url) URL.revokeObjectURL(url);
            intakePhotoUrls.delete(file);
        });
        const camera = document.getElementById('boleta_photo_camera');
        const gallery = document.getElementById('boleta_photo_gallery');
        if (camera) camera.value = '';
        if (gallery) gallery.value = '';
        renderIntakePhotos();
    }

    function bindPhotoPicker(inputId, buttonId) {
        const input = document.getElementById(inputId);
        document.getElementById(buttonId)?.addEventListener('click', () => input?.click());
        input?.addEventListener('change', () => {
            addIntakePhotos(input.files);
            input.value = '';
        });
    }

    bindPhotoPicker('boleta_photo_camera', 'boletaAddCamera');
    bindPhotoPicker('boleta_photo_gallery', 'boletaAddGallery');

    document.getElementById('boletaPhotoList')?.addEventListener('click', (e) => {
        const button = e.target.closest('.boleta-photo-remove');
        if (!button) return;
        const index = Number(button.dataset.index);
        if (!Number.isInteger(index) || index < 0 || index >= intakePhotos.length) return;
        const [removed] = intakePhotos.splice(index, 1);
        const url = removed ? intakePhotoUrls.get(removed) : null;
        if (url) URL.revokeObjectURL(url);
        if (removed) intakePhotoUrls.delete(removed);
        renderIntakePhotos();
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const plate = resolveActivePlate();
        if (!plate) {
            showToast('Busca una placa primero.', true);
            return;
        }
        currentPlate = plate;
        const intake = readIntakeFromForm();
        if (!intake.intake_date || !intake.intake_time) {
            showToast('Selecciona fecha y hora de ingreso en el formulario.', true);
            setStep(1);
            return;
        }
        if (!validateAromaSelection()) return;
        const fd = new FormData(form);
        fd.delete('photo[]');
        fd.delete('photo');
        intakePhotos.forEach((file) => fd.append('photo[]', file, file.name || 'foto.jpg'));
        fd.set('plate', plate);
        fd.set('intake_date', intake.intake_date);
        fd.set('intake_time', intake.intake_time);
        if (intake.estimated_time) {
            fd.set('estimated_time', intake.estimated_time);
        }
        fd.set('services_json', JSON.stringify(collectServices()));
        fd.set('sig_intake_client', sigPads.sigIntakeClient?.toDataUrl() || '');
        fd.append('action', 'create');
        setBoletaSaving(true);
        let keepSavingOverlay = false;
        const savingOverlay = document.getElementById('boletaSavingOverlay');
        try {
            const res = await fetch('boleta_api.php', { method: 'POST', body: fd });
            let data;
            try {
                data = await res.json();
            } catch (parseErr) {
                console.error('boleta create parse', parseErr);
                showToast('Respuesta invalida del servidor.', true);
                return;
            }
            if (!res.ok || !data.ok) {
                showToast(data.error || 'Error al crear boleta', true);
                return;
            }
            showToast(data.message || 'Boleta creada');
            resetBoletaWizardForm();
            closeWizard();
            try {
                if (data.history && window.renderPlateHistory) {
                    window.renderPlateHistory(data.history);
                }
                loadBoletasForPlate(currentPlate);
            } catch (uiErr) {
                console.warn('boleta post-create ui', uiErr);
            }
            if (data.ticket_id) {
                keepSavingOverlay = true;
                const savingText = savingOverlay?.querySelector('.boleta-saving-text');
                const savingHint = savingOverlay?.querySelector('.boleta-saving-hint');
                if (savingText) savingText.textContent = 'Boleta creada';
                if (savingHint) savingHint.textContent = 'Abriendo resumen de la boleta...';
                setTimeout(() => { window.location.href = 'boleta_view.php?id=' + data.ticket_id + '&resumen=1&staff=1'; }, 800);
            }
        } catch (err) {
            console.error('boleta create', err);
            showToast('Error de conexion', true);
        } finally {
            if (!keepSavingOverlay) setBoletaSaving(false);
        }
    });

    checkoutForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(checkoutForm);
        fd.set('sig_checkout_client', sigPads.sigCheckoutClient?.toDataUrl() || '');
        fd.append('action', 'checkout');
        setCheckoutSaving(true);
        try {
            const res = await fetch('boleta_api.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (!data.ok) {
                showToast(data.error || 'Error', true);
                return;
            }
            showToast(data.message || 'Entrega registrada');
            closeCheckout();
            if (data.history && window.renderPlateHistory) {
                window.renderPlateHistory(data.history);
            }
            loadBoletasForPlate(currentPlate);
        } catch (err) {
            showToast('Error al registrar entrega', true);
        } finally {
            setCheckoutSaving(false);
        }
    });

    document.getElementById('boletaCheckoutClose')?.addEventListener('click', closeCheckout);
    document.getElementById('boletaCheckoutBackdrop')?.addEventListener('click', closeCheckout);

    let sigResizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(sigResizeTimer);
        sigResizeTimer = setTimeout(() => {
            if (currentStep === 4) sigPads.sigIntakeClient?.resize();
            if (checkoutModal && !checkoutModal.classList.contains('historial-hidden')) {
                sigPads.sigCheckoutClient?.resize();
            }
        }, 200);
    });

    document.getElementById('boleta_vehicle_type')?.addEventListener('change', () => {
        document.getElementById('boleta_vehicle_type').dataset.userSet = '1';
        loadCatalog();
    });

    document.getElementById('boleta_agreed_price')?.addEventListener('input', () => {
        document.getElementById('boleta_agreed_price')?.setAttribute('data-manual', '1');
    });

    window.BoletaHistorial = {
        onPlateReady(plate, historyData) {
            currentPlate = plate;
            window.__lastPlateHistory = historyData;
            showBoletaSection(plate);
            prefillFromHistory(historyData, true);
            loadBoletasForPlate(plate);
            loadCatalog();
        },
        onPlateHidden: hideBoletaSection,
        openCheckout,
    };

    loadCatalog();
    setStep(1);

    if (window.__pendingBoletaPlate?.ready) {
        const pending = window.__pendingBoletaPlate;
        window.__pendingBoletaPlate = null;
        window.BoletaHistorial.onPlateReady(pending.plate, pending.data);
    }
})();

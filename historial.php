<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$noteServicesCatalog = plateNoteServicesCatalog($conn);
$pageScript = 'assets/js/historial.js';
$pageScriptsExtra = ['assets/js/boleta_historial.js'];
require 'includes/header.php';
?>
<section class="historial-hero">
    <div class="historial-hero-inner">
        <p class="hero-kicker">Consulta rapida · Sin login</p>
        <h2>Historial por placa</h2>
        <p class="historial-lead">Busca lavados, acercamientos y contactos. Registra interacciones aunque aun no tengas todos los datos del cliente.</p>
        <div class="hero-actions historial-hero-actions">
            <a href="login.php" class="btn-ghost">Ingresar al panel</a>
        </div>
    </div>
</section>

<section class="card historial-panel plate-notes-alert historial-hidden" id="plateNotesAlert" role="status">
    <div class="plate-notes-alert-head">
        <h3 class="historial-section-title">Recordatorios de hoy <span class="plate-notes-alert-count" id="plateNotesAlertCount">0</span></h3>
        <p class="muted small">Notas cuya fecha ya llego. Desactivalas cuando las hayas atendido.</p>
    </div>
    <div class="plate-notes-alert-list" id="plateNotesAlertList"></div>
</section>

<section class="card historial-search-card" id="plateHistorialApp">
    <form id="plateSearchForm" class="historial-search-form" autocomplete="off">
        <label for="plate_query" class="historial-search-label">Numero de placa</label>
        <div class="historial-search-row">
            <input
                type="text"
                id="plate_query"
                name="plate"
                class="historial-plate-input"
                placeholder="Ej. ABC123"
                maxlength="12"
                required
                autofocus
            >
            <button type="submit" class="btn-accent historial-search-btn">Buscar</button>
        </div>
    </form>
    <p id="plateSearchHint" class="muted small historial-hint">Solo letras y numeros. Puedes registrar con la placa aunque no exista el cliente.</p>
</section>

<div id="plateNotFound" class="card historial-panel historial-hidden">
    <h3>Placa sin historial</h3>
    <p class="muted">La placa <strong id="plateNotFoundLabel"></strong> no esta en el sistema. Puedes registrarla ahora.</p>
    <p class="muted small">La boleta de ingreso estara disponible despues de crear la ficha de placa.</p>
    <div class="historial-actions-row">
        <button type="button" class="btn-accent" id="btnEnsurePlate">Crear ficha de placa</button>
    </div>
</div>

<div id="plateResults" class="historial-hidden">
    <section class="card historial-panel historial-summary-card">
        <div class="historial-plate-badge" id="resultPlateBadge"></div>
        <div class="historial-stats-grid" id="resultStats"></div>
        <div id="resultClientBlock" class="historial-client-block historial-hidden">
            <h4>Cliente vinculado</h4>
            <p id="resultClientName" class="historial-client-name"></p>
            <p id="resultClientContact" class="muted"></p>
        </div>
    </section>

    <section class="card historial-panel loyalty-panel">
        <h3 class="historial-section-title">Programa de lealtad</h3>
        <p class="muted small" id="loyaltyProgramNote"></p>

        <div class="loyalty-bday-card" id="loyaltyBirthdayCard" data-state="sin_fecha">
            <div class="loyalty-bday-top">
                <span class="loyalty-bday-icon" aria-hidden="true">🎂</span>
                <div class="loyalty-bday-body">
                    <strong class="loyalty-bday-headline" id="loyaltyBirthdayHeadline">Lavada de cumpleanos</strong>
                    <p class="loyalty-bday-detail" id="loyaltyBirthdayDetail"></p>
                    <p class="loyalty-birth-date historial-hidden" id="loyaltyBirthDateLine"></p>
                </div>
                <span class="loyalty-bday-state" id="loyaltyBirthdayState">SIN FECHA</span>
            </div>
            <form id="loyaltyBirthForm" class="loyalty-birth-form historial-hidden" autocomplete="off">
                <input type="hidden" id="loyalty_plate" name="plate">
                <div class="form-group">
                    <label for="loyalty_birth_date">Fecha de cumpleanos</label>
                    <input type="date" name="birth_date" id="loyalty_birth_date" required>
                </div>
                <button type="submit" class="btn-accent btn-sm" id="loyaltyBirthSubmit">Agregar cumpleanos</button>
                <button type="button" class="btn-secondary-historial btn-sm historial-hidden" id="loyaltyBirthCancel">Cancelar</button>
            </form>
            <div class="loyalty-birthday-actions">
                <button type="button" class="btn-secondary-historial btn-sm historial-hidden" id="loyaltyEditBirthBtn">Editar cumpleanos</button>
                <button type="button" class="btn-accent btn-sm historial-hidden" id="loyaltyRedeemBtn">Usar lavada de cumpleanos</button>
            </div>
        </div>

        <div class="loyalty-grid">
            <div class="loyalty-box">
                <span class="loyalty-box-lbl">Lavadas del programa</span>
                <span class="loyalty-box-num" id="loyaltyWashCount">0</span>
            </div>
            <div class="loyalty-box loyalty-box-next" id="loyaltyNextWashBox">
                <span class="loyalty-box-lbl">Proxima lavada (<span id="loyaltyNextWashNumber">#1</span>)</span>
                <span class="loyalty-box-val" id="loyaltyNextWashReward">Sin premio</span>
            </div>
            <div class="loyalty-box">
                <span class="loyalty-box-lbl">Siguiente premio</span>
                <span class="loyalty-box-val" id="loyaltyNextReward">—</span>
            </div>
        </div>
        <div class="loyalty-banner historial-hidden" id="loyaltyBanner" role="status"></div>

        <details class="loyalty-rules">
            <summary>Reglas del programa</summary>
            <ul id="loyaltyRulesList" class="loyalty-rules-list muted small"></ul>
        </details>
    </section>

    <section class="card historial-panel">
        <h3 class="historial-section-title">Registrar interaccion</h3>
        <p class="muted small">Acercamiento, contacto, redes sociales u otra nota — sin necesidad de agendar servicio.</p>
        <form id="plateInteractionForm" class="grid grid-2 historial-form">
            <input type="hidden" id="interaction_plate" name="plate">
            <div class="form-group form-group-full">
                <label>Tipo</label>
                <select name="kind" id="interaction_kind">
                    <option value="acercamiento">Acercamiento (ofreci servicio)</option>
                    <option value="contacto">Contacto / seguimiento</option>
                    <option value="redes_sociales">Redes sociales</option>
                    <option value="nota">Nota general</option>
                </select>
                <p class="muted small">Se registra con la fecha y hora actual (Costa Rica).</p>
            </div>
            <div class="form-group form-group-full">
                <label>Detalle</label>
                <textarea name="notes" id="interaction_notes" rows="2" placeholder="Ej. Ofreci combo tapiceria, cliente pedira pensarlo..."></textarea>
            </div>
            <div class="form-group-full">
                <button type="submit" class="btn-accent">Guardar interaccion</button>
            </div>
        </form>
    </section>

    <section class="card historial-panel">
        <h3 class="historial-section-title">Datos del cliente <span class="muted small">(opcional)</span></h3>
        <form id="plateClientForm" class="grid grid-2 historial-form">
            <input type="hidden" id="client_plate" name="plate">
            <div class="form-group">
                <label>Nombre</label>
                <input type="text" name="full_name" id="client_full_name" placeholder="Nombre completo">
            </div>
            <div class="form-group">
                <label>Vehiculo / referencia</label>
                <input type="text" name="vehicle_label" id="client_vehicle_label" placeholder="Ej. RAV4 gris">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="client_email">
            </div>
            <div class="form-group">
                <label>Celular</label>
                <input type="tel" name="phone" id="client_phone">
            </div>
            <p class="form-group-full muted small">Nombre + email o celular para vincular o crear cliente.</p>
            <div class="form-group-full">
                <button type="submit" class="btn-secondary-historial">Vincular / actualizar cliente</button>
            </div>
        </form>
    </section>

    <section class="card historial-panel plate-notes-panel">
        <div class="plate-notes-head">
            <div>
                <h3 class="historial-section-title">Notas con fecha</h3>
                <p class="muted small">Recordatorios asociados a este vehiculo (ej. proximo lavado, revisar tapiceria).</p>
            </div>
            <button type="button" class="btn-accent btn-sm" id="btnTogglePlateNote">Agregar nota con fecha</button>
        </div>
        <form id="plateNoteForm" class="grid grid-2 historial-form plate-note-form historial-hidden">
            <input type="hidden" id="note_plate" name="plate">
            <div class="form-group form-group-full">
                <label for="note_text">Nota</label>
                <textarea name="note" id="note_text" rows="2" placeholder="Ej. Llamar para ofrecer lavado de motor" required></textarea>
            </div>
            <div class="form-group">
                <label for="note_remind_on">Fecha asociada</label>
                <input type="date" name="remind_on" id="note_remind_on" required>
            </div>
            <?php if ($noteServicesCatalog !== []): ?>
            <div class="form-group form-group-full plate-note-services-field">
                <label>Servicios relacionados <span class="muted small">(opcional)</span></label>
                <div class="plate-note-services-grid">
                    <?php foreach ($noteServicesCatalog as $svc): ?>
                        <label class="plate-note-service-check">
                            <input type="checkbox" name="service_ids[]" value="<?= (int) $svc['id'] ?>">
                            <span><?= e($svc['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            <div class="form-group-full plate-note-form-actions">
                <button type="submit" class="btn-accent">Guardar nota</button>
                <button type="button" class="btn-secondary-historial" id="btnCancelPlateNote">Cancelar</button>
            </div>
        </form>
        <div id="plateNotesList" class="plate-notes-list"></div>
        <p id="plateNotesEmpty" class="muted historial-hidden">Sin notas con fecha para esta placa.</p>
    </section>

    <section class="card historial-panel">
        <h3 class="historial-section-title">Linea de tiempo</h3>
        <div id="plateTimeline" class="historial-timeline"></div>
        <p id="plateTimelineEmpty" class="muted historial-hidden">Sin movimientos registrados aun.</p>
    </section>

    <section class="card historial-panel boleta-panel historial-hidden" id="boletaListSection">
        <div class="boleta-panel-head">
            <div>
                <h3 class="historial-section-title">Boleta de ingreso</h3>
                <p class="muted small">Placa <strong id="boletaSectionPlate"></strong></p>
            </div>
            <button type="button" class="btn-accent btn-sm" id="btnNewBoleta">Nueva boleta</button>
        </div>
        <div id="plateBoletaList" class="boleta-mini-list muted small"></div>

        <div id="boletaWizardPanel" class="boleta-wizard-inline historial-hidden">
            <div class="boleta-wizard-inline-head">
                <h4 class="historial-section-title">Completar boleta</h4>
                <button type="button" class="boleta-close" id="boletaWizardClose" aria-label="Cerrar">&times;</button>
            </div>

            <div class="boleta-progress-wrap">
                <div class="boleta-progress-track">
                    <div class="boleta-progress-bar" id="boletaProgressBar"></div>
                </div>
                <p class="boleta-step-label muted small" id="boletaStepLabel">Paso 1 de 5 · Cliente y vehiculo</p>
            </div>

            <ol class="boleta-steps" id="boletaStepsNav">
                <li class="active" data-step="1"><span>1</span> Cliente</li>
                <li data-step="2"><span>2</span> Servicio</li>
                <li data-step="3"><span>3</span> Revision</li>
                <li data-step="4"><span>4</span> Firma cliente</li>
                <li data-step="5"><span>5</span> Confirmar</li>
            </ol>

            <form id="boletaForm" class="boleta-form historial-form" enctype="multipart/form-data">
                <input type="hidden" name="plate" id="boleta_plate">
                <input type="hidden" name="services_json" id="boleta_services_json">

                <div class="boleta-step-pane active" data-step="1">
                    <div class="boleta-doc-row">
                        <div class="form-group"><label>Boleta No.</label><input type="text" id="boleta_preview_number" readonly placeholder="Al guardar" class="boleta-readonly"></div>
                        <div class="form-group"><label>Placa</label><input type="text" id="boleta_plate_display" readonly class="boleta-readonly"></div>
                        <div class="form-group"><label>Fecha ingreso</label><input type="date" name="intake_date" id="boleta_intake_date" required></div>
                    </div>
                    <div class="boleta-doc-row boleta-doc-row-times">
                        <div class="form-group"><label>Hora ingreso</label><input type="time" name="intake_time" id="boleta_intake_time" required></div>
                        <div class="form-group"><label>Hora est. entrega</label><input type="time" name="estimated_time" id="boleta_estimated_time"></div>
                    </div>
                    <h4 class="historial-section-title boleta-block-title">1. Datos del cliente</h4>
                    <div class="form-group form-group-full">
                        <label for="boleta_client_name">Nombre completo</label>
                        <input type="text" name="client_full_name" id="boleta_client_name" required>
                    </div>
                    <div class="grid grid-2 boleta-client-row">
                        <div class="form-group"><label for="boleta_client_phone">Telefono</label><input type="tel" name="client_phone" id="boleta_client_phone"></div>
                        <div class="form-group"><label for="boleta_received_by">Recibido por (empleado)</label><input type="text" name="received_by_name" id="boleta_received_by"></div>
                    </div>
                    <h4 class="historial-section-title boleta-block-title">2. Datos del vehiculo</h4>
                    <div class="grid grid-2">
                        <div class="form-group"><label for="boleta_vehicle_brand">Marca</label><input type="text" name="vehicle_brand" id="boleta_vehicle_brand"></div>
                        <div class="form-group"><label for="boleta_vehicle_model">Modelo</label><input type="text" name="vehicle_model" id="boleta_vehicle_model"></div>
                        <div class="form-group"><label for="boleta_vehicle_color">Color</label><input type="text" name="vehicle_color" id="boleta_vehicle_color"></div>
                        <div class="form-group">
                            <label for="boleta_vehicle_type">Tipo de vehiculo</label>
                            <select name="vehicle_type" id="boleta_vehicle_type">
                                <option value="Sedan">Sedan</option>
                                <option value="SUV 5 puestos" selected>SUV 5 puestos</option>
                                <option value="SUV XL 7 puestos">SUV XL / 7 puestos</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="boleta-step-pane" data-step="2">
                    <div id="boletaApptBanner" class="boleta-appt-banner historial-hidden" role="status"></div>
                    <h4 class="historial-section-title boleta-block-title">3. Servicio solicitado</h4>
                        <div id="boletaServicesGrid" class="boleta-services-grid"></div>
                        <div class="form-group boleta-other-row historial-hidden" id="boletaOtherRow">
                            <label for="boleta_service_other">Otro — ¿que se hizo?</label>
                            <input type="text" name="service_other" id="boleta_service_other" placeholder="Ej: Detallado de motor, Pulido faros...">
                            <p class="muted small">Escribe el servicio y define su precio en el recuadro <strong>Otro</strong> de arriba.</p>
                        </div>
                        <div class="boleta-pay-row grid grid-2">
                            <div class="form-group"><label>Precio acordado (₡)</label><input type="number" name="agreed_price" id="boleta_agreed_price" min="0" step="1" value="0" required></div>
                            <div class="form-group"><label>Forma de pago</label>
                                <select name="payment_method" id="boleta_payment_method">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="sinpe">SINPE</option>
                                    <option value="tarjeta">Tarjeta</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="regalia">Regalia</option>
                                    <option value="canje">Canje</option>
                                    <option value="pendiente">Pendiente</option>
                                </select>
                            </div>
                        </div>
                        <div class="boleta-check-row">
                            <label class="boleta-check"><input type="checkbox" name="wants_aroma" id="boleta_wants_aroma" value="1"> Desea aroma</label>
                            <label class="boleta-check"><input type="checkbox" name="wants_invoice" id="boleta_wants_invoice" value="1"> Desea factura electronica</label>
                        </div>
                        <div id="boletaAromaTypeRow" class="boleta-aroma-type-row historial-hidden form-group-full">
                            <label class="muted small">Tipo de aroma</label>
                            <div class="boleta-aroma-options">
                                <label class="boleta-radio"><input type="radio" name="aroma_type" value="carro_nuevo"> Carro Nuevo</label>
                                <label class="boleta-radio"><input type="radio" name="aroma_type" value="negro"> Negro</label>
                            </div>
                        </div>
                </div>

                <div class="boleta-step-pane" data-step="3">
                    <h4 class="historial-section-title boleta-block-title">4. Revision de ingreso</h4>
                        <div class="boleta-review-grid">
                            <fieldset class="boleta-fieldset">
                                <legend>Exterior</legend>
                                <label class="boleta-radio"><input type="radio" name="exterior_status" value="sin_danos" checked> Sin danos visibles</label>
                                <label class="boleta-radio"><input type="radio" name="exterior_status" value="con_observaciones"> Con observaciones</label>
                            </fieldset>
                            <fieldset class="boleta-fieldset">
                                <legend>Interior</legend>
                                <label class="boleta-radio"><input type="radio" name="interior_status" value="sin_observaciones" checked> Sin observaciones</label>
                                <label class="boleta-radio"><input type="radio" name="interior_status" value="con_observaciones"> Con observaciones</label>
                            </fieldset>
                            <fieldset class="boleta-fieldset">
                                <legend>Foto / video</legend>
                                <label class="boleta-radio"><input type="radio" name="media_recorded" value="1"> Si</label>
                                <label class="boleta-radio"><input type="radio" name="media_recorded" value="0" checked> No</label>
                            </fieldset>
                        </div>
                        <div class="form-group boleta-notes-block form-group-full">
                            <label for="boleta_preexisting">Observaciones / danos preexistentes</label>
                            <textarea name="preexisting_notes" id="boleta_preexisting" rows="6" class="boleta-notes-field" placeholder="Describa rayones, abolladuras, manchas u otros danos visibles al ingreso..."></textarea>
                        </div>
                        <div class="boleta-upload-zone">
                            <div class="boleta-upload-label">
                                <span class="boleta-upload-icon">📷</span>
                                <span><strong>Fotos del ingreso</strong> (opcional)</span>
                                <span class="muted small">Toma una foto y vuelve a pulsar para agregar otra. Las anteriores se conservan.</span>
                            </div>
                            <div class="boleta-upload-actions">
                                <button type="button" class="btn-accent btn-sm" id="boletaAddCamera">Tomar foto</button>
                                <button type="button" class="btn-secondary-historial btn-sm" id="boletaAddGallery">Elegir de galeria</button>
                            </div>
                            <input type="file" id="boleta_photo_camera" accept="image/*" capture="environment" class="boleta-upload-input-hidden">
                            <input type="file" id="boleta_photo_gallery" accept="image/*,.pdf" multiple class="boleta-upload-input-hidden">
                            <div id="boletaPhotoList" class="boleta-photo-list"></div>
                            <p class="boleta-upload-name muted small" id="boletaPhotoName"></p>
                        </div>
                    <h4 class="historial-section-title boleta-block-title">5. Objetos de valor</h4>
                        <div class="boleta-check-row">
                            <label class="boleta-radio"><input type="radio" name="valuables_left" value="0" checked> No se dejan objetos</label>
                            <label class="boleta-radio"><input type="radio" name="valuables_left" value="1"> Si, especificar:</label>
                        </div>
                        <div class="form-group form-group-full"><input type="text" name="valuables_detail" id="boleta_valuables_detail" placeholder="Objetos dejados en el vehiculo"></div>
                    <div class="boleta-legal muted small">
                        <h4>6. Condiciones del servicio</h4>
                        <ul class="boleta-legal-list">
                            <li>El cliente declara haber retirado o revisado sus objetos personales y de valor.</li>
                            <li>El negocio no se responsabiliza por dinero, joyas, documentos, equipos electronicos u otros objetos dejados dentro del vehiculo.</li>
                            <li>Todo dano preexistente visible se anota en esta boleta y, de ser posible, se documenta con fotos o video.</li>
                            <li>El negocio no se responsabiliza por piezas flojas, quebradas, deterioradas, mal instaladas o en mal estado previo.</li>
                            <li>El cliente debe revisar el vehiculo al momento de la entrega. Cualquier observacion debe hacerse antes de retirarlo del local.</li>
                        </ul>
                    </div>
                </div>

                <div class="boleta-step-pane" data-step="4">
                    <h4 class="historial-section-title boleta-block-title">7. Firma del cliente — ingreso</h4>
                    <p class="muted small">El cliente firma conforme con la revision de ingreso del vehiculo.</p>
                    <div class="boleta-sig-card boleta-sig-single">
                        <div class="boleta-sig-card-head">
                            <strong>Firma de ingreso</strong>
                            <span class="muted small">Cliente · conforme con revision al recibir el vehiculo</span>
                        </div>
                        <div class="sig-pad-wrap" data-sig="sigIntakeClient">
                            <canvas class="sig-pad" id="sigIntakeClient"></canvas>
                            <span class="sig-placeholder">Firme aqui</span>
                        </div>
                        <button type="button" class="sig-clear-btn sig-clear" data-target="sigIntakeClient">Limpiar firma</button>
                    </div>
                </div>

                <div class="boleta-step-pane" data-step="5">
                    <h4 class="historial-section-title boleta-block-title">Resumen</h4>
                    <div id="boletaSummary" class="boleta-summary"></div>
                    <div id="boletaSummarySigs" class="boleta-summary-sigs"></div>
                </div>

                <footer class="boleta-wizard-footer">
                    <button type="button" class="btn-secondary-historial" id="boletaPrev">Anterior</button>
                    <button type="button" class="btn-accent" id="boletaNext">Siguiente</button>
                    <button type="submit" class="btn-accent historial-hidden" id="boletaSubmit">Crear boleta y reservacion</button>
                </footer>
            </form>
            <div id="boletaSavingOverlay" class="boleta-saving-overlay historial-hidden" aria-live="polite" aria-busy="false">
                <div class="boleta-saving-box">
                    <span class="boleta-spinner" aria-hidden="true"></span>
                    <p class="boleta-saving-text">Guardando boleta...</p>
                    <p class="muted small boleta-saving-hint">Subiendo datos y reservacion</p>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="boleta-modal historial-hidden" id="boletaCheckoutModal" role="dialog" aria-modal="true">
        <div class="boleta-modal-backdrop" id="boletaCheckoutBackdrop"></div>
        <div class="boleta-modal-card">
            <div id="boletaCheckoutSavingOverlay" class="boleta-saving-overlay boleta-modal-saving historial-hidden" aria-live="polite" aria-busy="false">
                <div class="boleta-saving-box">
                    <span class="boleta-spinner" aria-hidden="true"></span>
                    <p class="boleta-saving-text">Registrando entrega...</p>
                    <p class="muted small boleta-saving-hint">Guardando firma y datos</p>
                </div>
            </div>
            <header class="boleta-modal-head">
                <h3>Entrega de vehiculo</h3>
                <button type="button" class="boleta-close" id="boletaCheckoutClose">&times;</button>
            </header>
            <form id="boletaCheckoutForm" enctype="multipart/form-data">
                <input type="hidden" name="ticket_id" id="checkout_ticket_id">
                <p class="muted small" id="checkoutTicketLabel"></p>
                <div class="grid grid-2">
                    <div class="form-group"><label>Fecha salida</label><input type="date" name="checkout_date" id="checkout_date" required></div>
                    <div class="form-group"><label>Hora salida</label><input type="time" name="checkout_time" id="checkout_time" required></div>
                </div>
                <p class="muted small" id="checkoutIntakePaymentHint"></p>
                <div class="grid grid-2 boleta-checkout-pay-row">
                    <div class="form-group">
                        <label for="checkout_agreed_price">Monto a cobrar (₡)</label>
                        <input type="number" name="agreed_price" id="checkout_agreed_price" min="0" step="1" required>
                    </div>
                    <div class="form-group">
                        <label for="checkout_payment_method">Forma de pago</label>
                        <?= boletaPaymentMethodSelectHtml('efectivo', 'payment_method', 'checkout_payment_method') ?>
                    </div>
                </div>
                <div class="boleta-sig-card boleta-sig-single">
                    <div class="boleta-sig-card-head">
                        <strong>Firma del cliente — entrega del vehiculo</strong>
                        <span class="muted small">Cliente · conforme al retirar el vehiculo</span>
                    </div>
                    <div class="sig-pad-wrap" data-sig="sigCheckoutClient">
                        <canvas class="sig-pad" id="sigCheckoutClient"></canvas>
                        <span class="sig-placeholder">Firme aqui</span>
                    </div>
                    <button type="button" class="sig-clear-btn sig-clear" data-target="sigCheckoutClient">Limpiar firma</button>
                </div>
                <div class="form-group">
                    <label>Foto de entrega (opcional)</label>
                    <input type="file" name="checkout_photo" accept="image/*,.pdf">
                </div>
                <button type="submit" class="btn-accent" id="boletaCheckoutSubmit">Confirmar entrega</button>
            </form>
        </div>
    </div>

<div id="historialToast" class="historial-toast historial-hidden" role="status"></div>

<p class="historial-footer-link muted">
    <a href="index.php">← Volver a reservas</a>
    <?php if (canManageBoletas()): ?>
        · <a href="boletas.php">Listado de boletas (admin)</a>
    <?php endif; ?>
</p>

<script>document.body.dataset.staffName = <?= json_encode($_SESSION['user']['full_name'] ?? '', JSON_UNESCAPED_UNICODE) ?>;</script>

<?php require 'includes/footer.php'; ?>

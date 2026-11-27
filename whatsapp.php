<?php
require_once 'config.php';
requireLogin();
requireModuleAccess('whatsapp');
require 'includes/header.php';
?>
<section class="card">
    <h3>Centro WhatsApp</h3>
    <p class="muted">Diseno tipo WhatsApp Web para atencion de clientes (demo visual).</p>
</section>

<section class="wa-shell">
    <aside class="wa-sidebar">
        <header class="wa-head">
            <strong>Conversaciones</strong>
        </header>
        <div class="wa-search">
            <input type="text" placeholder="Buscar o iniciar chat">
        </div>
        <div class="wa-chat-list">
            <button
                class="wa-chat-item active"
                type="button"
                data-chat-name="Maria Lopez"
                data-chat-avatar="ML"
                data-chat-status="en linea"
                data-chat-messages='[{"type":"in","text":"Hola, quiero reservar gelish para hoy.","time":"10:40"},{"type":"out","text":"Claro, te ofrezco 5:00 pm o 6:30 pm.","time":"10:41"},{"type":"in","text":"6:30 pm por favor.","time":"10:42"},{"type":"out","text":"Perfecto, te comparto confirmacion en un momento.","time":"10:43"}]'
            >
                <span class="wa-avatar">ML</span>
                <span class="wa-meta">
                    <strong>Maria Lopez</strong>
                    <small>Quiero cambio de cita para manana.</small>
                </span>
                <span class="wa-time">10:42</span>
            </button>
            <button
                class="wa-chat-item"
                type="button"
                data-chat-name="Ana Ruiz"
                data-chat-avatar="AR"
                data-chat-status="escribiendo..."
                data-chat-messages='[{"type":"in","text":"Hola, gracias por la confirmacion de ayer.","time":"09:10"},{"type":"out","text":"Con gusto Ana, te esperamos el jueves.","time":"09:12"},{"type":"in","text":"Perfecto, nos vemos.","time":"09:18"}]'
            >
                <span class="wa-avatar">AR</span>
                <span class="wa-meta">
                    <strong>Ana Ruiz</strong>
                    <small>Gracias por la confirmacion.</small>
                </span>
                <span class="wa-time">09:18</span>
            </button>
            <button
                class="wa-chat-item"
                type="button"
                data-chat-name="Carla M."
                data-chat-avatar="CM"
                data-chat-status="ultima vez hoy 08:22"
                data-chat-messages='[{"type":"in","text":"Que horarios tienen el viernes?","time":"Ayer"},{"type":"out","text":"Tenemos 2:00 pm, 4:30 pm y 6:00 pm.","time":"08:05"},{"type":"in","text":"Me sirve 4:30 pm.","time":"08:10"},{"type":"out","text":"Listo, ya quedo reservada.","time":"08:11"}]'
            >
                <span class="wa-avatar">CM</span>
                <span class="wa-meta">
                    <strong>Carla M.</strong>
                    <small>Que horarios tienen el viernes?</small>
                </span>
                <span class="wa-time">Ayer</span>
            </button>
        </div>
    </aside>

    <article class="wa-main">
        <header class="wa-head">
            <div class="wa-contact">
                <span class="wa-avatar" id="waActiveAvatar">ML</span>
                <div>
                    <strong id="waActiveName">Maria Lopez</strong>
                    <p class="muted" id="waActiveStatus">en linea</p>
                </div>
            </div>
        </header>

        <div class="wa-messages" id="waMessages">
            <div class="wa-bubble in">
                Hola, quiero reservar gelish para hoy.
                <span>10:40</span>
            </div>
            <div class="wa-bubble out">
                Claro, te ofrezco 5:00 pm o 6:30 pm.
                <span>10:41</span>
            </div>
            <div class="wa-bubble in">
                6:30 pm por favor.
                <span>10:42</span>
            </div>
            <div class="wa-bubble out">
                Perfecto, te comparto confirmacion en un momento.
                <span>10:43</span>
            </div>
        </div>

        <footer class="wa-compose">
            <button type="button" aria-label="Adjuntar">+</button>
            <input type="text" placeholder="Escribe un mensaje">
            <button type="button" class="wa-send">Enviar</button>
        </footer>
    </article>
</section>
<?php require 'includes/footer.php'; ?>

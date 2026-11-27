(function () {
    const form = document.getElementById('boletaViewCheckout');
    if (!form) return;

    function initSig(canvasId, hiddenId) {
        const canvas = document.getElementById(canvasId);
        const hidden = document.getElementById(hiddenId);
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        ctx.strokeStyle = '#1a1a1a';
        ctx.lineWidth = 2;
        let drawing = false;

        function pos(e) {
            const r = canvas.getBoundingClientRect();
            const x = (e.clientX ?? e.touches?.[0]?.clientX) - r.left;
            const y = (e.clientY ?? e.touches?.[0]?.clientY) - r.top;
            return { x: x * (canvas.width / r.width), y: y * (canvas.height / r.height) };
        }

        canvas.addEventListener('mousedown', (e) => { drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); });
        canvas.addEventListener('mousemove', (e) => { if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
        canvas.addEventListener('mouseup', () => { drawing = false; });
        canvas.addEventListener('touchstart', (e) => { drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); e.preventDefault(); }, { passive: false });
        canvas.addEventListener('touchmove', (e) => { if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); e.preventDefault(); }, { passive: false });
        canvas.addEventListener('touchend', () => { drawing = false; });

        form.addEventListener('submit', () => {
            if (hidden) hidden.value = canvas.toDataURL('image/png');
        });
    }

    initSig('sigCheckoutClientView', 'sig_checkout_client_field');
})();

// Interações do layout (sem framework): menu em acordeão, gaveta mobile, lista de
// atualizações, contagem regressiva, banner de cookies e ampliação de imagens.

const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

// Menu lateral em acordeão
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-accordion]');
    if (!btn) return;
    const open = btn.getAttribute('aria-expanded') !== 'true';
    btn.setAttribute('aria-expanded', String(open));
    const wrapper = btn.nextElementSibling;
    if (wrapper) wrapper.style.gridTemplateRows = open ? '1fr' : '0fr';
});

// Gaveta do menu (mobile)
const drawer = document.querySelector('[data-drawer]');
if (drawer) {
    const setDrawer = (show) => {
        drawer.classList.toggle('hidden', !show);
        document.body.style.overflow = show ? 'hidden' : '';
    };
    $$('[data-drawer-open]').forEach((b) => b.addEventListener('click', () => setDrawer(true)));
    $$('[data-drawer-close]').forEach((b) => b.addEventListener('click', () => setDrawer(false)));
    window.addEventListener('keydown', (e) => e.key === 'Escape' && setDrawer(false));
    window.matchMedia('(min-width: 1024px)').addEventListener('change', (m) => m.matches && setDrawer(false));
}

// "Últimas Atualizações": clicar na linha expande/recolhe o texto
$$('[data-ticker-row]').forEach((row) => {
    row.addEventListener('click', (e) => {
        if (e.target.closest('a')) return;
        const preview = row.querySelector('.tk-tickerPreview');
        const btn = row.querySelector('button');
        const open = !preview.classList.contains('is-open');
        preview.classList.toggle('is-open', open);
        if (open) {
            preview.removeAttribute('inert');
        } else {
            preview.setAttribute('inert', '');
        }
        btn.setAttribute('aria-expanded', String(open));
        btn.querySelector('svg').style.transform = open ? 'rotate(90deg)' : '';
    });
});

// Mapa do site (rodapé, mobile)
const footerToggle = document.querySelector('[data-footer-toggle]');
if (footerToggle) {
    footerToggle.addEventListener('click', () => {
        const nav = document.getElementById(footerToggle.getAttribute('aria-controls'));
        const open = footerToggle.getAttribute('aria-expanded') !== 'true';
        footerToggle.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('hidden', !open);
        nav.classList.toggle('grid', open);
    });
}

// Contagem regressiva
const cd = document.querySelector('[data-countdown]');
if (cd) {
    const end = new Date(cd.dataset.countdown).getTime();
    const pad = (n) => String(n).padStart(2, '0');
    const tick = () => {
        const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
        const parts = { d: Math.floor(s / 86400), h: Math.floor((s % 86400) / 3600), m: Math.floor((s % 3600) / 60), s: s % 60 };
        for (const [k, v] of Object.entries(parts)) {
            const el = cd.querySelector(`[data-cd="${k}"]`);
            if (el) el.textContent = pad(v);
        }
        if (s === 0) cd.hidden = true;
    };
    tick();
    setInterval(tick, 1000);
}

// Banner de cookies
const KEY = 'cookie-consent';
const banner = document.querySelector('[data-cookie-banner]');
if (banner) {
    if (!localStorage.getItem(KEY)) banner.classList.remove('hidden');
    $$('[data-cookie-choice]').forEach((b) =>
        b.addEventListener('click', () => {
            localStorage.setItem(KEY, b.dataset.cookieChoice);
            banner.classList.add('hidden');
        }),
    );
    $$('[data-cookie-prefs]').forEach((b) => b.addEventListener('click', () => banner.classList.remove('hidden')));
}

// Ampliar imagens das notícias
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('.zoom-preview');
    if (!trigger) return;
    const img = trigger.querySelector('img[data-news-expand]');
    const dialog = trigger.closest('.news-rich-content')?.parentElement.querySelector('dialog.zoom-dialog');
    if (!img || !dialog) return;
    dialog.innerHTML = '';
    const full = document.createElement('img');
    full.src = img.src;
    full.alt = img.alt;
    full.className = 'zoom-frame';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'zoom-close';
    close.setAttribute('aria-label', 'Fechar');
    close.textContent = '×';
    close.addEventListener('click', () => dialog.close());
    dialog.append(close, full);
    dialog.showModal();
    dialog.addEventListener('click', (ev) => ev.target === dialog && dialog.close(), { once: true });
});

// Minha Conta: trocar o personagem principal pelo seletor
const mainSelect = document.querySelector('[data-main-select]');
if (mainSelect) {
    const select = mainSelect.querySelector('select');
    select.addEventListener('change', () => {
        const id = select.value;
        const current = select.dataset.current;
        // A rota alterna: escolher outro marca o novo; voltar a "nenhum" desmarca o atual.
        const target = id || current;
        if (!target || id === current) return;
        mainSelect.action = mainSelect.dataset.url.replace('__ID__', target);
        mainSelect.submit();
    });
}

// Botões que mostram/escondem um bloco (ex.: "Alterar Senha" em Gerenciar Conta)
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-toggle-target]');
    if (btn) {
        const el = document.querySelector(btn.dataset.toggleTarget);
        const open = el.classList.toggle('hidden') === false;
        btn.setAttribute('aria-expanded', String(open));
        if (open) el.querySelector('input:not([type=hidden])')?.focus();
        return;
    }
    // Recursos ainda não implementados: o link não navega
    if (e.target.closest('a[aria-disabled="true"]')) e.preventDefault();
});

// Filtros que se aplicam sozinhos ao mudar (ex.: Rankings)
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    form.addEventListener('change', () => form.submit());
});

// Criar ticket: descrição da categoria, contador do título e prévia dos anexos.
document.querySelectorAll('[data-ticket-form]').forEach((form) => {
    const desc = form.querySelector('[data-cat-desc]');
    form.querySelectorAll('input[name="category"]').forEach((r) => r.addEventListener('change', () => { desc.textContent = r.dataset.desc; }));

    form.querySelectorAll('[data-count]').forEach((input) => {
        const out = form.querySelector(input.dataset.count);
        const update = () => { out.textContent = `${input.value.length}/${input.maxLength}`; };
        input.addEventListener('input', update);
        update();
    });

    const file = form.querySelector('[data-attach]');
    const count = form.querySelector('[data-attach-count]');
    const preview = form.querySelector('[data-attach-preview]');
    file?.addEventListener('change', () => {
        const dt = new DataTransfer();
        [...file.files].filter((f) => f.type.startsWith('image/') && f.size <= 2 * 1024 * 1024).slice(0, 3).forEach((f) => dt.items.add(f));
        if (dt.files.length < file.files.length) alert('Só são aceitas até 3 imagens de no máximo 2MB cada.');
        file.files = dt.files;
        count.textContent = `${file.files.length}/3 arquivos`;
        preview.replaceChildren(...[...file.files].map((f) => {
            const box = document.createElement('span');
            box.className = 'tk-thumb';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.alt = f.name;
            box.append(img);
            return box;
        }));
    });
});

// Recovery Key em 4 caixas (2FA): pula para a próxima caixa, aceita colar a chave inteira e libera "Continuar".
document.querySelectorAll('[data-rk-form]').forEach((form) => {
    const boxes = [...form.querySelectorAll('input[name="key[]"]')];
    const submit = form.querySelector('[data-rk-submit]');
    const update = () => { submit.disabled = boxes.some((b) => b.value.length !== 5); };
    boxes.forEach((box, i) => {
        box.addEventListener('input', () => {
            const raw = box.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            if (raw.length > 5) {
                // Colou a chave inteira: distribui pelas caixas.
                const full = (boxes.slice(0, i).map((b) => b.value).join('') + raw).slice(0, 20);
                boxes.forEach((b, j) => { b.value = full.slice(j * 5, j * 5 + 5); });
                boxes[Math.min(3, Math.floor(full.length / 5))].focus();
            } else {
                box.value = raw;
                if (raw.length === 5 && boxes[i + 1]) boxes[i + 1].focus();
            }
            update();
        });
        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && box.value === '' && boxes[i - 1]) boxes[i - 1].focus();
        });
    });
    update();
});

// Painel recolhível (Informações Pessoais)
document.querySelectorAll('[data-collapse]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const target = document.querySelector(btn.dataset.collapse);
        const open = btn.getAttribute('aria-expanded') !== 'true';
        btn.setAttribute('aria-expanded', String(open));
        target.hidden = !open;
    });
});

// QR code do 2FA (otpauth://) desenhado no navegador: o segredo não sai para nenhum serviço externo.
const qrBoxes = document.querySelectorAll('[data-qr]');
if (qrBoxes.length) {
    import('qrcode').then(({ default: QRCode }) => {
        qrBoxes.forEach((box) => {
            QRCode.toString(box.dataset.qr, { type: 'svg', margin: 0, errorCorrectionLevel: 'M' }).then((svg) => { box.innerHTML = svg; });
        });
    });
}

// Pedir confirmação antes de enviar: <form data-confirm="Tem certeza?"> ou <button data-confirm="...">
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirm]');
    if (form && !window.confirm(form.dataset.confirm)) e.preventDefault();
});
document.addEventListener('click', (e) => {
    const confirmable = e.target.closest('button[data-confirm], a[data-confirm]');
    if (confirmable && !window.confirm(confirmable.dataset.confirm)) {
        e.preventDefault();
        return;
    }

    // Copiar texto: <button data-copy="#seletor"> copia o texto do elemento indicado e vira "Copiada!";
    // <p data-copy> (sem valor) copia o próprio texto ao clicar.
    const copy = e.target.closest('[data-copy]');
    if (copy) {
        const source = copy.dataset.copy ? document.querySelector(copy.dataset.copy) : copy;
        if (source) {
            navigator.clipboard.writeText(source.textContent.trim()).then(() => {
                if (source !== copy) copy.textContent = 'Copiada!';
            });
        }
        return;
    }

    // Linha clicável: <tr data-href="..."> (links e botões dentro dela continuam funcionando)
    const row = e.target.closest('[data-href]');
    if (row && !e.target.closest('a, button, input, select, textarea, label')) window.location.href = row.dataset.href;
});

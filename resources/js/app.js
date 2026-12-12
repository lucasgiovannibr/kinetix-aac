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

// Tempo restante (<x-countdown>): <time data-countdown-until="ISO"> atualiza a cada segundo ("1h 56m", "12m 30s").
const countdowns = $$('[data-countdown-until]');
if (countdowns.length) {
    const remaining = (el) => {
        const s = Math.floor((new Date(el.dataset.countdownUntil).getTime() - Date.now()) / 1000);
        if (s <= 0) return el.dataset.countdownEnded;
        const d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
        return d > 0 ? `${d}d ${h}h` : h > 0 ? `${h}h ${m}m` : `${m}m ${s % 60}s`;
    };
    const tickAll = () => countdowns.forEach((el) => { el.textContent = remaining(el); });
    tickAll();
    setInterval(tickAll, 1000);
}

// Menu de ações (<x-dropdown>): o botão abre/fecha; clicar fora, num item ou Esc fecha; ↑/↓ andam entre os itens.
const closeDropdown = (box, focus = false) => {
    const toggle = box.querySelector('.rt-dropdown-toggle');
    box.querySelector('[role="menu"]').hidden = true;
    toggle.setAttribute('aria-expanded', 'false');
    if (focus) toggle.focus();
};
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('.rt-dropdown-toggle');
    $$('[data-dropdown]').forEach((box) => {
        if (!toggle || !box.contains(toggle)) closeDropdown(box);
    });
    if (!toggle) return;
    const box = toggle.closest('[data-dropdown]');
    const menu = box.querySelector('[role="menu"]');
    menu.hidden = !menu.hidden;
    toggle.setAttribute('aria-expanded', String(!menu.hidden));
    if (!menu.hidden) menu.querySelector('[role="menuitem"]')?.focus();
});
document.addEventListener('keydown', (e) => {
    const box = e.target.closest?.('[data-dropdown]');
    if (!box || box.querySelector('[role="menu"]').hidden) return;
    if (e.key === 'Escape') {
        e.preventDefault();
        closeDropdown(box, true);
    } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        const items = $$('[role="menuitem"]', box);
        const i = items.indexOf(document.activeElement);
        items[(i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length]?.focus();
    }
});
document.addEventListener('focusout', (e) => {
    const box = e.target.closest?.('[data-dropdown]');
    if (box && e.relatedTarget && !box.contains(e.relatedTarget)) closeDropdown(box);
});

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
        // Sempre há um principal: escolher outro personagem troca.
        const id = select.value;
        if (!id || id === select.dataset.current) return;
        mainSelect.action = mainSelect.dataset.url.replace('__ID__', id);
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

// Senha: botão de mostrar/ocultar (<x-field type="password">) e medidor de força (strength).
document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-password-toggle]');
    if (!button) return;
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    const text = show ? 'Ocultar senha' : 'Mostrar senha';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', text);
    button.dataset.tooltip = text;
    const [eye, eyeOff] = button.querySelectorAll('svg');
    eye?.classList.toggle('hidden', show);
    eyeOff?.classList.toggle('hidden', !show);
});

const PASSWORD_LEVELS = [
    ['Muito curta', 'danger'],
    ['Fraca', 'danger'],
    ['Razoável', 'warning'],
    ['Boa', 'success'],
    ['Forte', 'success'],
];
function passwordScore(value) {
    if (value.length < 8) return 0;
    const kinds = [/[a-z]/, /[A-Z]/, /\d/, /[^A-Za-z0-9]/].filter((r) => r.test(value)).length;
    let score = 1 + (kinds >= 2) + (kinds >= 3 || value.length >= 12) + (value.length >= 12 && kinds >= 3);
    if (/^(.)\1+$/.test(value) || /^(?:1234|abcd|senha|password|qwer)/i.test(value)) score = 1;
    return Math.min(score, 4);
}
$$('[data-password-meter]').forEach((meter) => {
    const input = document.getElementById(meter.dataset.passwordMeter);
    const bar = meter.querySelector('.rt-progress');
    const fill = bar?.firstElementChild;
    const text = meter.querySelector('[data-password-meter-text]');
    if (!input || !bar || !fill) return;
    input.addEventListener('input', () => {
        meter.hidden = input.value === '';
        const score = passwordScore(input.value);
        const [label, variant] = PASSWORD_LEVELS[score];
        const percent = Math.max(score, 0.5) * 25;
        fill.style.width = `${percent}%`;
        bar.setAttribute('aria-valuenow', String(percent));
        bar.classList.remove('rt-progress-danger', 'rt-progress-warning', 'rt-progress-success');
        bar.classList.add(`rt-progress-${variant}`);
        text.textContent = label;
        text.className = `rt-hint text-${variant}`;
    });
});

// Lista carregando: <form method="GET" data-loading-target="#lista"> deixa a lista com brilho de "carregando"
// (e aria-busy) enquanto a próxima página chega. Vale para envio normal e para data-autosubmit.
function markListLoading(form) {
    const target = form.dataset.loadingTarget && document.querySelector(form.dataset.loadingTarget);
    if (!target) return;
    target.classList.add('rt-loading');
    target.setAttribute('aria-busy', 'true');
}
document.addEventListener('submit', (e) => {
    if (!e.defaultPrevented && e.target.matches('form[data-loading-target]')) markListLoading(e.target);
});
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    $$('.rt-loading').forEach((el) => {
        el.classList.remove('rt-loading');
        el.removeAttribute('aria-busy');
    });
});

// Filtros que se aplicam sozinhos ao mudar (ex.: Rankings)
document.querySelectorAll('form[data-autosubmit]').forEach((form) => {
    form.addEventListener('change', () => {
        markListLoading(form);
        form.submit();
    });
});

// Criar ticket: campos que só valem para algumas categorias (data-show-for="report appeal") e contador do título.
document.querySelectorAll('[data-ticket-form]').forEach((form) => {
    const radios = [...form.querySelectorAll('input[name="category"]')];
    const sync = () => {
        const category = radios.find((r) => r.checked)?.value;
        form.querySelectorAll('[data-show-for]').forEach((box) => {
            const show = box.dataset.showFor.split(' ').includes(category);
            box.hidden = !show;
            box.querySelectorAll('input, select, textarea').forEach((el) => { el.disabled = !show; });
        });
    };
    radios.forEach((r) => r.addEventListener('change', sync));
    sync();

    form.querySelectorAll('[data-count]').forEach((input) => {
        const out = form.querySelector(input.dataset.count);
        const update = () => { out.textContent = `${input.value.length}/${input.maxLength}`; };
        input.addEventListener('input', update);
        update();
    });
});

// Escolha de arquivo (<x-file-input>): recusa tipo errado, arquivo grande e excesso, mostra nome/contagem e miniaturas.
function formatKb(kb) {
    return kb >= 1024 ? `${(kb / 1024).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} MB` : `${kb} KB`;
}
function fileMatchesAccept(file, accept) {
    if (!accept) return true;
    return accept.split(',').map((a) => a.trim().toLowerCase()).some((a) => (a.startsWith('.')
        ? file.name.toLowerCase().endsWith(a)
        : a.endsWith('/*') ? file.type.startsWith(a.slice(0, -1)) : file.type === a));
}
document.querySelectorAll('[data-file-input]').forEach((box) => {
    const input = box.querySelector('[data-file]');
    const status = box.querySelector('[data-file-status]');
    const preview = box.querySelector('[data-file-preview]');
    const max = Number(box.dataset.fileMax || 1);
    const maxKb = Number(box.dataset.fileMaxKb || 0);
    input.addEventListener('change', () => {
        const chosen = [...input.files];
        const ok = chosen.filter((f) => fileMatchesAccept(f, input.accept) && (!maxKb || f.size <= maxKb * 1024)).slice(0, max);
        if (ok.length < chosen.length) {
            const what = max > 1 ? `até ${max} arquivos` : 'um arquivo';
            const type = input.accept ? ' do tipo aceito' : '';
            const size = maxKb ? ` de até ${formatKb(maxKb)}${max > 1 ? ' cada' : ''}` : '';
            alertDialog({ title: 'Arquivo não aceito', message: `Escolha ${what}${type}${size}.` });
        }
        const dt = new DataTransfer();
        ok.forEach((f) => dt.items.add(f));
        input.files = dt.files;
        status.textContent = box.dataset.fileMax
            ? `${ok.length}/${max} arquivos`
            : (ok[0] ? `${ok[0].name} (${formatKb(Math.max(1, Math.round(ok[0].size / 1024)))})` : 'Nenhum arquivo escolhido');
        status.title = ok.map((f) => f.name).join(', ');
        preview?.replaceChildren(...ok.filter((f) => f.type.startsWith('image/')).map((f) => {
            const thumb = document.createElement('span');
            thumb.className = 'rt-file-thumb';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            img.alt = f.name;
            thumb.append(img);
            return thumb;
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

// Campos condicionais: <div data-show-if="type=article,ticker"> só aparece quando o campo "type" do mesmo
// formulário (rádio ou select) vale um desses valores. Os campos escondidos são desativados para não irem no envio.
document.querySelectorAll('form').forEach((form) => {
    if (!form.querySelector('[data-show-if]')) return;
    // Busca os blocos a cada vez: linhas novas (ex.: opções adicionadas) também têm data-show-if.
    const update = () => form.querySelectorAll('[data-show-if]').forEach((block) => {
        const [name, values] = block.dataset.showIf.split('=');
        const show = values.split(',').includes(form.elements[name]?.value ?? '');
        block.hidden = !show;
        block.querySelectorAll('input, select, textarea').forEach((field) => { field.disabled = !show; });
    });
    form.addEventListener('change', update);
    update();
});

// Lista editável de opções (<x-form.option-list>): adicionar, remover, subir/descer, Enter cria a próxima
// e colar várias linhas numa caixa cria uma opção por linha.
document.querySelectorAll('[data-option-list]').forEach((list) => {
    const items = list.querySelector('[data-option-items]');
    const template = list.querySelector('[data-option-template]');
    const addButton = list.querySelector('[data-option-add]');
    const counter = list.querySelector('[data-option-count]');
    const min = Number(list.dataset.min || 0);
    const max = Number(list.dataset.max || 100);
    const placeholder = list.dataset.placeholder || 'Opção';
    const rows = () => [...items.querySelectorAll('[data-option-row]')];

    const refresh = () => {
        const all = rows();
        all.forEach((row, i) => {
            const input = row.querySelector('[data-option-input]');
            row.querySelector('[data-option-number]').textContent = i + 1;
            input.placeholder = `${placeholder} ${i + 1}`;
            input.setAttribute('aria-label', `${placeholder} ${i + 1}`);
            row.querySelector('[data-option-up]').disabled = i === 0;
            row.querySelector('[data-option-down]').disabled = i === all.length - 1;
            row.querySelector('[data-option-remove]').disabled = all.length <= min;
        });
        addButton.disabled = all.length >= max;
        if (counter) counter.textContent = all.length;
    };

    const addRow = (after = null, value = '') => {
        if (rows().length >= max) return null;
        const row = template.content.firstElementChild.cloneNode(true);
        const index = `n${Date.now()}${Math.floor(Math.random() * 1000)}`;
        row.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace('__i__', index);
            if (field.value === '__i__') field.value = index;
        });
        row.querySelector('[data-option-input]').value = value;
        after ? after.after(row) : items.append(row);
        refresh();
        list.closest('form')?.dispatchEvent(new Event('change'));
        return row;
    };

    addButton.addEventListener('click', () => addRow()?.querySelector('input').focus());

    items.addEventListener('click', (e) => {
        const row = e.target.closest('[data-option-row]');
        if (!row) return;
        if (e.target.closest('[data-option-remove]') && rows().length > min) {
            const next = row.nextElementSibling || row.previousElementSibling;
            row.remove();
            next?.querySelector('input').focus();
        } else if (e.target.closest('[data-option-up]') && row.previousElementSibling) {
            row.previousElementSibling.before(row);
        } else if (e.target.closest('[data-option-down]') && row.nextElementSibling) {
            row.nextElementSibling.after(row);
        } else {
            return;
        }
        refresh();
    });

    // Imagem da opção: pré-visualiza o arquivo escolhido; "tirar a imagem" limpa o arquivo e a imagem que já existia.
    const showImage = (row, url) => {
        const preview = row.querySelector('[data-option-preview]');
        if (!preview) return;
        preview.hidden = !url;
        if (url) preview.src = url; else preview.removeAttribute('src');
        row.querySelector('[data-option-placeholder]')?.classList.toggle('hidden', !!url);
        row.querySelector('[data-option-clear-image]')?.classList.toggle('invisible', !url);
    };
    items.addEventListener('change', (e) => {
        if (!e.target.matches('[data-option-file]')) return;
        const row = e.target.closest('[data-option-row]');
        const file = e.target.files[0];
        showImage(row, file ? URL.createObjectURL(file) : null);
        if (file) row.querySelector('[data-option-remove-image]').value = '0';
    });
    items.addEventListener('click', (e) => {
        if (!e.target.closest('[data-option-clear-image]')) return;
        const row = e.target.closest('[data-option-row]');
        row.querySelector('[data-option-file]').value = '';
        row.querySelector('[data-option-image-from]').value = '';
        row.querySelector('[data-option-remove-image]').value = '1';
        showImage(row, null);
    });

    items.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || !e.target.matches('[data-option-input]')) return;
        e.preventDefault();
        const row = e.target.closest('[data-option-row]');
        const next = row.nextElementSibling;
        (next && next.querySelector('input').value === '' ? next : addRow(row))?.querySelector('input').focus();
    });

    items.addEventListener('paste', (e) => {
        if (!e.target.matches('[data-option-input]')) return;
        const lines = (e.clipboardData?.getData('text') || '').split(/\r?\n/).map((l) => l.trim()).filter(Boolean);
        if (lines.length < 2) return;
        e.preventDefault();
        let row = e.target.closest('[data-option-row]');
        e.target.value = lines.shift();
        for (const line of lines) {
            const next = row.nextElementSibling;
            if (next && next.querySelector('input').value === '') {
                next.querySelector('input').value = line;
                row = next;
            } else {
                const added = addRow(row, line);
                if (!added) break;
                row = added;
            }
        }
        refresh();
    });

    refresh();
});

// Enquete de ranking: subir/descer muda a ordem dos <li data-rank-row> (os inputs ranking[] vão na ordem da tela).
document.querySelectorAll('[data-rank-list]').forEach((list) => {
    const refresh = () => {
        const rows = [...list.querySelectorAll('[data-rank-row]')];
        rows.forEach((row, i) => {
            row.querySelector('[data-rank-number]').textContent = i + 1;
            row.querySelector('[data-rank-up]').disabled = i === 0;
            row.querySelector('[data-rank-down]').disabled = i === rows.length - 1;
        });
    };
    list.addEventListener('click', (e) => {
        const row = e.target.closest('[data-rank-row]');
        const button = e.target.closest('[data-rank-up], [data-rank-down]');
        if (!row || !button) return;
        if (button.matches('[data-rank-up]') && row.previousElementSibling) row.previousElementSibling.before(row);
        if (button.matches('[data-rank-down]') && row.nextElementSibling) row.nextElementSibling.after(row);
        refresh();
        button.focus();
    });
    refresh();
});

// Limite de caixas marcadas: <div data-max-checked="3"> desativa as outras ao chegar no limite (0 = sem limite).
document.querySelectorAll('[data-max-checked]').forEach((group) => {
    const max = Number(group.dataset.maxChecked);
    if (!max) return;
    const boxes = [...group.querySelectorAll('input[type=checkbox]')];
    const update = () => {
        const full = boxes.filter((box) => box.checked).length >= max;
        boxes.forEach((box) => { box.disabled = full && !box.checked; });
    };
    group.addEventListener('change', update);
    update();
});

// Atalho de duração: <button data-date-add="7" data-date-from="inicio" data-date-to="fim"> preenche o campo "fim"
// (datetime-local) com o "inicio" + 7 dias (aceita fração: 0.25 = 6 horas). Com o início vazio, conta a partir de data-date-now (o "agora" no fuso do
// site, que é como o servidor lê esses campos), ou do relógio do navegador se ele faltar.
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-date-add]');
    if (!btn) return;
    const form = btn.closest('form');
    const from = form?.elements[btn.dataset.dateFrom];
    const to = form?.elements[btn.dataset.dateTo];
    if (!to) return;
    const base = from?.value || btn.dataset.dateNow;
    const start = base ? new Date(base) : new Date();
    start.setTime(start.getTime() + Number(btn.dataset.dateAdd) * 86400000);
    const pad = (n) => String(n).padStart(2, '0');
    to.value = `${start.getFullYear()}-${pad(start.getMonth() + 1)}-${pad(start.getDate())}T${pad(start.getHours())}:${pad(start.getMinutes())}`;
    to.dispatchEvent(new Event('change', { bubbles: true }));
});

// Modais (<x-modal>): data-modal-open="#id" abre; data-modal-close fecha; clicar fora ou Esc fecha,
// a não ser que o modal tenha data-modal-static (dismissible=false).
document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
        e.preventDefault();
        document.querySelector(opener.dataset.modalOpen)?.showModal();
        return;
    }
    const closer = e.target.closest('[data-modal-close]');
    if (closer) {
        closer.closest('dialog')?.close('cancel');
        return;
    }
    if (e.target.matches('dialog.rt-modal:not([data-modal-static])')) e.target.close('cancel');
});
$$('dialog.rt-modal[data-modal-static]').forEach((d) => {
    d.addEventListener('cancel', (e) => e.preventDefault());
    // O Chrome fecha no 2º Esc mesmo com o cancel bloqueado; segurar a tecla impede isso.
    d.addEventListener('keydown', (e) => e.key === 'Escape' && e.preventDefault());
});
$$('dialog.rt-modal[data-modal-autoopen]').forEach((d) => d.showModal());

// Confirmação e aviso do site (<x-modal.dialogs>, já nos layouts). NUNCA use window.confirm/alert:
// await confirmDialog({ message }) devolve true/false; await alertDialog({ message }) só avisa.
const dialog = document.querySelector('[data-dialog]');

function openDialog({ message, title, confirmText = 'Confirmar', cancelText = 'Cancelar', variant = 'primary', tone = 'question', cancelable = true, typeToConfirm = null }) {
    if (!dialog) {
        console.error('<x-modal.dialogs /> não está no layout desta página.');
        return Promise.resolve(!cancelable);
    }
    if (dialog.open) dialog.close('cancel');
    dialog.querySelector('.rt-modal-title').textContent = title ?? (cancelable ? 'Confirmar ação' : 'Aviso');
    dialog.querySelector('[data-dialog-message]').textContent = message;
    const toneBox = dialog.querySelector('[data-modal-tone]');
    toneBox.className = `rt-modal-tone rt-modal-tone-${tone}`;
    toneBox.replaceChildren(dialog.querySelector(`[data-dialog-tone="${tone}"]`).content.cloneNode(true));
    const ok = dialog.querySelector('[data-dialog-confirm]');
    ok.textContent = confirmText;
    ok.classList.remove('rt-btn-success', 'rt-btn-danger');
    if (variant !== 'primary') ok.classList.add(`rt-btn-${variant}`);
    const cancel = dialog.querySelector('[data-dialog-cancel]');
    cancel.textContent = cancelText;
    cancel.hidden = !cancelable;
    // typeToConfirm: o botão só libera depois de digitar esse texto (ex.: o nome da guilda).
    const typeBox = dialog.querySelector('[data-dialog-type]');
    const typeInput = typeBox.querySelector('input');
    typeBox.hidden = !typeToConfirm;
    typeInput.value = '';
    typeBox.querySelector('[data-dialog-type-text]').textContent = typeToConfirm ?? '';
    ok.disabled = !!typeToConfirm;
    typeInput.oninput = () => { ok.disabled = typeInput.value.trim() !== typeToConfirm; };
    typeInput.onkeydown = (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (!ok.disabled) dialog.close('confirm');
        }
    };
    dialog.returnValue = '';
    dialog.showModal();
    (typeToConfirm ? typeInput : ok).focus();
    return new Promise((resolve) => {
        dialog.addEventListener('close', () => resolve(dialog.returnValue === 'confirm'), { once: true });
    });
}
dialog?.querySelector('[data-dialog-confirm]').addEventListener('click', () => dialog.close('confirm'));

function confirmDialog(options) {
    return openDialog({ ...options, cancelable: true });
}

function alertDialog({ tone = 'warning', confirmText = 'Entendi', ...options }) {
    return openDialog({ ...options, tone, confirmText, cancelable: false });
}

// Toasts (<x-toast.stack>, já nos layouts): aviso rápido no canto que some sozinho.
// toast('Copiado!') / toast('Falhou.', { type: 'error' }). type: success | error | warning | info; duration 0 = fica.
const toastBox = document.querySelector('[data-toasts]');

function toast(message, { type = 'success', duration = type === 'error' ? 7000 : 4500 } = {}) {
    if (!toastBox) return;
    const item = document.createElement('div');
    item.className = `rt-toast rt-toast-${type}`;
    if (type === 'error') item.setAttribute('role', 'alert');
    const text = document.createElement('span');
    text.className = 'rt-toast-text';
    text.textContent = message;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'rt-toast-x';
    close.setAttribute('aria-label', 'Fechar aviso');
    close.append(toastBox.querySelector('[data-toast-close]').content.cloneNode(true));
    item.append(toastBox.querySelector(`[data-toast-icon="${type}"]`)?.content.cloneNode(true) ?? '', text, close);

    let timer;
    let remaining = duration;
    let startedAt;
    const dismiss = () => {
        clearTimeout(timer);
        item.classList.add('is-leaving');
        setTimeout(() => item.remove(), 200);
    };
    const start = () => {
        if (!duration) return;
        startedAt = Date.now();
        timer = setTimeout(dismiss, remaining);
    };
    // Parado enquanto o mouse está em cima, para dar tempo de ler.
    item.addEventListener('mouseenter', () => {
        clearTimeout(timer);
        remaining -= Date.now() - startedAt;
    });
    item.addEventListener('mouseleave', start);
    close.addEventListener('click', dismiss);

    toastBox.append(item);
    $$('.rt-toast:not(.is-leaving)', toastBox).slice(0, -4).forEach((old) => old.remove());
    start();
}
if (toastBox?.dataset.toastFlash) {
    const flash = JSON.parse(toastBox.dataset.toastFlash);
    toast(flash.message, { type: flash.type });
}

// Tooltip: data-tooltip="Texto" em qualquer elemento. O title="" nativo também vira tooltip do site
// (o atributo sai ao passar o mouse, então a caixinha do navegador nunca aparece). No celular, tocar num
// elemento que não é link/botão mostra a tooltip por alguns segundos.
const tooltipSelector = '[data-tooltip], [title]:not(iframe, link, style, html)';
const tip = document.createElement('div');
tip.className = 'rt-tooltip';
tip.id = 'rt-tooltip';
tip.setAttribute('role', 'tooltip');
document.body.append(tip);
let tipTarget = null;
let tipTimer;

function tooltipText(el) {
    const title = el.getAttribute('title');
    if (title !== null) {
        el.removeAttribute('title');
        if (title && !el.dataset.tooltip) el.dataset.tooltip = title;
        if (title && !el.hasAttribute('aria-label') && !el.textContent.trim()) el.setAttribute('aria-label', title);
    }
    return el.dataset.tooltip?.trim();
}

function showTooltip(el) {
    const text = tooltipText(el);
    if (!text) return;
    clearTimeout(tipTimer);
    tipTarget = el;
    tip.textContent = text;
    if (el.textContent.trim() && el.getAttribute('aria-label') !== text) el.setAttribute('aria-describedby', tip.id);
    const box = el.getBoundingClientRect();
    const center = box.left + box.width / 2;
    const left = Math.min(Math.max(center - tip.offsetWidth / 2, 6), window.innerWidth - tip.offsetWidth - 6);
    const above = box.top - tip.offsetHeight - 8;
    tip.dataset.side = above < 6 ? 'bottom' : 'top';
    tip.style.top = `${above < 6 ? box.bottom + 8 : above}px`;
    tip.style.left = `${left}px`;
    tip.style.setProperty('--arrow-x', `${center - left}px`);
    tip.classList.add('is-visible');
}

function hideTooltip() {
    clearTimeout(tipTimer);
    if (tipTarget?.getAttribute('aria-describedby') === tip.id) tipTarget.removeAttribute('aria-describedby');
    tipTarget = null;
    tip.classList.remove('is-visible');
}

document.addEventListener('pointerover', (e) => {
    if (e.pointerType !== 'mouse') return;
    const el = e.target.closest(tooltipSelector);
    if (el && el !== tipTarget) showTooltip(el);
});
document.addEventListener('pointerout', (e) => {
    if (tipTarget && !tipTarget.contains(e.relatedTarget)) hideTooltip();
});
document.addEventListener('pointerup', (e) => {
    if (e.pointerType === 'mouse') return;
    const el = e.target.closest(tooltipSelector);
    if (!el || el.closest('a, button, input, select, textarea, label, summary')) return;
    showTooltip(el);
    tipTimer = setTimeout(hideTooltip, 2500);
});
document.addEventListener('focusin', (e) => {
    const el = e.target.closest(tooltipSelector);
    if (el?.matches(':focus-visible')) showTooltip(el);
});
document.addEventListener('focusout', hideTooltip);
document.addEventListener('keydown', (e) => e.key === 'Escape' && hideTooltip());
window.addEventListener('scroll', hideTooltip, { passive: true, capture: true });

// Opções do modal a partir de data-confirm, data-confirm-title, data-confirm-button e data-confirm-variant.
// Sem elas, o botão do modal copia o texto e a cor do botão que disparou a ação.
function confirmOptions(source, button) {
    const label = button?.textContent.trim().replace(/\s+/g, ' ');
    const variant = source.dataset.confirmVariant
        ?? ['danger', 'success'].find((v) => button?.classList.contains(`rt-btn-${v}`) || button?.classList.contains(`rt-dropdown-item-${v}`))
        ?? 'primary';
    return {
        message: source.dataset.confirm,
        title: source.dataset.confirmTitle,
        confirmText: source.dataset.confirmButton ?? (label && label.length <= 30 ? label : 'Confirmar'),
        variant,
        tone: variant === 'danger' ? 'danger' : 'question',
        typeToConfirm: source.dataset.confirmType || null,
    };
}

// Pedir confirmação antes de enviar: <form data-confirm="Tem certeza?">, <button data-confirm="..."> ou <a data-confirm="...">
const confirmedForms = new WeakSet();
document.addEventListener('submit', async (e) => {
    const form = e.target;
    const submitter = e.submitter;
    const source = submitter?.matches('[data-confirm]') ? submitter : form.closest('form[data-confirm]');
    if (!source) return;
    if (confirmedForms.has(form)) {
        confirmedForms.delete(form);
        return;
    }
    e.preventDefault();
    const button = submitter ?? form.querySelector('button:not([type]), [type="submit"]');
    if (await confirmDialog(confirmOptions(source, button))) {
        confirmedForms.add(form);
        form.requestSubmit(submitter ?? undefined);
    }
});
document.addEventListener('click', async (e) => {
    const link = e.target.closest('a[data-confirm]');
    if (link) {
        e.preventDefault();
        if (await confirmDialog(confirmOptions(link, link))) {
            link.target === '_blank' ? window.open(link.href, '_blank', 'noopener') : window.location.assign(link.href);
        }
        return;
    }

    // Preencher campo: <button data-fill-target="#campo" data-fill-text="..."> põe o texto no campo
    // (pede confirmação se já houver algo escrito) e deixa o cursor no fim para editar.
    // Opcional: data-fill-id-target="#escondido" data-fill-id="3" guarda qual texto foi escolhido.
    const fill = e.target.closest('[data-fill-target]');
    if (fill) {
        const field = document.querySelector(fill.dataset.fillTarget);
        if (field && (field.value.trim() === '' || await confirmDialog({ message: 'Substituir o texto que já está escrito?', confirmText: 'Substituir' }))) {
            field.value = fill.dataset.fillText;
            const idField = fill.dataset.fillIdTarget && document.querySelector(fill.dataset.fillIdTarget);
            if (idField) idField.value = fill.dataset.fillId;
            field.focus();
            field.setSelectionRange(field.value.length, field.value.length);
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }
        return;
    }

    // Toast por atributo: <button data-toast="Mensagem" data-toast-type="error">
    const toastTrigger = e.target.closest('[data-toast]');
    if (toastTrigger) {
        toast(toastTrigger.dataset.toast, { type: toastTrigger.dataset.toastType ?? 'success' });
        return;
    }

    // Copiar texto: <button data-copy="#seletor"> copia o texto do elemento indicado (uma linha por item de lista);
    // <p data-copy> (sem valor) copia o próprio texto; data-copy-text="..." copia esse texto (<x-copy>).
    const copy = e.target.closest('[data-copy], [data-copy-text]');
    if (copy) {
        const source = copy.dataset.copy ? document.querySelector(copy.dataset.copy) : copy;
        const text = copy.dataset.copyText ?? source?.innerText.trim();
        if (text) {
            navigator.clipboard.writeText(text).then(() => {
                copy.classList.add('is-copied');
                setTimeout(() => copy.classList.remove('is-copied'), 1500);
                toast('Copiado para a área de transferência.');
            }, () => toast('Não foi possível copiar. Selecione o texto e copie manualmente.', { type: 'error' }));
        }
        return;
    }

    // Linha clicável: <tr data-href="..."> (links e botões dentro dela continuam funcionando)
    const row = e.target.closest('[data-href]');
    if (row && !e.target.closest('a, button, input, select, textarea, label')) window.location.href = row.dataset.href;
});

// Limite de caixas marcadas: <form data-max-checked="5"> com <span data-checked-count>; ao chegar no limite as demais travam.
document.querySelectorAll('form[data-max-checked]').forEach((form) => {
    const max = Number(form.dataset.maxChecked);
    const boxes = [...form.querySelectorAll('input[type="checkbox"]:not(:disabled)')];
    const counter = form.querySelector('[data-checked-count]');
    const sync = () => {
        const checked = boxes.filter((box) => box.checked).length;
        if (counter) counter.textContent = checked;
        boxes.forEach((box) => { if (!box.checked) box.disabled = checked >= max; });
    };
    form.addEventListener('change', sync);
    sync();
});

// Páginas trocadas no navegador: <section data-paginate="20"> com itens [data-paginate-item] e botões [data-paginate-go].
document.querySelectorAll('[data-paginate]').forEach((box) => {
    const perPage = Number(box.dataset.paginate);
    const items = [...box.querySelectorAll('[data-paginate-item]')];
    const pages = Math.max(1, Math.ceil(items.length / perPage));
    const info = box.querySelector('[data-paginate-info]');
    let current = 1;
    const show = (page) => {
        current = Math.min(pages, Math.max(1, page));
        items.forEach((item, i) => { item.hidden = Math.floor(i / perPage) + 1 !== current; });
        const from = Math.max(1, Math.min(current - 1, pages - 2));
        box.querySelectorAll('[data-paginate-go]').forEach((btn) => {
            const go = btn.dataset.paginateGo;
            const n = Number(go);
            if (n) {
                btn.hidden = n < from || n > from + 2;
                btn.classList.toggle('is-active', n === current);
            } else {
                btn.classList.toggle('is-disabled', (go === 'first' || go === 'prev') ? current === 1 : current === pages);
            }
        });
        if (info) {
            const total = Number(info.dataset.total);
            info.textContent = `Mostrando ${(current - 1) * perPage + 1}-${Math.min(current * perPage, total)} de ${total.toLocaleString('pt-BR')} conquistas`;
        }
    };
    box.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-paginate-go]');
        if (!btn) return;
        const go = btn.dataset.paginateGo;
        show({ first: 1, prev: current - 1, next: current + 1, last: pages }[go] ?? Number(go));
    });
});

// Botão de envio liberado só com os campos obrigatórios preenchidos: <form data-require-filled> (o botão começa disabled).
document.querySelectorAll('form[data-require-filled]').forEach((form) => {
    const fields = [...form.querySelectorAll('[required]')];
    const submit = form.querySelector('button[type="submit"], button:not([type])');
    const sync = () => { submit.disabled = fields.some((field) => !field.value.trim()); };
    form.addEventListener('input', sync);
    sync();
});

// Abas do formulário de filtros: <form data-filter-tabs> com [data-filter-tab], [data-filter-pane] e o input [data-filter-tab-input].
document.querySelectorAll('[data-filter-tabs]').forEach((form) => {
    const input = form.querySelector('[data-filter-tab-input]');
    form.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-filter-tab]');
        if (!btn) return;
        const key = btn.dataset.filterTab;
        input.value = key;
        form.querySelectorAll('[data-filter-tab]').forEach((b) => {
            b.classList.toggle('is-active', b === btn);
            b.setAttribute('aria-selected', String(b === btn));
        });
        form.querySelectorAll('[data-filter-pane]').forEach((pane) => { pane.hidden = pane.dataset.filterPane !== key; });
    });
});

// Select que libera campos: <select data-enables="[seletor]"> deixa os campos ativos só com uma opção escolhida.
document.querySelectorAll('select[data-enables]').forEach((select) => {
    const sync = () => document.querySelectorAll(select.dataset.enables).forEach((el) => { el.disabled = !select.value; });
    select.addEventListener('change', sync);
    sync();
});

// Conferir conta no ajuste de coins: <input data-coin-lookup="url" data-coin-lookup-target="#saida">.
// Ao sair do campo, busca a conta e mostra o nome e o saldo (ou avisa que não existe).
document.addEventListener('change', async (e) => {
    const input = e.target.closest('[data-coin-lookup]');
    if (!input) return;
    const out = document.querySelector(input.dataset.coinLookupTarget);
    if (!out) return;
    const key = input.value.trim();
    if (key === '') { out.hidden = true; return; }
    out.hidden = false;
    out.className = '-mt-2 text-[11px] text-muted';
    out.textContent = 'Procurando a conta...';
    try {
        const res = await fetch(`${input.dataset.coinLookup}?account=${encodeURIComponent(key)}`, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        const n = (v) => Number(v).toLocaleString('pt-BR');
        if (data.found) {
            out.className = '-mt-2 text-[11px] text-success';
            out.textContent = `Conta ${data.name}: ${n(data.coins_transferable)} transferíveis e ${n(data.coins)} não transferíveis.`;
        } else {
            out.className = '-mt-2 text-[11px] text-danger';
            out.textContent = 'Nenhuma conta com esse número, nome ou e-mail.';
        }
    } catch {
        out.hidden = true;
    }
});

// Botão enviando: ao enviar um formulário POST, o botão que enviou ganha um spinner e o formulário não
// é enviado de novo (evita compra, lance ou resgate em dobro por clique duplo). Fica por último no
// arquivo para rodar depois do data-confirm. Formulário GET (filtros) só com data-loading;
// data-no-loading desliga.
const sendingForms = new Set();

function resetSending() {
    sendingForms.clear();
    $$('.rt-btn.is-loading').forEach((b) => {
        b.classList.remove('is-loading');
        b.removeAttribute('aria-busy');
    });
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || form.hasAttribute('data-no-loading') || form.target === '_blank') return;
    if (form.method !== 'post' && !form.hasAttribute('data-loading')) return;
    if (sendingForms.has(form)) {
        e.preventDefault();
        return;
    }
    sendingForms.add(form);
    const button = e.submitter ?? form.querySelector('button:not([type]), [type="submit"]');
    button?.classList.add('is-loading');
    button?.setAttribute('aria-busy', 'true');
    // Se a página não trocar (download, erro de rede), libera de novo depois de um tempo.
    setTimeout(resetSending, 15000);
});
// Voltar com o botão "voltar" do navegador traz a página da memória ainda "enviando".
window.addEventListener('pageshow', (e) => e.persisted && resetSending());

// Busca rápida do painel (<x-admin.command>): Ctrl+K / ⌘K abre e fecha. As páginas do menu filtram aqui mesmo;
// contas, personagens, tickets e pedidos vêm de data-command-url (JSON). ↑/↓ escolhem, Enter abre.
const command = document.querySelector('[data-command]');
if (command) {
    const input = command.querySelector('[data-command-input]');
    const pages = $$('[data-command-page]', command);
    const pagesBox = command.querySelector('[data-command-pages]');
    const remote = command.querySelector('[data-command-remote]');
    const status = command.querySelector('[data-command-status]');
    const icons = Object.fromEntries($$('template[data-command-icon]', command).map((t) => [t.dataset.commandIcon, t]));
    const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    pages.forEach((page) => { page.dataset.commandText = normalize(page.dataset.commandText); });
    let timer = null;
    let request = null;
    let nextId = 0;

    const visibleItems = () => $$('.rt-command-item', command).filter((el) => !el.hidden && !el.closest('[hidden]'));
    const setActive = (el) => {
        $$('.rt-command-item.is-active', command).forEach((a) => { a.classList.remove('is-active'); a.setAttribute('aria-selected', 'false'); });
        if (!el) {
            input.removeAttribute('aria-activedescendant');
            return;
        }
        el.id ||= `admin-command-${++nextId}`;
        el.classList.add('is-active');
        el.setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', el.id);
        el.scrollIntoView({ block: 'nearest' });
    };
    const showStatus = (text) => { status.textContent = text; status.hidden = !text; };
    const span = (className, text) => Object.assign(document.createElement('span'), { className, textContent: text });

    const renderRemote = (groups) => {
        remote.replaceChildren(...groups.flatMap((group) => [
            Object.assign(document.createElement('p'), { className: 'rt-command-group', textContent: group.label }),
            ...group.items.map((item) => {
                const link = Object.assign(document.createElement('a'), { className: 'rt-command-item', href: item.href });
                link.setAttribute('role', 'option');
                if (icons[item.icon]) link.append(icons[item.icon].content.cloneNode(true));
                link.append(span('rt-command-label', item.label), span('rt-command-hint', item.hint));
                return link;
            }),
        ]));
    };

    const search = () => {
        const term = input.value.trim();
        const query = normalize(term);
        let pageCount = 0;
        pages.forEach((page) => {
            page.hidden = query !== '' && !page.dataset.commandText.includes(query);
            if (!page.hidden) pageCount++;
        });
        pagesBox.hidden = pageCount === 0;
        clearTimeout(timer);
        request?.abort();

        const bare = term.replace(/^#/, '');
        if (bare.length < 2 && !/^\d+$/.test(bare)) {
            remote.replaceChildren();
            showStatus(pageCount ? '' : 'Nenhuma página com esse nome.');
            setActive(visibleItems()[0]);
            return;
        }
        if (!pageCount) showStatus('Buscando…');
        setActive(visibleItems()[0]);

        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const response = await fetch(`${command.dataset.commandUrl}?q=${encodeURIComponent(term)}`, {
                    headers: { Accept: 'application/json' }, signal: request.signal,
                });
                if (!response.ok) throw new Error(String(response.status));
                const { groups } = await response.json();
                renderRemote(groups);
                showStatus(pageCount || groups.length ? '' : `Nada encontrado para "${term}".`);
            } catch (error) {
                if (error.name === 'AbortError') return;
                remote.replaceChildren();
                showStatus('Não foi possível buscar agora. Tente de novo.');
            }
            const active = command.querySelector('.rt-command-item.is-active');
            if (!active || active.closest('[data-command-pages]')) setActive(visibleItems()[0]);
        }, 200);
    };

    input.addEventListener('input', search);
    input.addEventListener('keydown', (e) => {
        const items = visibleItems();
        const current = items.indexOf(command.querySelector('.rt-command-item.is-active'));
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const step = e.key === 'ArrowDown' ? 1 : -1;
            setActive(items[(current + step + items.length) % items.length]);
        } else if (e.key === 'Enter' && items[current]) {
            e.preventDefault();
            window.location.href = items[current].href;
        }
    });
    command.addEventListener('mousemove', (e) => {
        const item = e.target.closest('.rt-command-item');
        if (item && !item.classList.contains('is-active')) setActive(item);
    });
    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 'k') return;
        e.preventDefault();
        if (command.open) {
            command.close('cancel');
            return;
        }
        command.showModal();
        input.focus();
        input.select();
    });
    search();
}

// Aviso do topo do site (<x-site-notice>): fechar guarda a chave do aviso no cookie dismissed_notices (60 dias,
// só as 20 últimas), e o servidor deixa de mandar esse aviso. Editar o aviso muda a chave e ele volta a aparecer.
document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-notice-dismiss]');
    if (!button) return;
    const name = 'dismissed_notices';
    const current = document.cookie.split('; ').find((c) => c.startsWith(`${name}=`))?.slice(name.length + 1) ?? '';
    const keys = [...new Set([...decodeURIComponent(current).split(',').filter(Boolean), button.dataset.noticeDismiss])].slice(-20);
    document.cookie = `${name}=${encodeURIComponent(keys.join(','))}; path=/; max-age=${60 * 86400}; SameSite=Lax`;
    button.closest('[data-site-notice]')?.remove();
});

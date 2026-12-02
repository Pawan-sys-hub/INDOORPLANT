/* GreenNest storefront behaviour: toasts, AJAX cart & wishlist, live search, AI chatbot. */
(() => {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content;
    const CFG = window.GreenNest || {};

    const postJSON = async (url, body, opts = {}) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
            body: body instanceof FormData ? body : JSON.stringify(body || {}),
            ...opts,
        });
        let data = {};
        try { data = await res.json(); } catch (_) { /* non-JSON */ }
        if (res.status === 401 || res.status === 419) {
            window.location.href = CFG.loginUrl || '/login';
            throw new Error('Please log in');
        }
        if (!res.ok && res.status !== 429) {
            const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
            throw new Error(firstErr || data.message || 'Something went wrong. Please try again.');
        }
        return data;
    };
    window.gnPost = postJSON;

    /* ---------------- Toasts ---------------- */
    const toast = (message, type = 'success') => {
        const wrap = document.getElementById('toastWrap');
        if (!wrap) return;
        const el = document.createElement('div');
        el.className = `toast align-items-center border-0 text-bg-${type === 'error' ? 'danger' : 'success'} mb-2`;
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.innerHTML = `<div class="d-flex"><div class="toast-body fw-semibold"><i class="bi ${type === 'error' ? 'bi-exclamation-triangle' : 'bi-check-circle'} me-2"></i></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
        el.querySelector('.toast-body').append(document.createTextNode(message));
        wrap.appendChild(el);
        const t = bootstrap.Toast.getOrCreateInstance(el, { delay: 3500 });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        t.show();
    };
    window.gnToast = toast;

    const bump = (id, count) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.textContent = count;
        el.classList.toggle('d-none', !count);
        el.classList.remove('badge-pop'); void el.offsetWidth; el.classList.add('badge-pop');
    };

    /* ---------------- Add to cart (AJAX) ---------------- */
    document.addEventListener('submit', async (e) => {
        const form = e.target.closest('form.js-add-to-cart');
        if (!form || e.submitter?.name === 'buy_now') return;
        e.preventDefault();
        const btn = form.querySelector('[type=submit]');
        const html = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
        try {
            const data = await postJSON(form.action, new FormData(form));
            bump('cartCount', data.cart_count);
            toast(data.message, data.ok ? 'success' : 'error');
        } catch (err) {
            toast(err.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = html;
        }
    });

    /* ---------------- Wishlist toggle ---------------- */
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-wishlist');
        if (!btn) return;
        e.preventDefault();
        if (!CFG.loggedIn) { window.location.href = CFG.loginUrl; return; }
        try {
            const data = await postJSON(btn.dataset.url);
            document.querySelectorAll(`.js-wishlist[data-url="${btn.dataset.url}"]`).forEach(b => {
                b.querySelector('i').className = `bi ${data.added ? 'bi-heart-fill' : 'bi-heart'}`;
                b.setAttribute('aria-pressed', data.added);
                b.setAttribute('aria-label', data.added ? 'Remove from wishlist' : 'Add to wishlist');
            });
            bump('wishCount', data.count);
            toast(data.message);
            if (!data.added && btn.dataset.removeCard !== undefined) btn.closest('.product-col')?.remove();
        } catch (err) { toast(err.message, 'error'); }
    });

    /* ---------------- Live search ---------------- */
    const searchInput = document.getElementById('navSearch');
    const suggestBox = document.getElementById('searchSuggest');
    if (searchInput && suggestBox) {
        let timer, active = -1, ctrl;
        const hide = () => { suggestBox.classList.remove('show'); active = -1; searchInput.setAttribute('aria-expanded', 'false'); };
        searchInput.addEventListener('input', () => {
            clearTimeout(timer);
            const q = searchInput.value.trim();
            if (q.length < 2) return hide();
            timer = setTimeout(async () => {
                ctrl?.abort(); ctrl = new AbortController();
                try {
                    const res = await fetch(`${CFG.suggestUrl}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
                    const items = await res.json();
                    suggestBox.innerHTML = '';
                    items.forEach(it => {
                        const a = document.createElement('a');
                        a.href = it.url; a.setAttribute('role', 'option');
                        a.innerHTML = `<img alt="" loading="lazy"><span class="flex-grow-1"></span><strong class="text-success small"></strong>`;
                        a.querySelector('img').src = it.image;
                        a.querySelector('span').textContent = it.name;
                        a.querySelector('strong').textContent = it.price;
                        suggestBox.appendChild(a);
                    });
                    const all = document.createElement('a');
                    all.href = `${CFG.searchUrl}?q=${encodeURIComponent(q)}`;
                    all.className = 'justify-content-center small fw-semibold text-success border-top';
                    all.textContent = items.length ? `See all results for “${q}”` : `No quick matches — search “${q}”`;
                    suggestBox.appendChild(all);
                    suggestBox.classList.add('show');
                    searchInput.setAttribute('aria-expanded', 'true');
                    active = -1;
                } catch (_) { /* aborted */ }
            }, 220);
        });
        searchInput.addEventListener('keydown', (e) => {
            const links = [...suggestBox.querySelectorAll('a')];
            if (!suggestBox.classList.contains('show') || !links.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
                links.forEach((l, i) => l.classList.toggle('active', i === active));
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault(); links[active].click();
            } else if (e.key === 'Escape') { hide(); }
        });
        document.addEventListener('click', (e) => { if (!e.target.closest('.search-wrap')) hide(); });
    }

    /* ---------------- Back to top ---------------- */
    const topBtn = document.getElementById('backToTop');
    if (topBtn) {
        window.addEventListener('scroll', () => { topBtn.style.display = window.scrollY > 600 ? 'block' : 'none'; }, { passive: true });
        topBtn.addEventListener('click', () => window.scrollTo({ top: 0 }));
    }

    /* ---------------- Safe mini-markdown (for AI replies) ---------------- */
    const esc = (s) => s.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const inline = (s) => esc(s)
        .replace(/\[([^\]]+)\]\(((?:https?:\/\/|\/)[^\s)]+)\)/g, (_, t, u) => {
            const internal = u.startsWith('/') || u.startsWith(location.origin);
            return `<a href="${u}"${internal ? '' : ' target="_blank" rel="noopener"'}>${t}</a>`;
        })
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^*])\*([^*\n]+)\*/g, '$1<em>$2</em>');
    const md = (text) => {
        const blocks = String(text).trim().split(/\n{2,}/);
        return blocks.map(block => {
            const lines = block.split('\n');
            if (lines.every(l => /^\s*([-*•]|\d+\.)\s+/.test(l))) {
                return '<ul>' + lines.map(l => `<li>${inline(l.replace(/^\s*([-*•]|\d+\.)\s+/, ''))}</li>`).join('') + '</ul>';
            }
            // mixed block: paragraph lines followed by list lines
            let html = '', list = [];
            const flush = () => { if (list.length) { html += '<ul>' + list.map(i => `<li>${inline(i)}</li>`).join('') + '</ul>'; list = []; } };
            lines.forEach(l => {
                const m = l.match(/^\s*(?:[-*•]|\d+\.)\s+(.*)$/);
                if (m) list.push(m[1]); else { flush(); html += `<p>${inline(l.replace(/^#+\s*/, ''))}</p>`; }
            });
            flush();
            return html;
        }).join('');
    };
    window.gnMarkdown = md;

    /* ---------------- AI Chatbot ("Leafy") ---------------- */
    const panel = document.getElementById('chatPanel');
    const fab = document.getElementById('chatFab');
    if (!panel || !fab) return;

    const body = document.getElementById('chatBody');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    const teaser = document.getElementById('chatTeaser');
    const STORE_KEY = 'gn-chat-v1';
    let history = [];
    let busy = false;

    try { history = JSON.parse(sessionStorage.getItem(STORE_KEY) || '[]'); } catch (_) { history = []; }
    const save = () => sessionStorage.setItem(STORE_KEY, JSON.stringify(history.slice(-20)));

    const scroll = () => { body.scrollTop = body.scrollHeight; };

    const addMsg = (role, text, extra = {}) => {
        const el = document.createElement('div');
        el.className = `msg ${role === 'user' ? 'user' : 'bot'}${extra.error ? ' error' : ''}`;
        if (role === 'user') el.textContent = text; else el.innerHTML = md(text);
        body.appendChild(el);
        if (extra.products?.length) {
            const row = document.createElement('div');
            row.className = 'chat-products';
            extra.products.forEach(p => {
                const a = document.createElement('a');
                a.className = 'chat-product'; a.href = p.url;
                a.innerHTML = `<img alt="" loading="lazy"><div class="p"><div class="fw-semibold text-truncate"></div><div class="text-success fw-bold"></div></div>`;
                a.querySelector('img').src = p.image;
                a.querySelector('.fw-semibold').textContent = p.name;
                a.querySelector('.text-success').textContent = p.price + (p.in_stock ? '' : ' · sold out');
                row.appendChild(a);
            });
            body.appendChild(row);
        }
        if (extra.source && role !== 'user') {
            const tag = document.createElement('div');
            tag.className = 'source-tag';
            tag.textContent = extra.source === 'llm' ? '✨ AI-generated · may make mistakes' : '';
            if (tag.textContent) body.appendChild(tag);
        }
        scroll();
        return el;
    };

    const addChips = (chips) => {
        const wrap = document.createElement('div');
        wrap.className = 'chat-chips';
        chips.forEach(c => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'chat-chip'; b.textContent = c;
            b.addEventListener('click', () => { wrap.remove(); send(c); });
            wrap.appendChild(b);
        });
        body.appendChild(wrap);
        scroll();
    };

    const greet = () => {
        body.innerHTML = '';
        addMsg('bot', CFG.chatGreeting || "Namaste! 🌿 I'm **Leafy**, your plant assistant. Ask me anything about plants, care, or your orders.");
        addChips(CFG.chatChips || ['Easy plant for a dark room', 'Why are my leaves yellow?', 'Pet-safe plants', 'Where is my order?']);
    };

    const restore = () => {
        if (!history.length) return greet();
        body.innerHTML = '';
        history.forEach(h => addMsg(h.role, h.content, { products: h.products }));
    };

    const open = () => {
        panel.classList.add('open');
        fab.setAttribute('aria-expanded', 'true');
        fab.querySelector('i').className = 'bi bi-x-lg';
        teaser?.remove();
        sessionStorage.setItem('gn-chat-seen', '1');
        if (!body.childElementCount) restore();
        setTimeout(() => input.focus(), 50);
    };
    const close = () => {
        panel.classList.remove('open');
        fab.setAttribute('aria-expanded', 'false');
        fab.querySelector('i').className = 'bi bi-chat-dots-fill';
    };

    fab.addEventListener('click', () => panel.classList.contains('open') ? close() : open());
    document.getElementById('chatClose')?.addEventListener('click', close);
    document.getElementById('chatReset')?.addEventListener('click', () => { history = []; save(); greet(); input.focus(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && panel.classList.contains('open')) close(); });

    // Teaser bubble once per session
    if (teaser && !sessionStorage.getItem('gn-chat-seen')) {
        setTimeout(() => teaser.classList.remove('d-none'), 4000);
        teaser.addEventListener('click', open);
    }

    // Any element with data-ask="question" opens the chat and asks it
    document.addEventListener('click', (e) => {
        const t = e.target.closest('[data-ask]');
        if (!t) return;
        e.preventDefault();
        open();
        send(t.dataset.ask);
    });

    const send = async (text) => {
        text = (text || '').trim();
        if (!text || busy) return;
        busy = true;
        body.querySelectorAll('.chat-chips').forEach(c => c.remove());
        addMsg('user', text);
        const priorHistory = history.map(({ role, content }) => ({ role, content }));
        history.push({ role: 'user', content: text });
        save();

        const typing = document.createElement('div');
        typing.className = 'msg bot typing';
        typing.setAttribute('aria-label', 'Leafy is typing');
        typing.innerHTML = '<span></span><span></span><span></span>';
        body.appendChild(typing); scroll();

        try {
            const data = await postJSON(CFG.chatUrl, { message: text, history: priorHistory.slice(-10), product: CFG.chatProduct || null });
            typing.remove();
            addMsg('bot', data.reply, { products: data.products, source: data.source });
            history.push({ role: 'assistant', content: data.reply, products: data.products });
            save();
        } catch (err) {
            typing.remove();
            addMsg('bot', err.message, { error: true });
            history.pop(); save();
        } finally {
            busy = false;
            input.focus();
        }
    };

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const v = input.value;
        input.value = '';
        input.style.height = 'auto';
        send(v);
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
    });
    input.addEventListener('input', () => { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 110) + 'px'; });
})();

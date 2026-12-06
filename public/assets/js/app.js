/* Muntada front-end behaviour: dropdowns, editor, mentions, reactions, drafts. */

(function () {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    // Inline line icons, kept in sync with the server-side icon set.
    const ICONS = {
        paperclip:
            '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" ' +
            'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M19.6 11.8l-8.3 8.3a4.5 4.5 0 01-6.4-6.4l8.3-8.3a3 3 0 014.3 4.3l-8.3 8.3a1.5 1.5 0 01-2.1-2.1l7.6-7.6"/></svg>',
        check:
            '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" ' +
            'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            '<path d="M4.8 12.6l4.9 4.9L19.6 6.6"/></svg>',
    };

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, (ch) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[ch]));
    }

    function post(url, data, asJson) {
        const options = {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
        };
        if (asJson) {
            options.headers['Content-Type'] = 'application/json';
            options.headers['Accept'] = 'application/json';
            options.body = JSON.stringify(data || {});
        } else {
            const form = new FormData();
            Object.entries(data || {}).forEach(([key, value]) => form.append(key, value));
            options.body = form;
        }
        return fetch(url, options).then((response) => {
            if (!response.ok) throw new Error('Request failed: ' + response.status);
            return response.headers.get('Content-Type')?.includes('json') ? response.json() : response.text();
        });
    }

    /* ---------- Dropdowns ---------- */

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-dropdown-toggle]');
        document.querySelectorAll('.dropdown.is-open').forEach((open) => {
            if (!toggle || !open.contains(toggle)) open.classList.remove('is-open');
        });
        if (toggle) {
            const dropdown = toggle.closest('.dropdown');
            dropdown.classList.toggle('is-open');
        }
    });

    /* ---------- Theme ---------- */

    window.setTheme = function (theme) {
        document.documentElement.setAttribute('data-theme', theme);
        post('/json/preferences/theme', { theme }, true).catch(() => {});
        document.cookie = 'theme=' + theme + ';path=/;max-age=31536000;SameSite=Lax';
    };

    /* ---------- Editor ---------- */

    function wrapSelection(textarea, before, after, placeholder) {
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selected = textarea.value.substring(start, end) || placeholder || '';
        textarea.setRangeText(before + selected + after, start, end, 'select');
        textarea.focus();
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-editor-action]');
        if (!button) return;
        const editor = button.closest('.editor');
        const textarea = editor.querySelector('textarea');
        const action = button.dataset.editorAction;
        const actions = {
            bold: () => wrapSelection(textarea, '[b]', '[/b]', 'bold text'),
            italic: () => wrapSelection(textarea, '[i]', '[/i]', 'italic text'),
            underline: () => wrapSelection(textarea, '[u]', '[/u]', 'underlined text'),
            strike: () => wrapSelection(textarea, '[s]', '[/s]', 'struck text'),
            quote: () => wrapSelection(textarea, '[quote]', '[/quote]\n', 'quoted text'),
            code: () => wrapSelection(textarea, '[code]', '[/code]\n', 'code'),
            spoiler: () => wrapSelection(textarea, '[spoiler]', '[/spoiler]\n', 'hidden text'),
            list: () => wrapSelection(textarea, '[list]\n[*]', '\n[/list]\n', 'item'),
            link: () => {
                const url = prompt('Link URL:');
                if (url) wrapSelection(textarea, '[url=' + url + ']', '[/url]', 'link text');
            },
            image: () => {
                const url = prompt('Image URL:');
                if (url) wrapSelection(textarea, '[img]', '[/img]', url);
            },
        };
        if (actions[action]) {
            event.preventDefault();
            actions[action]();
        }
        if (action === 'preview') {
            event.preventDefault();
            const preview = editor.querySelector('.editor-preview');
            if (preview.classList.toggle('is-open')) {
                post('/json/preview', { message: textarea.value }, true)
                    .then((result) => { preview.innerHTML = result.html; })
                    .catch(() => { preview.innerHTML = '<em>Preview unavailable.</em>'; });
            }
        }
    });

    /* ---------- Attachments ---------- */

    document.querySelectorAll('[data-attachment-upload]').forEach((zone) => {
        const input = zone.querySelector('input[type="file"]');
        const list = zone.querySelector('.attachmentList');
        const textarea = document.getElementById(zone.dataset.editorFor);
        const hashInput = document.querySelector('input[name="temp_hash"]');
        if (!hashInput.value) hashInput.value = Math.random().toString(36).slice(2, 12) + Date.now().toString(36);

        input.addEventListener('change', () => {
            Array.from(input.files).forEach((file) => {
                const form = new FormData();
                form.append('file', file);
                form.append('temp_hash', hashInput.value);
                fetch('/attachments', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: form,
                })
                    .then((r) => r.json().then((data) => ({ ok: r.ok, data })))
                    .then(({ ok, data }) => {
                        if (!ok) {
                            alert(data.message || 'Upload failed.');
                            return;
                        }
                        const row = document.createElement('div');
                        row.className = 'attachRow';
                        row.innerHTML = '<span class="attachRow-name">' + ICONS.paperclip + ' ' + escapeHtml(data.filename) + '</span>';
                        const insert = document.createElement('button');
                        insert.type = 'button';
                        insert.className = 'button button--small';
                        insert.textContent = 'Insert';
                        insert.addEventListener('click', () => {
                            const start = textarea.selectionStart;
                            textarea.setRangeText('[attach]' + data.id + '[/attach]\n', start, start, 'end');
                            textarea.focus();
                        });
                        row.appendChild(insert);
                        list.appendChild(row);
                    })
                    .catch(() => alert('Upload failed.'));
            });
            input.value = '';
        });
    });

    /* ---------- Mentions ---------- */

    document.querySelectorAll('textarea[data-mention]').forEach((textarea) => {
        const dropdown = document.createElement('div');
        dropdown.className = 'mentionDropdown';
        document.body.appendChild(dropdown);
        let activeIndex = -1;
        let items = [];

        function close() {
            dropdown.classList.remove('is-open');
            items = [];
            activeIndex = -1;
        }

        function currentQuery() {
            const uptoCursor = textarea.value.substring(0, textarea.selectionStart);
            const match = uptoCursor.match(/@([A-Za-z0-9_]{1,30})$/);
            return match ? match[1] : null;
        }

        textarea.addEventListener('input', () => {
            const query = currentQuery();
            if (query === null) { close(); return; }
            fetch('/json/mention-suggest?q=' + encodeURIComponent(query), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => r.json())
                .then((users) => {
                    if (!users.length) { close(); return; }
                    items = users;
                    dropdown.innerHTML = '';
                    users.forEach((user, index) => {
                        const option = document.createElement('button');
                        option.type = 'button';
                        option.innerHTML = '<img src="' + user.avatar + '" alt=""> ' + user.username;
                        option.addEventListener('click', () => pick(user));
                        dropdown.appendChild(option);
                    });
                    const rect = textarea.getBoundingClientRect();
                    dropdown.style.left = rect.left + window.scrollX + 'px';
                    dropdown.style.top = rect.bottom + window.scrollY + 4 + 'px';
                    dropdown.classList.add('is-open');
                    activeIndex = 0;
                    dropdown.children[0]?.classList.add('is-active');
                });
        });

        function pick(user) {
            const uptoCursor = textarea.value.substring(0, textarea.selectionStart);
            const replaced = uptoCursor.replace(/@([A-Za-z0-9_]{1,30})$/, '@' + user.username + ' ');
            textarea.value = replaced + textarea.value.substring(textarea.selectionStart);
            textarea.focus();
            close();
        }

        textarea.addEventListener('keydown', (event) => {
            if (!dropdown.classList.contains('is-open')) return;
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                dropdown.children[activeIndex]?.classList.remove('is-active');
                activeIndex = (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                dropdown.children[activeIndex]?.classList.add('is-active');
            } else if (event.key === 'Enter' || event.key === 'Tab') {
                if (items[activeIndex]) {
                    event.preventDefault();
                    pick(items[activeIndex]);
                }
            } else if (event.key === 'Escape') {
                close();
            }
        });

        document.addEventListener('click', (event) => {
            if (!dropdown.contains(event.target) && event.target !== textarea) close();
        });
    });

    /* ---------- Reactions ---------- */

    document.querySelectorAll('[data-reaction-menu]').forEach((wrap) => {
        const toggle = wrap.querySelector('[data-reaction-toggle]');
        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            wrap.querySelector('.reactionMenu').classList.toggle('is-open');
        });
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-react-url]');
        if (!button) return;
        event.preventDefault();
        post(button.dataset.reactUrl, { reaction_id: button.dataset.reactionId }, true)
            .then(() => location.reload())
            .catch(() => {});
    });

    /* ---------- Quote / multi-quote ---------- */

    const QUOTE_KEY = 'muntada:quotes';

    function storedQuotes() {
        try {
            return JSON.parse(localStorage.getItem(QUOTE_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function paintQuoteState() {
        const quotes = storedQuotes();
        const ids = quotes.map((q) => String(q.id));
        document.querySelectorAll('[data-insert-quotes] .quoteCount').forEach((el) => {
            el.textContent = quotes.length;
        });
        document.querySelectorAll('[data-insert-quotes]').forEach((el) => {
            el.disabled = quotes.length === 0;
            el.setAttribute('aria-disabled', quotes.length === 0 ? 'true' : 'false');
        });
        document.querySelectorAll('[data-quote-url]').forEach((button) => {
            const on = ids.includes(String(button.dataset.quoteId));
            button.classList.toggle('is-quoted', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
            const label = button.querySelector('[data-quote-label]');
            if (label) label.textContent = on ? 'Quoted' : '+ Quote';
            button.title = on ? 'Remove this quote' : 'Quote this post';
        });
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-quote-url]');
        if (!button) return;
        event.preventDefault();
        if (button.dataset.busy === '1') return;
        button.dataset.busy = '1';

        const id = String(button.dataset.quoteId || '');
        let quotes = storedQuotes();
        const existing = quotes.findIndex((q) => String(q.id) === id);
        if (existing !== -1) {
            quotes.splice(existing, 1);
            localStorage.setItem(QUOTE_KEY, JSON.stringify(quotes));
            paintQuoteState();
            delete button.dataset.busy;
            return;
        }

        fetch(button.dataset.quoteUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((r) => r.json())
            .then((data) => {
                quotes = storedQuotes().filter((q) => String(q.id) !== String(data.id));
                quotes.push({ id: data.id, username: data.username, quote: data.quote });
                localStorage.setItem(QUOTE_KEY, JSON.stringify(quotes));
                paintQuoteState();
            })
            .catch(() => {})
            .finally(() => { delete button.dataset.busy; });
    });

    document.addEventListener('click', (event) => {
        const insert = event.target.closest('[data-insert-quotes]');
        if (!insert) return;
        const replyBox = document.querySelector('#quickReply');
        const quotes = storedQuotes();
        if (!replyBox || !quotes.length) return;
        const block = quotes.map((q) => q.quote).join('\n');
        const at = replyBox.selectionStart || replyBox.value.length;
        replyBox.setRangeText((replyBox.value && at === replyBox.value.length ? '\n' : '') + block, at, at, 'end');
        replyBox.dispatchEvent(new Event('input', { bubbles: true }));
        localStorage.removeItem(QUOTE_KEY);
        paintQuoteState();
        replyBox.focus({ preventScroll: true });
        replyBox.scrollIntoView({ block: 'center', behavior: 'smooth' });
    });

    paintQuoteState();

    /* ---------- Recipient chips ---------- */

    (function recipientChips() {
        const field = document.querySelector('[data-recipient-field]');
        if (!field) return;
        const input = field.querySelector('[data-chip-input]');
        const list = field.querySelector('[data-chip-list]');
        const menu = field.querySelector('[data-chip-menu]');
        const hidden = document.querySelector('[data-chip-value]');
        const status = document.querySelector('[data-chip-status]');
        const form = field.closest('form');
        const defaultHint = status ? status.textContent : '';
        let timer = null;
        let active = -1;

        const single = field.hasAttribute('data-chip-single');
        const chips = () => Array.from(list.querySelectorAll('[data-chip]'));
        const usernames = () => chips().filter((c) => !c.classList.contains('is-unknown')).map((c) => c.dataset.username);

        function sync() {
            if (hidden) hidden.value = usernames().join(', ');
            const unknown = chips().filter((c) => c.classList.contains('is-unknown')).length;
            if (status) {
                status.textContent = unknown
                    ? 'No member called ' + chips().filter((c) => c.classList.contains('is-unknown')).map((c) => c.dataset.username).join(', ') + '. Remove it to continue.'
                    : defaultHint;
                status.classList.toggle('is-error', unknown > 0);
            }
        }

        function addChip(username, avatar, unknown) {
            const name = username.trim();
            if (!name) return;
            if (single) chips().forEach((c) => c.remove());
            if (chips().some((c) => c.dataset.username.toLowerCase() === name.toLowerCase())) {
                input.value = '';
                return;
            }
            const chip = document.createElement('span');
            chip.className = 'recipientChip' + (unknown ? ' is-unknown' : '');
            chip.dataset.chip = '';
            chip.dataset.username = name;
            if (avatar) {
                const img = document.createElement('img');
                img.src = avatar;
                img.alt = '';
                img.className = 'recipientChip-avatar';
                chip.appendChild(img);
            }
            const label = document.createElement('span');
            label.className = 'recipientChip-name';
            label.textContent = name;
            chip.appendChild(label);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'recipientChip-remove';
            remove.dataset.chipRemove = '';
            remove.setAttribute('aria-label', 'Remove ' + name);
            remove.innerHTML = '&times;';
            chip.appendChild(remove);
            list.insertBefore(chip, input);
            input.value = '';
            closeMenu();
            sync();
        }

        function closeMenu() {
            menu.hidden = true;
            menu.innerHTML = '';
            active = -1;
        }

        function paintMenu(results) {
            menu.innerHTML = '';
            active = -1;
            if (!results.length) {
                menu.innerHTML = '<div class="chipMenu-empty">No member matches that name.</div>';
                menu.hidden = false;
                return;
            }
            results.forEach((r, i) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'chipMenuItem';
                item.dataset.index = i;
                item.dataset.username = r.username;
                item.dataset.avatar = r.avatar || '';
                item.innerHTML = '<img src="' + r.avatar + '" alt="" class="recipientChip-avatar"><span>' + r.username + '</span>';
                menu.appendChild(item);
            });
            menu.hidden = false;
        }

        input.addEventListener('input', () => {
            const term = input.value.trim();
            clearTimeout(timer);
            if (term.length < 2) { closeMenu(); return; }
            timer = setTimeout(() => {
                fetch(field.dataset.lookupUrl + '?q=' + encodeURIComponent(term), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then((r) => r.json())
                    .then((data) => {
                        if (input.value.trim() !== term) return;
                        paintMenu(data.results || []);
                    })
                    .catch(closeMenu);
            }, 220);
        });

        input.addEventListener('keydown', (event) => {
            const items = Array.from(menu.querySelectorAll('.chipMenuItem'));
            if (event.key === 'ArrowDown' && items.length) {
                event.preventDefault();
                active = Math.min(active + 1, items.length - 1);
                items.forEach((el, i) => el.classList.toggle('is-active', i === active));
                return;
            }
            if (event.key === 'ArrowUp' && items.length) {
                event.preventDefault();
                active = Math.max(active - 1, 0);
                items.forEach((el, i) => el.classList.toggle('is-active', i === active));
                return;
            }
            if (event.key === 'Enter' || event.key === ',' || event.key === 'Tab') {
                if (active >= 0 && items[active]) {
                    event.preventDefault();
                    addChip(items[active].dataset.username, items[active].dataset.avatar);
                    return;
                }
                if (event.key === 'Enter' && input.value.trim()) {
                    event.preventDefault();
                    resolveTyped();
                }
                return;
            }
            if (event.key === 'Backspace' && !input.value) {
                const last = chips().pop();
                if (last) last.remove();
                sync();
            }
        });

        function resolveTyped() {
            const term = input.value.trim();
            if (!term) return;
            if (chips().some((c) => c.dataset.username.toLowerCase() === term.toLowerCase())) {
                input.value = '';
                return;
            }
            fetch(field.dataset.lookupUrl + '?q=' + encodeURIComponent(term), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => r.json())
                .then((data) => {
                    const exact = (data.results || []).find((r) => r.username.toLowerCase() === term.toLowerCase());
                    if (exact) addChip(exact.username, exact.avatar, false);
                    else addChip(term, null, true);
                })
                .catch(() => addChip(term, null, true));
        }

        menu.addEventListener('click', (event) => {
            const item = event.target.closest('.chipMenuItem');
            if (item) addChip(item.dataset.username, item.dataset.avatar, false);
        });

        field.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-chip-remove]');
            if (remove) {
                remove.closest('[data-chip]').remove();
                sync();
                input.focus();
            } else if (event.target === field || event.target === list) {
                input.focus();
            }
        });

        document.addEventListener('click', (event) => {
            if (!field.contains(event.target)) closeMenu();
        });

        if (form) {
            form.addEventListener('submit', (event) => {
                if (!field.hasAttribute('data-chip-required')) {
                    if (input.value.trim()) resolveTyped();
                    return;
                }
                if (input.value.trim()) resolveTyped();
                if (!usernames().length || chips().some((c) => c.classList.contains('is-unknown'))) {
                    event.preventDefault();
                    if (status) {
                        status.classList.add('is-error');
                        status.textContent = usernames().length
                            ? 'Remove the name that does not match a member before sending.'
                            : 'Add at least one recipient.';
                    }
                    input.focus();
                }
            });
        }

        sync();
    })();

    /* ---------- Inline moderation ---------- */

    (function inlineModeration() {
        const bar = document.querySelector('[data-inline-bar]');
        if (!bar) return;
        const boxes = () => Array.from(document.querySelectorAll('[data-inline-select]'));
        const selected = () => boxes().filter((box) => box.checked);
        const selectAll = document.querySelector('[data-inline-select-all]');

        function paint() {
            const picked = selected();
            const n = picked.length;
            bar.hidden = n === 0;
            bar.querySelectorAll('[data-inline-count]').forEach((el) => { el.textContent = n; });
            boxes().forEach((box) => {
                const row = box.closest('.postRow');
                if (row) row.classList.toggle('is-selected', box.checked);
            });
            if (selectAll) {
                selectAll.checked = n > 0 && n === boxes().length;
                selectAll.indeterminate = n > 0 && n < boxes().length;
            }
        }

        function submit(action) {
            const ids = selected().map((box) => box.value);
            if (!ids.length) return;
            if (action === 'delete') {
                const question = ids.length === 1 ? 'Delete this post?' : 'Delete ' + ids.length + ' posts?';
                if (!window.confirm(question)) return;
            }
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = bar.dataset.inlineUrl;
            form.style.display = 'none';
            const token = document.querySelector('meta[name="csrf-token"]');
            const add = (name, value) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };
            add('_token', token ? token.content : '');
            add('action', action);
            ids.forEach((id) => add('posts[]', id));
            document.body.appendChild(form);
            boxes().forEach((box) => { box.checked = false; });
            paint();
            form.submit();
        }

        document.addEventListener('change', (event) => {
            if (event.target.matches('[data-inline-select-all]')) {
                boxes().forEach((box) => { box.checked = event.target.checked; });
                paint();
                return;
            }
            if (event.target.matches('[data-inline-select]')) paint();
        });

        document.addEventListener('click', (event) => {
            if (event.target.closest('[data-inline-clear]')) {
                boxes().forEach((box) => { box.checked = false; });
                paint();
                return;
            }
            const action = event.target.closest('[data-inline-action]');
            if (action) submit(action.dataset.inlineAction);
        });

        paint();
    })();

    /* ---------- Drafts ---------- */

    document.querySelectorAll('textarea[data-draft-type]').forEach((textarea) => {
        const status = document.querySelector('[data-draft-status]');
        let timer = null;
        textarea.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                const titleInput = document.querySelector('input[name="title"]');
                post('/json/draft', {
                    type: textarea.dataset.draftType,
                    key: textarea.dataset.draftKey,
                    title: titleInput ? titleInput.value : null,
                    message: textarea.value,
                }, true)
                    .then((result) => {
                        if (status && result.saved) status.textContent = 'Draft saved at ' + result.time;
                    })
                    .catch(() => {});
            }, 2500);
        });
    });

    /* ---------- Alerts bell ---------- */

    const bell = document.querySelector('[data-alerts-bell]');
    if (bell) {
        setInterval(() => {
            fetch('/json/alerts-count', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => r.json())
                .then((data) => {
                    let badge = bell.querySelector('.badge');
                    if (data.count > 0) {
                        if (!badge) {
                            badge = document.createElement('span');
                            badge.className = 'badge';
                            bell.appendChild(badge);
                        }
                        badge.textContent = data.count;
                    } else if (badge) {
                        badge.remove();
                    }
                })
                .catch(() => {});
        }, 30000);
    }
})();

/* ---------- Profile wall comments ----------
   Long walls keep the last comments folded until the reader asks for them. */
(function () {
    if (typeof document === 'undefined') return;

    document.addEventListener('click', function (e) {
        var button = e.target.closest('[data-show-comments]');
        if (!button) return;
        var wall = button.closest('.memberRow-main');
        if (!wall) return;
        wall.querySelectorAll('.profileComment[hidden]').forEach(function (el) { el.hidden = false; });
        wall.querySelectorAll('[data-show-comments]').forEach(function (el) { el.remove(); });
    });
})();

/* ---------- Member card ----------
   Hovering a link to a member shows a small summary fetched once per member. */
(function () {
    if (typeof document === 'undefined') return;

    var cache = {};
    var card = null;
    var showTimer = null;
    var hideTimer = null;
    var anchorEl = null;

    function build() {
        if (card) return card;
        card = document.createElement('div');
        card.className = 'memberCard';
        card.setAttribute('role', 'dialog');
        card.addEventListener('mouseenter', function () { clearTimeout(hideTimer); });
        card.addEventListener('mouseleave', scheduleHide);
        document.body.appendChild(card);
        return card;
    }

    function place(el) {
        var r = el.getBoundingClientRect();
        if (!r.width && !r.height) return false;
        var top = r.bottom + window.scrollY + 8;
        var left = r.left + window.scrollX;
        var width = 264;
        if (left + width > document.documentElement.clientWidth - 12) {
            left = Math.max(12, document.documentElement.clientWidth - width - 12);
        }
        card.style.top = top + 'px';
        card.style.left = left + 'px';
        return true;
    }

    function render(data) {
        var html = '<a class="memberCard-head" href="' + data.url + '">' +
            '<img src="' + data.avatar + '" alt="" class="avatar">' +
            '<span><span class="memberCard-name">' + data.username + '</span>' +
            '<span class="memberCard-title">' + (data.title || 'Member') + '</span></span></a>' +
            '<div class="memberCard-stats">' +
            '<span><strong>' + data.messages + '</strong>Messages</span>' +
            '<span><strong>' + data.score + '</strong>Score</span>' +
            '<span><strong>' + data.joined + '</strong>Joined</span></div>' +
            '<div class="memberCard-foot">' +
            (data.online ? '<span class="memberCard-online">Online now</span>' :
                (data.last_seen ? '<span>Last seen ' + data.last_seen + '</span>' : '<span>Not recently active</span>')) +
            '<a href="' + data.url + '">View profile</a></div>';
        card.innerHTML = html;
    }

    function load(el, id) {
        if (!place(el)) { anchorEl = null; return; }
        if (cache[id]) { render(cache[id]); card.classList.add('is-open'); return; }
        fetch('/members/' + id + '/card', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data) return;
                cache[id] = data;
                if (anchorEl !== el) return;
                if (!place(el)) { anchorEl = null; return; }
                render(data);
                card.classList.add('is-open');
            })
            .catch(function () {});
    }

    function scheduleHide() {
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { if (card) card.classList.remove('is-open'); }, 200);
    }

    function maybeShow(link, delay) {
        if (!link || (card && card.contains(link))) return;
        var m = link.getAttribute('href').match(/\/members\/(\d+)(?:[/?#]|$)/);
        if (!m) return;
        if (anchorEl === link) { clearTimeout(hideTimer); return; }
        clearTimeout(showTimer);
        clearTimeout(hideTimer);
        anchorEl = link;
        build();
        showTimer = setTimeout(function () { load(link, m[1]); }, delay);
    }

    document.addEventListener('mouseover', function (e) {
        maybeShow(e.target.closest && e.target.closest('a[href]'), 260);
    });

    document.addEventListener('mouseout', function (e) {
        if (e.target === anchorEl) scheduleHide();
    });

    /* Keyboard: focusing a member link opens the same card. */
    document.addEventListener('focusin', function (e) {
        maybeShow(e.target.closest && e.target.closest('a[href]'), 0);
    });

    document.addEventListener('focusout', function (e) {
        if (e.target === anchorEl) scheduleHide();
    });

    /* Touch screens have no hover: the first tap opens the card, a second tap follows the link. */
    var touchOnly = window.matchMedia && window.matchMedia('(hover: none)').matches;

    document.addEventListener('click', function (e) {
        if (!touchOnly) return;
        var link = e.target.closest && e.target.closest('a[href]');
        if (!link) { scheduleHide(); return; }
        if (card && card.contains(link)) return;
        var m = link.getAttribute('href').match(/\/members\/(\d+)(?:[/?#]|$)/);
        if (!m) { scheduleHide(); return; }
        if (anchorEl === link && card && card.classList.contains('is-open')) return;
        e.preventDefault();
        anchorEl = link;
        build();
        load(link, m[1]);
    });
})();

// Keep the original name-to-channel map available before the settings panel opens.
var channelList;

(() => {
    const byId = id => document.getElementById(id);
    const panel = byId('offcanvasRight');
    const form = byId('channel-editor');
    const list = byId('sortable');
    const template = byId('channel-row');
    const add = byId('add');
    const save = panel.querySelector('.save-settings');
    const body = panel.querySelector('.offcanvas-body');
    const pendingNote = byId('settings-pending');
    const error = byId('settings-error');
    const autoplay = byId('autoplay');
    const type = form.elements.type;
    const size = form.elements.channelSize;
    const choices = panel.querySelector('.settings-groups');

    function readData(id) {
        const data = byId(id);
        data.remove();
        return JSON.parse(data.textContent);
    }
    const catalog = readData('channel-catalog');
    const layout = {
        type: type.value, limit: Number(size.value), autoplay: Number(autoplay.checked),
        custom: form.dataset.custom === '1', channels: readData('channel-data')
    };

    function updateChannelList() {
        channelList = Object.fromEntries(layout.channels.slice(0, layout.limit)
            .map(({ name, ...source }) => [name, source]));
        for (const footer of document.querySelectorAll('[data-footer]')) {
            footer.hidden = layout.custom || footer.dataset.footer !== layout.type;
        }
    }
    updateChannelList();

    // Keep preset URLs short and retain language, path and other unrelated options.
    function layoutURL({ type, limit, autoplay, custom, channels }) {
        const url = new URL(location.href);
        const params = url.searchParams;
        for (const key of new Set(params.keys())) {
            if (/^(cn|su|cu|ci)(\[|$)/.test(key)) params.delete(key);
        }
        params.delete('channel');
        params.set('type', type);
        params.set('channelSize', limit);
        params.set('autoplay', autoplay);
        if (custom) {
            for (const channel of channels) {
                params.append('cn[]', channel.name);
                params.append('su[]', channel.m3u8 || '');
                params.append('cu[]', channel.username || '');
                params.append('ci[]', channel.channelId || '');
            }
        }
        return url;
    }

    // Native iframe lazy loading can still prefetch several screens of video.
    const pending = document.querySelectorAll('.deferred-player');
    const observer = 'IntersectionObserver' in window && new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            observer.unobserve(entry.target);
            const template = entry.target.querySelector('.deferred-player');
            if (template) template.replaceWith(template.content);
        }
    }, { rootMargin: '120px 0px' });
    for (const template of pending) {
        if (observer) observer.observe(template.parentElement);
        else template.replaceWith(template.content);
    }

    function channelRow(channel = {}) {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('[name="cn[]"]').value = channel.name || '';
        row.querySelector('[name="su[]"]').value = channel.m3u8 || '';
        row.querySelector('[name="cu[]"]').value = channel.username || '';
        row.querySelector('[name="ci[]"]').value = channel.channelId || '';
        return row;
    }

    const applyLayout = setupChannelPicker(layout, catalog, observer, changed => {
        updateChannelList();
        history.replaceState(history.state, '', layoutURL(layout));
        // Quick assignments update only their corresponding rows in an open draft.
        if (!list.childElementCount || type.value !== layout.type) return;
        for (const index of changed) {
            const row = channelRow(layout.channels[index]);
            if (list.children[index]) list.children[index].replaceWith(row);
            else list.appendChild(row);
        }
    });

    function readRows() {
        return Array.from(list.children, row => ({
            name: row.querySelector('[name="cn[]"]').value.trim(),
            m3u8: row.querySelector('[name="su[]"]').value.trim(),
            username: row.querySelector('[name="cu[]"]').value.trim(),
            channelId: row.querySelector('[name="ci[]"]').value.trim()
        }));
    }

    // Only edited categories have drafts. A pristine preset follows the chosen size.
    const drafts = new Map();
    let saving = null;
    let resumeDraft = false;
    let manual = false;
    function markOverflow() {
        list.querySelector('.outside-grid')?.classList.remove('outside-grid');
        const outside = list.children[Number(size.value)];
        if (outside) {
            outside.dataset.outside = list.dataset.outside;
            outside.classList.add('outside-grid');
        }
    }
    function edited() {
        manual = true;
        pendingNote.hidden = false;
        error.hidden = true;
        markOverflow();
    }
    function showRows() {
        const limit = Number(size.value);
        const preset = Object.entries(catalog[type.value]).map(([name, source]) => ({ name, ...source }));
        const draft = drafts.get(type.value);
        manual = Boolean(draft);
        const rows = draft ? draft.rows : preset.slice(0, limit);
        if (draft && limit > draft.limit && rows.length < limit) {
            const existing = new Set(rows.map(row => row.name));
            rows.push(...preset.filter(row => !existing.has(row.name)).slice(0, limit - rows.length));
        }
        list.replaceChildren(...rows.map(channelRow));
        markOverflow();
        for (const button of choices.querySelectorAll('button')) {
            const active = button.dataset.type ? button.dataset.type === type.value : button.dataset.size === size.value;
            button.setAttribute('aria-pressed', String(active));
        }
    }

    panel.addEventListener('show.bs.offcanvas', () => {
        if (resumeDraft) {
            resumeDraft = false;
            if (layout.custom) {
                drafts.set(layout.type, { rows: layout.channels.slice(), limit: layout.limit });
                if (type.value === layout.type) manual = true;
            }
            markOverflow();
            return;
        }
        drafts.clear();
        if (layout.custom) drafts.set(layout.type, { rows: layout.channels.slice(), limit: layout.limit });
        type.value = layout.type;
        size.value = layout.limit;
        autoplay.checked = Boolean(layout.autoplay);
        pendingNote.hidden = error.hidden = true;
        body.scrollTop = 0;
        showRows();
    });
    byId('open-picker').addEventListener('click', () => {
        resumeDraft = !pendingNote.hidden;
    });
    choices.addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || button.getAttribute('aria-pressed') === 'true') return;
        if (manual) drafts.set(type.value, { rows: readRows(), limit: Number(size.value) });
        if (button.dataset.type) type.value = button.dataset.type;
        else size.value = button.dataset.size;
        pendingNote.hidden = false;
        error.hidden = true;
        showRows();
    });
    autoplay.addEventListener('change', () => { pendingNote.hidden = false; });
    list.addEventListener('input', () => {
        manual = true;
        pendingNote.hidden = false;
        error.hidden = true;
    });
    add.addEventListener('click', () => {
        const row = channelRow();
        list.appendChild(row);
        row.querySelector('input').focus();
        edited();
    });
    list.addEventListener('click', event => {
        const button = event.target.closest('.remove-channel');
        if (!button) return;
        const row = button.parentElement;
        const next = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        edited();
        (next?.querySelector('.remove-channel') || add).focus({ preventScroll: true });
    });

    panel.addEventListener('hide.bs.offcanvas', () => saving?.abort());
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        const channels = readRows().filter(row => Object.values(row).some(Boolean));
        // Adding and deleting an empty row must leave a preset URL unchanged.
        const preset = Object.entries(catalog[type.value]).slice(0, Number(size.value));
        const custom = manual && (channels.length !== preset.length || channels.some((channel, index) => {
            const [name, source] = preset[index];
            return name !== channel.name || !sameChannelSource(channel, source);
        }));
        if (!channels.length) {
            error.textContent = error.dataset.invalid;
            error.hidden = false;
            return;
        }
        const url = layoutURL({ type: type.value, limit: size.value, autoplay: Number(autoplay.checked), custom, channels });
        const request = new URL(url);
        request.searchParams.set('layout', 'json');
        saving = new AbortController();
        // Keep Escape available while the form and its submit button are disabled.
        panel.focus({ preventScroll: true });
        save.disabled = add.disabled = body.inert = true;
        error.hidden = true;
        try {
            const response = await fetch(request, { signal: saving.signal, cache: 'no-store' });
            const next = await response.json();
            if (saving.signal.aborted) return;
            if (response.status === 422 || next.error || (custom && (!next.custom || channels.length !== next.channels?.length))) {
                error.textContent = error.dataset.invalid;
                error.hidden = false;
                return;
            }
            if (!response.ok || !Array.isArray(next.channels)) throw new Error('Invalid layout');
            applyLayout(next);
            updateChannelList();
            history.replaceState(history.state, '', url);
            bootstrap.Offcanvas.getInstance(panel).hide();
        } catch (e) {
            if (!saving.signal.aborted) {
                error.textContent = error.dataset.failed;
                error.hidden = false;
            }
        } finally {
            save.disabled = add.disabled = body.inert = false;
            if (!error.hidden && !saving.signal.aborted) save.focus({ preventScroll: true });
            saving = null;
        }
    });

    list.addEventListener('keydown', event => {
        if (!event.target.matches('.reorder')) return;
        const row = event.target.parentElement;
        if (event.key === 'ArrowUp' && row.previousElementSibling) {
            row.previousElementSibling.before(row);
        } else if (event.key === 'ArrowDown' && row.nextElementSibling) {
            row.nextElementSibling.after(row);
        } else {
            return;
        }
        event.preventDefault();
        edited();
        event.target.focus();
    });

    // Capture on the list so moving a row does not detach the capture target.
    let dragged;
    list.addEventListener('pointerdown', event => {
        const handle = event.target.closest('.reorder');
        if (!handle || event.button !== 0 || !event.isPrimary) return;
        dragged = handle.parentElement;
        dragged.classList.add('dragging');
        list.setPointerCapture(event.pointerId);
    });
    list.addEventListener('pointermove', event => {
        if (!dragged || !list.hasPointerCapture(event.pointerId)) return;
        const target = document.elementFromPoint(event.clientX, event.clientY);
        const row = target && target.closest('#sortable > .channel-row');
        if (!row || row === dragged) return;
        if (dragged.compareDocumentPosition(row) & Node.DOCUMENT_POSITION_FOLLOWING) {
            row.after(dragged);
        } else {
            row.before(dragged);
        }
    });
    list.addEventListener('lostpointercapture', () => {
        if (dragged) {
            dragged.classList.remove('dragging');
            edited();
        }
        dragged = null;
    });

    document.getElementById('fullscreen').addEventListener('click', () => {
        const root = document.documentElement;
        if (document.fullscreenElement || document.webkitFullscreenElement) {
            const exit = document.exitFullscreen || document.webkitExitFullscreen;
            if (exit) exit.call(document);
        } else {
            const enter = root.requestFullscreen || root.webkitRequestFullscreen;
            if (enter) enter.call(root);
        }
    });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('assets/js/sw.js').catch(() => {});
    }
})();

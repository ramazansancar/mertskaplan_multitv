// Only the active layout owns players. Catalog rows are lightweight buttons.
function setupChannelPicker(channels, onChange) {
    const byId = id => document.getElementById(id);
    const picker = byId('channel-picker');
    const toggle = byId('picker-toggle');
    const grid = byId('screen-grid');
    const list = byId('picker-list');
    const search = byId('picker-search');
    const category = byId('picker-category');
    const selection = byId('picker-selection');
    const limit = Number(picker.dataset.limit);
    const tiles = Array.from(grid.children);
    const viewport = grid.parentElement;
    const entries = new Map();
    let extra = [];
    let selected = null;
    let drag = null;
    let highlighted = null;
    let addTile = null;

    function normalized(text) {
        return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i');
    }

    function buildList() {
        const data = byId('channel-catalog');
        const catalog = JSON.parse(data.textContent);
        data.remove();
        const buttons = document.createDocumentFragment();
        // Preserve custom rows beyond the current screen count on the next resize.
        extra = Object.entries(catalog.custom || {}).slice(limit).map(([name, source]) => ({ name, ...source }));
        const names = new Map();
        for (const [group, rows] of Object.entries(catalog)) {
            for (const [name, source] of Object.entries(rows)) {
                const item = names.get(name);
                if (item) {
                    item.groups.push(group);
                    if (group === 'custom') item.channel = { name, ...source };
                    continue;
                }
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'picker-entry';
                const grip = document.createElement('span');
                grip.className = 'picker-grip';
                grip.setAttribute('aria-hidden', 'true');
                const label = document.createElement('span');
                label.textContent = name;
                const position = document.createElement('span');
                position.className = 'picker-number';
                button.append(grip, label, position);
                const entry = { channel: { name, ...source }, groups: [group], position, text: normalized(name) };
                entries.set(button, entry);
                names.set(name, entry);
                buttons.appendChild(button);
            }
        }
        list.appendChild(buttons);
        filter();
    }

    function filter() {
        const query = normalized(search.value.trim());
        let count = 0;
        for (const [button, item] of entries) {
            button.hidden = !item.text.includes(query) || !!category.value && !item.groups.includes(category.value);
            if (!button.hidden) count++;
        }
        byId('picker-count').textContent = count;
        byId('picker-empty').hidden = count !== 0;
        list.scrollTop = 0;
    }

    function select(channel) {
        selected = channel;
        byId('picker-help').hidden = !!channel;
        selection.hidden = !channel;
        selection.textContent = channel ? channel.name + ' · ' + picker.dataset.target + '  ×' : '';
        for (const [button, item] of entries) {
            button.setAttribute('aria-pressed', String(channel === item.channel));
        }
        grid.classList.toggle('choosing', !!channel);
    }

    function slot(tile, index) {
        let button = tile.querySelector('.screen-target');
        if (!button) {
            button = document.createElement('button');
            button.type = 'button';
            button.className = 'screen-target';
            tile.appendChild(button);
        }
        const name = channels[index]?.name || byId('add').textContent;
        tile.style.order = index;
        const frame = tile.querySelector('iframe');
        if (frame) frame.inert = true;
        button.dataset.index = index;
        button.dataset.number = index + 1;
        button.textContent = name;
        button.setAttribute('aria-label', picker.dataset.screen + ' ' + (index + 1) + ' · ' + name);
    }

    function refresh() {
        const screens = Math.min(limit, tiles.length + 1);
        grid.style.setProperty('--columns', Math.min(5, Math.ceil(Math.sqrt(screens))));
        const positions = new Map(channels.map((channel, i) => [channel.name, i + 1]));
        for (const [, item] of entries) {
            item.position.textContent = positions.get(item.channel.name) || '';
        }
        tiles.forEach(slot);
        if (tiles.length < limit && !addTile) {
            addTile = document.createElement('div');
            addTile.className = 'col msk-aspectRatio position-relative p-0 add-screen';
            grid.appendChild(addTile);
            slot(addTile, tiles.length);
        }
        select(null);
    }

    function saveLayout() {
        const url = new URL(location.href);
        for (const key of new Set(url.searchParams.keys())) {
            if (/^(cn|su|cu|ci)(\[|$)/.test(key)) url.searchParams.delete(key);
        }
        const visible = new Set(channels.map(channel => channel.name));
        for (const channel of channels.concat(extra.filter(item => !visible.has(item.name)))) {
            url.searchParams.append('cn[]', channel.name);
            url.searchParams.append('su[]', channel.m3u8 || '');
            url.searchParams.append('cu[]', channel.username || '');
            url.searchParams.append('ci[]', channel.channelId || '');
        }
        history.replaceState(history.state, '', url);
    }

    function loadPlayer(tile, channel) {
        const params = new URLSearchParams({
            channelName: channel.name, lang: document.documentElement.lang,
            autoplay: picker.dataset.autoplay, mute: picker.dataset.mute
        });
        if (channel.m3u8) params.set('streamUrl', channel.m3u8);
        if (channel.channelId) params.set('channelId', channel.channelId);
        if (channel.username) params.set('username', channel.username);
        const frame = document.createElement('iframe');
        frame.className = 'd-grid msk-aspectRatio';
        frame.width = frame.height = '100%';
        frame.title = channel.name;
        frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        frame.allowFullscreen = true;
        frame.loading = 'lazy';
        frame.src = (channel.m3u8 ? 'm3u8?' : 'embed?') + params;
        tile.replaceChildren(frame);
    }

    function place(channel, target) {
        if (!channel || !target) return;
        const to = Number(target.dataset.index);
        const from = channels.findIndex(item => item.name === channel.name);
        if (from === to || (from >= 0 && to === tiles.length)) {
            select(null);
            return;
        }
        if (from >= 0) {
            // CSS order keeps both live iframe documents and their audio state intact.
            [tiles[from], tiles[to]] = [tiles[to], tiles[from]];
            [channels[from], channels[to]] = [channels[to], channels[from]];
        } else {
            if (to === tiles.length) {
                addTile.classList.remove('add-screen');
                tiles.push(addTile);
                addTile = null;
            }
            channels[to] = channel;
            loadPlayer(tiles[to], channel);
        }
        saveLayout();
        refresh();
        onChange(from >= 0 ? [from, to] : [to]);
    }

    function open() {
        if (byId('channel-catalog')) buildList();
        picker.hidden = false;
        document.body.classList.add('picker-open');
        toggle.setAttribute('aria-expanded', 'true');
        refresh();
        if (matchMedia('(pointer: fine)').matches) search.focus({ preventScroll: true });
    }

    function close() {
        finishDrag();
        select(null);
        for (const frame of grid.querySelectorAll('iframe')) frame.inert = false;
        picker.hidden = true;
        document.body.classList.remove('picker-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus({ preventScroll: true });
    }

    toggle.addEventListener('click', open);
    byId('open-picker').addEventListener('click', () => {
        byId('offcanvasRight').addEventListener('hidden.bs.offcanvas', open, { once: true });
    });
    byId('picker-close').addEventListener('click', close);
    byId('picker-done').addEventListener('click', close);
    selection.addEventListener('click', () => select(null));
    search.addEventListener('input', filter);
    category.addEventListener('change', filter);
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || picker.hidden) return;
        if (drag) finishDrag();
        else if (selected) select(null);
        else close();
    });
    list.addEventListener('click', event => {
        const item = entries.get(event.target.closest('.picker-entry'));
        if (!item) return;
        select(selected === item.channel ? null : item.channel);
        if (selected && event.detail === 0) grid.querySelector('.screen-target').focus();
    });
    grid.addEventListener('click', event => {
        const target = event.target.closest('.screen-target');
        if (!target) return;
        if (selected) place(selected, target);
        else if (channels[target.dataset.index]) {
            const name = channels[target.dataset.index].name;
            const item = Array.from(entries.values()).find(entry => entry.channel.name === name);
            select(item.channel);
        }
    });

    // Capture the pointer before crossing iframe boundaries. The grip also
    // supports touch dragging while the rest of each row can scroll normally.
    function startDrag(event) {
        if (picker.hidden || !event.isPrimary || event.button !== 0) return;
        const button = event.target.closest('.picker-entry, .screen-target');
        if (!button) return;
        const channel = entries.get(button)?.channel || channels[button.dataset.index];
        if (!channel) return;
        drag = { button, channel, x: event.clientX, y: event.clientY, id: event.pointerId };
        button.setPointerCapture(event.pointerId);
    }

    function finishDrag() {
        if (!drag) return;
        const { button, id, ghost } = drag;
        cancelAnimationFrame(drag.scrollFrame);
        drag = null;
        if (button.hasPointerCapture(id)) button.releasePointerCapture(id);
        if (ghost) ghost.remove();
        if (highlighted) highlighted.classList.remove('drop-here');
        highlighted = null;
        grid.classList.remove('drag-active');
    }

    // Scroll the screen area only while dragging at its edge. Re-check the
    // target under the pointer as rows move, even if the pointer stays still.
    function previewDrop(x, y) {
        const target = document.elementFromPoint(x, y)?.closest('.screen-target');
        if (target !== highlighted) {
            if (highlighted) highlighted.classList.remove('drop-here');
            highlighted = target;
            if (target) target.classList.add('drop-here');
        }
        const rect = viewport.getBoundingClientRect();
        if (x < rect.left || x > rect.right || y < rect.top || y > rect.bottom) return;
        const step = y < rect.top + 32 ? -8 : y > rect.bottom - 32 ? 8 : 0;
        if (!step) return;
        drag.scrollFrame = requestAnimationFrame(() => {
            const before = viewport.scrollTop;
            viewport.scrollTop += step;
            if (drag && viewport.scrollTop !== before) previewDrop(x, y);
        });
    }

    list.addEventListener('pointerdown', startDrag);
    grid.addEventListener('pointerdown', startDrag);
    document.addEventListener('pointermove', event => {
        if (!drag || event.pointerId !== drag.id) return;
        const x = event.clientX;
        const y = event.clientY;
        if (!drag.ghost) {
            if (Math.hypot(x - drag.x, y - drag.y) < 6) return;
            drag.ghost = document.createElement('div');
            drag.ghost.className = 'channel-ghost';
            drag.ghost.textContent = drag.channel.name;
            document.body.appendChild(drag.ghost);
            grid.classList.add('drag-active');
        }
        drag.ghost.style.transform = 'translate(' + x + 'px,' + y + 'px)';
        cancelAnimationFrame(drag.scrollFrame);
        previewDrop(x, y);
    });
    document.addEventListener('pointerup', event => {
        if (!drag || event.pointerId !== drag.id) return;
        const { channel, ghost, button } = drag;
        const target = highlighted;
        finishDrag();
        if (!ghost) return;
        // Suppress only the synthetic click following this drag.
        const stop = e => e.stopImmediatePropagation();
        button.addEventListener('click', stop, { once: true });
        setTimeout(() => button.removeEventListener('click', stop), 0);
        place(channel, target);
    });
    document.addEventListener('pointercancel', finishDrag);
    window.addEventListener('blur', finishDrag);
}

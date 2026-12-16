function sameChannelSource(left, right) {
    return ['channelId', 'username', 'm3u8'].every(key => (left[key] || '') === (right[key] || ''));
}

// Only the active layout owns players. Catalog rows are lightweight buttons.
function setupChannelPicker(layout, catalog, observer, onChange) {
    const byId = id => document.getElementById(id);
    const picker = byId('channel-picker');
    const toggle = byId('picker-toggle');
    const grid = byId('screen-grid');
    const list = byId('picker-list');
    const search = byId('picker-search');
    const category = byId('picker-category');
    const selection = byId('picker-selection');
    const active = byId('picker-active');
    const others = byId('picker-others');
    let channels = layout.channels.slice(0, layout.limit);
    let tiles = Array.from(grid.children);
    const viewport = grid.parentElement;
    const entries = new Map();
    let selected = null;
    let drag = null;
    let highlighted = null;
    let addTile = null;

    function normalized(text) {
        return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i');
    }

    function buildList() {
        entries.clear();
        category.querySelector('[value="custom"]').hidden = !layout.custom;
        if (layout.custom) {
            catalog.custom = Object.fromEntries(layout.channels.map(({ name, ...source }) => [name, source]));
        } else {
            delete catalog.custom;
            if (category.value === 'custom') category.value = '';
        }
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
            }
        }
    }

    function filter(event) {
        const query = normalized(search.value.trim());
        let count = 0;
        let onScreen = 0;
        for (const [button, item] of entries) {
            button.hidden = !item.text.includes(query) || !!category.value && !item.groups.includes(category.value);
            if (button.hidden) continue;
            count++;
            if (button.parentElement === active) onScreen++;
        }
        byId('picker-count').textContent = count;
        byId('picker-empty').hidden = count !== 0;
        byId('picker-active-count').textContent = onScreen;
        byId('picker-other-count').textContent = count - onScreen;
        active.parentElement.hidden = !onScreen;
        others.parentElement.hidden = count === onScreen;
        if (event) active.scrollTop = active.scrollLeft = others.scrollTop = 0;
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
        const screens = Math.min(layout.limit, tiles.length + 1);
        grid.style.setProperty('--columns', Math.min(5, Math.ceil(Math.sqrt(screens))));
        const positions = new Map(channels.map((channel, i) => [channel.name, i + 1]));
        const ordered = [];
        const available = [];
        for (const [button, item] of entries) {
            const number = positions.get(item.channel.name);
            item.position.textContent = number || '';
            if (number) {
                button.dataset.index = number - 1;
                ordered[number - 1] = button;
            } else {
                delete button.dataset.index;
                available.push(button);
            }
        }
        active.replaceChildren(...ordered);
        others.replaceChildren(...available);
        filter();
        tiles.forEach(slot);
        if (tiles.length < layout.limit && !addTile) {
            addTile = document.createElement('div');
            addTile.className = 'col msk-aspectRatio position-relative p-0 add-screen';
            grid.appendChild(addTile);
            slot(addTile, tiles.length);
        }
        select(null);
    }

    function loadPlayer(tile, channel, defer = false) {
        const params = new URLSearchParams({
            channelName: channel.name, lang: document.documentElement.lang,
            autoplay: layout.autoplay, mute: picker.dataset.mute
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
        if (defer && observer) {
            const template = document.createElement('template');
            template.className = 'deferred-player';
            template.content.appendChild(frame);
            tile.replaceChildren(template);
            observer.observe(tile);
        } else {
            if (observer) observer.unobserve(tile);
            tile.replaceChildren(frame);
        }
    }

    // Read positions in one pass. Translate only mounted screens that moved.
    function transition() {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches || !grid.animate) return () => {};
        const before = new Map(tiles.map(tile => [tile, tile.getBoundingClientRect()]));
        return () => {
            const positions = tiles.map(tile => tile.getBoundingClientRect());
            tiles.forEach((tile, index) => {
                const start = before.get(tile);
                const end = positions[index];
                if (!start || end.bottom < 0 || end.top > innerHeight) return;
                const x = start.left - end.left;
                const y = start.top - end.top;
                if (x || y) tile.animate([
                    { transform: 'translate(' + x + 'px,' + y + 'px)' },
                    { transform: 'none' }
                ], { duration: 200, easing: 'ease-out' });
            });
        };
    }

    function place(channel, target) {
        if (!channel || !target) return;
        const to = Number(target.dataset.index);
        const displaced = channels[to];
        const from = channels.findIndex(item => item.name === channel.name);
        if (from === to || (from >= 0 && to === tiles.length)) {
            select(null);
            return;
        }
        const animate = transition();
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
        // Swapping in a saved off-screen channel keeps the displaced row available.
        const extra = layout.channels.slice(layout.limit);
        const hidden = extra.findIndex(item => item.name === channel.name);
        if (hidden >= 0) extra[hidden] = displaced;
        else if (from < 0 && displaced && !Object.entries(catalog).some(([group, sources]) =>
            group !== 'custom' && sources[displaced.name] && sameChannelSource(sources[displaced.name], displaced))) {
            extra.push(displaced);
        }
        layout.channels = channels.concat(extra);
        layout.custom = true;
        refresh();
        animate();
        onChange(from >= 0 ? [from, to] : [to]);
    }

    function open() {
        buildList();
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
        addTile?.remove();
        addTile = null;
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
        const button = event.target.closest('.picker-entry');
        const item = entries.get(button);
        if (!item) return;
        if (selected && button.hasAttribute('data-index')) return place(selected, button);
        if (selected && channels.some(channel => channel.name === selected.name)) {
            return place(item.channel, active.querySelector('[aria-pressed="true"]'));
        }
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
        const selector = drag.button.hasAttribute('data-index')
            ? '.screen-target, .picker-entry'
            : '.screen-target, .picker-entry[data-index]';
        const target = document.elementFromPoint(x, y)?.closest(selector);
        if (target !== highlighted) {
            if (highlighted) highlighted.classList.remove('drop-here');
            highlighted = target;
            if (target) target.classList.add('drop-here');
        }
        const area = target?.closest('.picker-rows') || viewport;
        const rect = area.getBoundingClientRect();
        if (x < rect.left || x > rect.right || y < rect.top || y > rect.bottom) return;
        const horizontal = area.scrollWidth > area.clientWidth && area === active;
        const offset = horizontal ? x - rect.left : y - rect.top;
        const length = horizontal ? rect.width : rect.height;
        const step = offset < 24 ? -8 : offset > length - 24 ? 8 : 0;
        if (!step) return;
        drag.scrollFrame = requestAnimationFrame(() => {
            const axis = horizontal ? 'scrollLeft' : 'scrollTop';
            const before = area[axis];
            area[axis] += step;
            if (drag && area[axis] !== before) previewDrop(x, y);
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
        if (target && !target.hasAttribute('data-index')) place(entries.get(target).channel, button);
        else place(channel, target);
    });
    document.addEventListener('pointercancel', finishDrag);
    window.addEventListener('blur', finishDrag);

    // Reordering an iframe in the DOM reloads it. Retain matching tiles and
    // change only their CSS order, even after an earlier drag in the picker.
    return function applyLayout(next) {
        const animate = transition();
        const previous = new Map(channels.map((channel, index) => [channel.name, index]));
        const restart = next.autoplay !== layout.autoplay;
        const visible = next.channels.slice(0, next.limit);
        Object.assign(layout, next);
        grid.className = next.rowClass + ' msk-aspectRatio';
        const updated = visible.map((channel, index) => {
            const oldIndex = previous.get(channel.name);
            const old = channels[oldIndex];
            let tile = tiles[oldIndex];
            if (!restart && old && sameChannelSource(old, channel)) {
                previous.delete(channel.name);
            } else {
                tile = document.createElement('div');
                tile.className = 'col msk-aspectRatio text-center p-0 position-relative new-screen';
                loadPlayer(tile, channel, index >= 4);
                grid.appendChild(tile);
            }
            tile.style.order = index;
            return tile;
        });
        for (const index of previous.values()) {
            if (observer) observer.unobserve(tiles[index]);
            tiles[index].remove();
        }
        channels = visible;
        tiles = updated;
        animate();
    };
}

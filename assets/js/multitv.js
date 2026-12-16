// Keep the original name-to-channel map available before the settings panel opens.
var channelList;

(() => {
    const data = document.getElementById('channel-data');
    const channels = JSON.parse(data.textContent);
    function updateChannelList() {
        channelList = Object.fromEntries(channels.map(({ name, ...channel }) => [name, channel]));
    }
    updateChannelList();
    data.remove();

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

    const panel = document.getElementById('offcanvasRight');
    const list = document.getElementById('sortable');
    const template = document.getElementById('channel-row');

    function channelRow(channel = {}) {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('[name="cn[]"]').value = channel.name || '';
        row.querySelector('[name="su[]"]').value = channel.m3u8 || '';
        row.querySelector('[name="cu[]"]').value = channel.username || '';
        row.querySelector('[name="ci[]"]').value = channel.channelId || '';
        return row;
    }

    const shortcuts = Array.from(panel.querySelectorAll('a[href^="?"]'),
        link => [link, new URLSearchParams(link.search)]);
    panel.addEventListener('show.bs.offcanvas', () => {
        // A quick assignment can change the URL while the settings panel is closed.
        for (const [link, target] of shortcuts) {
            const params = new URLSearchParams(location.search);
            if (target.has('channelSize')) {
                params.delete('channel');
                params.set('channelSize', target.get('channelSize'));
            } else if (target.has('type')) {
                // A category selects its own channels, even after a custom edit.
                for (const key of Array.from(params.keys())) {
                    if (/^(cn|su|cu|ci)\[/.test(key)) params.delete(key);
                }
                params.set('type', target.get('type'));
            }
            link.search = params.toString();
        }

        if (list.childElementCount) return;
        const rows = document.createDocumentFragment();
        for (const channel of channels) {
            rows.appendChild(channelRow(channel));
        }
        list.appendChild(rows);
    });

    setupChannelPicker(channels, changed => {
        updateChannelList();
        // Leave any unrelated changes in the manual editor intact.
        if (!list.childElementCount) return;
        for (const index of changed) {
            const row = channelRow(channels[index]);
            if (list.children[index]) list.children[index].replaceWith(row);
            else list.appendChild(row);
        }
    });

    document.getElementById('add').addEventListener('click', () => {
        const row = channelRow();
        list.appendChild(row);
        row.querySelector('input').focus();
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
        if (dragged) dragged.classList.remove('dragging');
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

// One control surface per tile, shared by hls.js and native HLS playback.
(() => {
    const byId = id => document.getElementById(id);
    const player = document.body;
    const video = byId('video');
    const controls = byId('controls');
    const menu = byId('playback-options');
    const play = byId('play-toggle');
    const mute = byId('mute-toggle');
    const volume = byId('volume');
    const seek = byId('seek');
    const live = byId('go-live');
    const clock = byId('clock');
    const pip = byId('pip-toggle');
    const full = byId('fullscreen-toggle');
    let hideTimer;
    let seeking = false;

    function buttonState(button, on) {
        button.classList.toggle('active', on);
        button.title = on ? button.dataset.on : button.dataset.off;
        button.setAttribute('aria-label', button.title);
    }

    function timestamp(seconds) {
        const time = Math.max(0, Math.floor(seconds));
        const hours = Math.floor(time / 3600);
        const mins = String(Math.floor(time / 60) % 60);
        return (hours ? hours + ':' + mins.padStart(2, '0') : mins) + ':' + String(time % 60).padStart(2, '0');
    }

    // A live playlist has a moving seek window. Target the player's safe
    // sync position instead of the end of a segment that is still loading.
    function bounds() {
        if (Number.isFinite(video.duration)) return [0, video.duration];
        const ranges = video.seekable;
        const last = ranges.length - 1;
        if (last < 0) return [0, 0];
        const edge = ranges.end(last);
        const sync = window.hls?.liveSyncPosition;
        return [ranges.start(last), Number.isFinite(sync) ? Math.min(edge, sync) : edge];
    }

    function updateTime() {
        if (seeking) return;
        const [start, end] = bounds();
        const position = video.currentTime;
        const isLive = video.duration === Infinity;
        // The sync position can lead normal playback by a few seconds.
        const atEdge = isLive && end - position <= 4;
        live.hidden = !isLive;
        clock.hidden = !Number.isFinite(video.duration);
        if (isLive) {
            live.classList.toggle('behind', !atEdge);
        } else if (!clock.hidden) {
            byId('elapsed').textContent = timestamp(position);
            byId('duration').textContent = ' / ' + timestamp(end);
        }
        seek.hidden = !(end > start);
        if (seek.hidden) return;
        const percent = t => Math.max(0, Math.min(100, (t - start) * 100 / (end - start)));
        const buffered = video.buffered;
        const loaded = buffered.length ? buffered.end(buffered.length - 1) : 0;
        seek.value = atEdge ? seek.max : percent(position) * 10;
        seek.style.setProperty('--fill', seek.value / 10 + '%');
        seek.style.setProperty('--buffer', percent(loaded) + '%');
        const offset = atEdge ? live.textContent.trim() : '-' + timestamp(end - position);
        seek.setAttribute('aria-valuetext', isLive ? offset : timestamp(position));
    }

    // Hidden tiles don't update their timelines on every media timeupdate.
    function hideControls() {
        if (video.paused || seeking || menu.open || controls.matches(':hover') || controls.querySelector(':focus-visible')) return;
        player.classList.add('idle');
        video.removeEventListener('timeupdate', updateTime);
    }

    function reveal() {
        if (player.classList.contains('idle')) {
            player.classList.remove('idle');
            video.addEventListener('timeupdate', updateTime);
            updateTime();
        }
        clearTimeout(hideTimer);
        hideTimer = setTimeout(hideControls, 2500);
    }

    function playbackState() {
        player.classList.toggle('paused', video.paused);
        buttonState(play, !video.paused);
        if (video.paused) reveal();
    }

    function finishPause() {
        // hls.js can resume on the first timeupdate before the pause event arrives.
        if (!video.paused) video.pause();
    }

    function togglePlayback() {
        if (menu.open) {
            menu.open = false;
            return;
        }
        if (video.paused) {
            video.removeEventListener('pause', finishPause);
            video.play().catch(playbackState);
        } else {
            video.addEventListener('pause', finishPause, { once: true });
            video.pause();
        }
        reveal();
    }

    function soundState() {
        const silent = video.muted || video.volume === 0;
        buttonState(mute, silent);
        player.classList.toggle('silent', silent);
        volume.value = silent ? 0 : Math.round(video.volume * 100);
        volume.style.setProperty('--fill', volume.value + '%');
    }

    function toggleSound() {
        const silent = video.muted || video.volume === 0;
        if (!video.volume) video.volume = 1;
        video.muted = !silent;
    }

    function setVolume(value) {
        video.volume = Math.min(1, Math.max(0, value));
        video.muted = video.volume === 0;
    }

    function updateVideo() {
        byId('resolution').textContent = video.videoHeight ? video.videoHeight + 'p' : '';
        pip.hidden = !video.videoHeight || !document.pictureInPictureEnabled || !video.requestPictureInPicture;
        buttonState(pip, document.pictureInPictureElement === video);
    }

    async function fullscreen() {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else if (document.fullscreenEnabled) await player.requestFullscreen();
            else if (video.webkitEnterFullscreen) video.webkitEnterFullscreen();
        } catch {
            // The embedding page can revoke fullscreen permission.
            buttonState(full, !!document.fullscreenElement);
        }
    }

    play.addEventListener('click', () => {
        menu.open = false;
        togglePlayback();
    });
    video.addEventListener('click', togglePlayback);
    byId('center-playback').addEventListener('click', togglePlayback);
    mute.addEventListener('click', toggleSound);
    volume.addEventListener('input', () => setVolume(volume.value / 100));
    byId('unmute-audio').addEventListener('click', () => {
        toggleSound();
        if (video.paused) togglePlayback();
    });
    byId('retry').addEventListener('click', () => location.reload());
    // Preview the new position, but request new segments only on release.
    seek.addEventListener('input', () => {
        seeking = true;
        seek.style.setProperty('--fill', seek.value / 10 + '%');
    });
    seek.addEventListener('change', () => {
        seeking = false;
        const [start, end] = bounds();
        video.currentTime = start + (end - start) * seek.value / seek.max;
        updateTime();
    });
    seek.addEventListener('pointercancel', () => {
        seeking = false;
        updateTime();
    });
    live.addEventListener('click', () => {
        const end = bounds()[1];
        if (end) video.currentTime = end;
        if (video.paused) togglePlayback();
    });
    full.hidden = !document.fullscreenEnabled && !video.webkitEnterFullscreen;
    full.addEventListener('click', fullscreen);
    document.addEventListener('fullscreenchange', () => buttonState(full, !!document.fullscreenElement));
    pip.addEventListener('click', async () => {
        try {
            if (document.pictureInPictureElement === video) await document.exitPictureInPicture();
            else await video.requestPictureInPicture();
        } catch {
            updateVideo();
        }
    });

    video.addEventListener('volumechange', soundState);
    video.addEventListener('play', playbackState);
    video.addEventListener('pause', playbackState);
    video.addEventListener('waiting', () => player.classList.add('waiting'));
    for (const event of ['playing', 'pause', 'emptied', 'error']) {
        video.addEventListener(event, () => player.classList.remove('waiting'));
    }
    video.addEventListener('emptied', () => {
        video.removeEventListener('pause', finishPause);
        playbackState();
    });
    for (const event of ['resize', 'loadedmetadata', 'emptied', 'enterpictureinpicture', 'leavepictureinpicture']) {
        video.addEventListener(event, updateVideo);
    }
    for (const event of ['timeupdate', 'durationchange', 'emptied']) video.addEventListener(event, updateTime);

    menu.addEventListener('toggle', reveal);
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
    for (const event of ['pointermove', 'pointerdown', 'focusin', 'focusout']) {
        document.addEventListener(event, reveal);
    }
    document.addEventListener('pointerleave', hideControls);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
            return;
        }
        if (event.ctrlKey || event.altKey || event.metaKey || event.target.matches('select')) return;
        if (event.target.matches('input') && event.key.startsWith('Arrow')) return;
        if (event.key === ' ' && event.target.matches('button, summary')) return;
        switch (event.key.toLowerCase()) {
            case ' ': togglePlayback(); break;
            case 'm': toggleSound(); break;
            case 'f': fullscreen(); break;
            case 'arrowup': setVolume(video.volume + 0.1); break;
            case 'arrowdown': setVolume(video.volume - 0.1); break;
            case 'arrowright':
            case 'arrowleft': {
                const [start, end] = bounds();
                const target = video.currentTime + (event.key === 'ArrowRight' ? 5 : -5);
                if (end > start) video.currentTime = Math.min(end, Math.max(start, target));
                break;
            }
            default: return;
        }
        event.preventDefault();
        reveal();
    });

    playbackState();
    soundState();
    updateVideo();
    updateTime();
    buttonState(full, false);
    video.controls = false;
    player.classList.add('enhanced');
    if (video.autoplay) {
        player.classList.add('idle');
        video.removeEventListener('timeupdate', updateTime);
    }
})();

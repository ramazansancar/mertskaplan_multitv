(() => {
    const video = document.getElementById('video');
    const menu = document.getElementById('playback-options');
    const quality = document.getElementById('quality');
    const audio = document.getElementById('audio-track');
    const subtitles = document.getElementById('subtitle-track');
    const unmute = document.getElementById('unmute-audio');
    const error = document.getElementById('playback-error');
    const url = video.dataset.src;
    const nativeHls = video.canPlayType('application/vnd.apple.mpegurl');
    let levels = [];
    let audioSources = [];
    let audioOnly = null;
    let selected = 'auto';
    let wantsPlay = video.autoplay;
    let preferredAudio = '';
    let preferredSubtitle = null;
    let resumePosition = -1;
    let usingNative = false;
    window.hls = null;

    function options(select, items, value) {
        select.parentElement.hidden = !items.length;
        select.replaceChildren(...items.map(([key, label]) => new Option(label, key)));
        select.value = String(value);
        menu.hidden = [quality, audio, subtitles].every(field => field.parentElement.hidden);
    }

    function trackLabel(track, index) {
        const attrs = track.attrs || {};
        const name = track.name || track.label || attrs.NAME || '';
        const language = track.lang || track.language || attrs.LANGUAGE;
        const channels = track.channels || attrs.CHANNELS;
        return [name, language !== name && language, channels && channels + ' ch',
            track.audioCodec, track.forced && 'FORCED'].filter(Boolean).join(' · ') || '#' + (index + 1);
    }

    function levelLabel(level, index) {
        const attrs = level.attrs || {};
        return [level.height && level.height + 'p', level.name || attrs.NAME,
            level.bitrate && Math.round(level.bitrate / 1000) + ' kb/s',
            level.frameRate && level.frameRate + ' fps', level.videoCodec,
            level.videoRange !== 'SDR' && level.videoRange].filter(Boolean).join(' · ') || '#' + (index + 1);
    }

    function lowestLevel() {
        return levels.reduce((best, level, index) => {
            const prev = levels[best];
            const lower = level.bitrate && prev.bitrate
                ? level.bitrate < prev.bitrate : level.height < prev.height;
            return lower ? index : best;
        }, 0);
    }

    function renderQuality() {
        const choices = [];
        if (levels.length > 1 || levels.some(level => level.height || level.bitrate) || audioSources.length) {
            choices.push(['auto', quality.dataset.auto]);
            const lowest = lowestLevel();
            levels.forEach((level, i) => {
                const prefix = i === lowest ? quality.dataset.lowest + ' · ' : '';
                choices.push(['level:' + i, prefix + levelLabel(level, i)]);
            });
            if (audioSources.length) choices.push(['audio', quality.dataset.audioOnly]);
        }
        options(quality, choices, selected);
    }

    // A master can advertise separate audio playlists and audio-only variants.
    // hls.js may filter the latter out of the playable video levels.
    function collectAudioSources(data) {
        const sources = new Map();
        for (const track of [...(data.audioTracks || []), ...(data.levels || [])]) {
            if (track.height || track.videoCodec || (!track.audioCodec && track.type !== 'AUDIO')) continue;
            const src = Array.isArray(track.url) ? track.url[0] : track.url;
            if (!src || src === url || !/^https?:\/\//i.test(src)) continue;
            const label = trackLabel(track, sources.size);
            sources.set(src, { url: src, label: track.bitrate ? label + ' · ' + Math.round(track.bitrate / 1000) + ' kb/s' : label });
        }
        audioSources = Array.from(sources.values());
    }

    function nativeCaptions() {
        return Array.from(video.textTracks || []).filter(track =>
            track.kind === 'captions' || (usingNative && track.kind === 'subtitles'));
    }

    function renderNativeVideo() {
        if (!usingNative) return;
        const tracks = Array.from(video.videoTracks || []);
        const items = tracks.length > 1 ? tracks.map((t, i) => [i, trackLabel(t, i)]) : [];
        options(quality, items, tracks.findIndex(t => t.selected));
    }

    function renderTracks() {
        const hls = window.hls;
        if (!hls && !usingNative) return;
        if (audioOnly) {
            options(audio, audioSources.map((s, i) => [i, s.label]), audioSources.indexOf(audioOnly));
            options(subtitles, [], '');
            return;
        }

        const activeAudio = hls ? hls.audioTracks[hls.audioTrack] : null;
        const tracks = hls ? hls.allAudioTracks : Array.from(video.audioTracks || []);
        const current = hls ? tracks.indexOf(activeAudio) : tracks.findIndex(t => t.enabled);
        options(audio, tracks.map((t, i) => [i, trackLabel(t, i)]), current < 0 ? 0 : current);

        const subs = hls ? hls.allSubtitleTracks : [];
        const activeSub = hls && hls.subtitleDisplay ? subs.indexOf(hls.subtitleTracks[hls.subtitleTrack]) : -1;
        let visible = activeSub < 0 ? 'off' : 'sub:' + activeSub;
        const choices = subs.map((t, i) => ['sub:' + i, trackLabel(t, i)]);
        nativeCaptions().forEach((track, i) => {
            if (track.mode === 'showing') visible = 'cc:' + i;
            choices.push(['cc:' + i, trackLabel(track, i) + (track.kind === 'captions' ? ' · CC' : '')]);
        });
        if (choices.length) choices.unshift(['off', subtitles.dataset.off]);
        options(subtitles, choices, visible);
    }

    function finishPause() {
        // hls.js can resume on the first timeupdate before the pause event arrives.
        if (!video.paused) video.pause();
    }

    function togglePlayback() {
        if (video.paused) {
            video.removeEventListener('pause', finishPause);
            video.play().catch(() => {});
        } else {
            video.addEventListener('pause', finishPause, { once: true });
            video.pause();
        }
    }

    function syncAudioButton() {
        unmute.hidden = !audioOnly || !video.muted;
    }
    video.addEventListener('volumechange', syncAudioButton);
    unmute.addEventListener('click', () => {
        video.muted = false;
        if (video.paused) togglePlayback();
    });

    function switchSource(source) {
        if (Number.isFinite(video.duration)) resumePosition = video.currentTime;
        else if (video.duration === Infinity) resumePosition = -1;
        wantsPlay = !video.paused;
        video.autoplay = wantsPlay;
        if (source) preferredAudio = source.url;
        audioOnly = source;
        syncAudioButton();
        openHls(source ? source.url : url);
    }

    // Retain the original API: 0 enables auto, a height selects that resolution.
    // The menu uses level indices so equal heights with different bitrates stay selectable.
    window.updateQuality = function updateQuality(newQuality) {
        const hls = window.hls;
        if (!hls) return;
        let choice = String(newQuality);
        if (choice === '0') choice = 'auto';
        if (choice === 'low') choice = 'level:' + lowestLevel();
        if (/^\d+$/.test(choice)) {
            choice = 'level:' + levels.findIndex(level => level.height === Number(newQuality));
        }
        if (choice === 'audio') {
            if (audioOnly || !audioSources.length) return;
            const current = hls.audioTracks[hls.audioTrack];
            selected = choice;
            switchSource(audioSources.find(s => current && s.url === current.url) || audioSources[0]);
        } else {
            const index = choice === 'auto' ? -1 : Number(choice.split(':')[1]);
            if (choice !== 'auto' && (!/^level:\d+$/.test(choice) || !levels[index])) return;
            selected = choice;
            if (audioOnly) switchSource(null);
            else if (hls.loadingEnabled) hls.currentLevel = index;
            else hls.loadLevel = index;
        }
        quality.value = selected;
    };

    quality.addEventListener('change', () => {
        if (usingNative) video.videoTracks[Number(quality.value)].selected = true;
        else window.updateQuality(quality.value);
    });
    audio.addEventListener('change', () => {
        const index = Number(audio.value);
        const hls = window.hls;
        if (audioOnly) switchSource(audioSources[index]);
        else if (hls) {
            const track = hls.allAudioTracks[index];
            preferredAudio = track.url || '';
            hls.setAudioOption(track);
        } else if (video.audioTracks) {
            Array.from(video.audioTracks).forEach((track, i) => { track.enabled = i === index; });
        }
    });
    subtitles.addEventListener('change', () => {
        const choice = subtitles.value;
        const hls = window.hls;
        if (hls) {
            preferredSubtitle = choice;
            hls.subtitleDisplay = choice.startsWith('sub:');
            if (hls.subtitleDisplay) hls.setSubtitleOption(hls.allSubtitleTracks[Number(choice.slice(4))]);
            else hls.subtitleTrack = -1;
        }
        nativeCaptions().forEach((track, i) => {
            track.mode = choice === 'cc:' + i ? 'showing' : 'disabled';
        });
    });

    function releaseHls() {
        video.removeEventListener('pause', finishPause);
        const hls = window.hls;
        window.hls = null;
        if (hls) hls.destroy();
    }

    function useNative() {
        releaseHls();
        audioOnly = null;
        syncAudioButton();
        options(quality, [], '');
        options(audio, [], '');
        options(subtitles, [], '');
        if (!nativeHls) {
            error.hidden = false;
            return;
        }
        usingNative = true;
        video.src = url;
        video.addEventListener('error', () => { error.hidden = false; }, { once: true });
        video.addEventListener('loadedmetadata', () => {
            renderNativeVideo();
            renderTracks();
        });
        if (video.videoTracks) {
            for (const event of ['addtrack', 'removetrack', 'change']) {
                video.videoTracks.addEventListener(event, renderNativeVideo);
            }
        }
        if (wantsPlay) video.play().catch(() => {});
    }

    function startLoading(hls) {
        if (!hls.loadingEnabled && hls.levels.length) {
            hls.startLoad(resumePosition);
            resumePosition = -1;
        }
    }

    function openHls(source) {
        releaseHls();
        error.hidden = true;
        // Track IDs belong to the previous playlist until the new one is parsed.
        options(audio, [], '');
        options(subtitles, [], '');
        const hls = new Hls({
            liveDurationInfinity: true,
            lowLatencyMode: true,
            backBufferLength: 30,
            maxBufferLength: 30,
            maxMaxBufferLength: 60,
            autoStartLoad: false
        });
        window.hls = hls;
        const events = Hls.Events;
        hls.on(events.MANIFEST_LOADED, (_, data) => {
            if (!audioOnly) {
                collectAudioSources(data);
                renderQuality();
            }
        });
        hls.on(events.MANIFEST_PARSED, () => {
            if (!audioOnly) {
                levels = hls.levels;
                if (selected !== 'auto') {
                    const index = Number(selected.split(':')[1]);
                    if (levels[index]) hls.loadLevel = index;
                    else selected = 'auto';
                }
                // Restore language preferences when returning from an audio playlist.
                if (preferredAudio) {
                    const track = hls.allAudioTracks.find(t => t.url === preferredAudio);
                    if (track) hls.setAudioOption(track);
                }
                if (preferredSubtitle !== null) {
                    const sub = hls.allSubtitleTracks[Number(preferredSubtitle.split(':')[1])];
                    hls.subtitleDisplay = preferredSubtitle.startsWith('sub:') && !!sub;
                    if (hls.subtitleDisplay) hls.setSubtitleOption(sub);
                    else hls.subtitleTrack = -1;
                }
                renderQuality();
            }
            renderTracks();
            if (wantsPlay) {
                startLoading(hls);
                video.play().catch(() => {});
            }
        });
        for (const event of [events.AUDIO_TRACKS_UPDATED, events.AUDIO_TRACK_SWITCHED,
            events.SUBTITLE_TRACKS_UPDATED, events.SUBTITLE_TRACK_SWITCH]) {
            hls.on(event, renderTracks);
        }
        hls.on(events.ERROR, (_, data) => {
            if (!data.fatal) return;
            if (audioOnly) {
                selected = 'auto';
                switchSource(null);
            } else useNative();
        });
        hls.attachMedia(video);
        hls.loadSource(source);
    }

    video.addEventListener('play', () => {
        wantsPlay = true;
        const hls = window.hls;
        if (hls) startLoading(hls);
    });
    for (const tracks of [video.textTracks, video.audioTracks]) {
        if (!tracks) continue;
        for (const event of ['addtrack', 'removetrack', 'change']) tracks.addEventListener(event, renderTracks);
    }
    document.getElementById('center-playback').addEventListener('click', () => {
        menu.open = false;
        togglePlayback();
    });
    video.addEventListener('click', event => {
        // Leave the browser's media control bar to handle its own clicks.
        if (event.button !== 0 || event.offsetY > video.clientHeight - 42) return;
        event.preventDefault();
        menu.open = false;
        togglePlayback();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') menu.open = false;
        if (event.ctrlKey || event.altKey || event.metaKey || menu.contains(event.target) || event.target === unmute) return;
        switch (event.key.toLowerCase()) {
            case ' ': togglePlayback(); break;
            case 'm': video.muted = !video.muted; break;
            case 'f':
                if (document.fullscreenElement) document.exitFullscreen();
                else if (document.body.requestFullscreen) document.body.requestFullscreen();
                else if (video.webkitEnterFullscreen) video.webkitEnterFullscreen();
                break;
            case 'arrowup': video.volume = Math.min(1, video.volume + 0.1); break;
            case 'arrowdown': video.volume = Math.max(0, video.volume - 0.1); break;
            case 'arrowright': video.currentTime += 5; break;
            case 'arrowleft': video.currentTime = Math.max(0, video.currentTime - 5); break;
            default: return;
        }
        event.preventDefault();
    });
    window.addEventListener('pagehide', event => {
        if (!event.persisted) releaseHls();
    });
    if (window.MediaSource || window.ManagedMediaSource) {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/hls.js@latest';
        script.onload = () => window.Hls && Hls.isSupported() ? openHls(url) : useNative();
        script.onerror = useNative;
        document.head.appendChild(script);
    } else useNative();
})();

(() => {
    const video = document.getElementById('video');
    const url = video.dataset.src;
    let requested = video.autoplay;
    video.addEventListener('play', () => { requested = true; }, { once: true });
    if (video.canPlayType('application/vnd.apple.mpegurl')) {
        video.addEventListener('error', loadHls, { once: true });
        video.src = url;
    } else {
        loadHls();
    }

    function loadHls() {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/hls.js@latest';
        script.onload = () => {
            if (!window.Hls || !Hls.isSupported()) return;
            const hls = new Hls({
                liveDurationInfinity: true,
                lowLatencyMode: true,
                backBufferLength: 30,
                maxBufferLength: 30,
                maxMaxBufferLength: 60,
                autoStartLoad: requested
            });
            if (!requested) {
                video.addEventListener('play', () => hls.startLoad(), { once: true });
            }
            hls.loadSource(url);
            hls.attachMedia(video);
            if (requested && !video.autoplay) video.play().catch(() => {});
            window.addEventListener('pagehide', event => {
                if (!event.persisted) hls.destroy();
            });
        };
        document.head.appendChild(script);
    }

    document.addEventListener('keydown', event => {
        if (event.ctrlKey || event.altKey || event.metaKey) return;
        switch (event.key.toLowerCase()) {
            case ' ': video.paused ? video.play().catch(() => {}) : video.pause(); break;
            case 'm': video.muted = !video.muted; break;
            case 'f':
                if (document.fullscreenElement) document.exitFullscreen();
                else if (video.requestFullscreen) video.requestFullscreen();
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
})();

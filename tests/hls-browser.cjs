// Optional offline integration test. See the prerequisites in README.md.
const { test } = require('node:test');
const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { chromium } = require('playwright');

const root = path.resolve(__dirname, '..');
const testPort = process.env.MULTITV_TEST_PORT;
const base = 'http://127.0.0.1:' + (testPort || '54123') + '/';
const master = [
    '#EXTM3U',
    '#EXT-X-VERSION:4',
    '#EXT-X-MEDIA:TYPE=AUDIO,GROUP-ID="aud",NAME="Turkish",LANGUAGE="tr",DEFAULT=YES,AUTOSELECT=YES,URI="audio.m3u8"',
    '#EXT-X-MEDIA:TYPE=AUDIO,GROUP-ID="aud",NAME="English",LANGUAGE="en",DEFAULT=NO,AUTOSELECT=YES,URI="en.m3u8"',
    '#EXT-X-MEDIA:TYPE=SUBTITLES,GROUP-ID="subs",NAME="Turkish",LANGUAGE="tr",DEFAULT=NO,AUTOSELECT=YES,URI="tr-subs.m3u8"',
    '#EXT-X-MEDIA:TYPE=SUBTITLES,GROUP-ID="subs",NAME="English",LANGUAGE="en",DEFAULT=NO,AUTOSELECT=YES,URI="en-subs.m3u8"',
    '#EXT-X-STREAM-INF:BANDWIDTH=180000,RESOLUTION=256x144,CODECS="avc1.42c01e,mp4a.40.2",AUDIO="aud",SUBTITLES="subs"',
    '144.m3u8',
    '#EXT-X-STREAM-INF:BANDWIDTH=600000,RESOLUTION=640x360,CODECS="avc1.42c01e,mp4a.40.2",AUDIO="aud",SUBTITLES="subs"',
    '360.m3u8',
    '#EXT-X-STREAM-INF:BANDWIDTH=750000,RESOLUTION=640x360,CODECS="avc1.42c01e,mp4a.40.2",AUDIO="aud",SUBTITLES="subs"',
    '360b.m3u8',
    ''].join('\n');
const mixed = [
    '#EXTM3U',
    '#EXT-X-STREAM-INF:BANDWIDTH=180000,RESOLUTION=256x144,CODECS="avc1.42c01e,mp4a.40.2"',
    '144.m3u8',
    '#EXT-X-STREAM-INF:BANDWIDTH=64000,CODECS="mp4a.40.2"',
    'audio.m3u8',
    ''].join('\n');

function generateMedia(dir, name, size, bitrate) {
    const input = size ? ['-f', 'lavfi', '-i', 'testsrc2=size=' + size + ':rate=12'] : [];
    const output = size ? ['-c:v', 'libx264', '-preset', 'ultrafast', '-profile:v', 'baseline',
        '-pix_fmt', 'yuv420p', '-b:v', bitrate, '-g', '24', '-sc_threshold', '0'] : [];
    execFileSync('ffmpeg', ['-loglevel', 'error', '-nostdin', ...input,
        '-f', 'lavfi', '-i', 'sine=frequency=440:sample_rate=48000', '-t', '24',
        ...output, '-c:a', 'aac', '-b:a', '48k', '-f', 'hls', '-hls_time', '2',
        '-hls_list_size', '0', '-hls_segment_filename', name + '_%02d.ts', name + '.m3u8'], { cwd: dir });
}

function render(file, query) {
    return execFileSync(process.env.PHP_BINARY || 'php', ['-n', '-r',
        'parse_str($argv[1], $_GET); require $argv[2];', query, file], { cwd: root, encoding: 'utf8' });
}

// Exercise real browser CORS checks with synthetic NTV playlists and local media.
async function checkNtvPlaylists(page, dir) {
    const source = 'https://dogus.daioncdn.net/ntv/ntv.m3u8?app=ntv_web';
    const player = base + 'm3u8?autoplay=0&streamUrl=' + encodeURIComponent(source);
    const match = url => url.hostname === 'dogus.daioncdn.net' || url.hostname === 'media.invalid'
        || (url.pathname === '/m3u8.php' && url.searchParams.has('ntv'));
    let blocked;
    let requests;
    await page.route(match, route => {
        const url = new URL(route.request().url());
        const headers = { 'Access-Control-Allow-Origin': '*' };
        if (url.hostname === 'media.invalid') {
            requests.push('media');
            return route.fulfill({ headers, contentType: 'video/mp2t',
                body: fs.readFileSync(path.join(dir, path.basename(url.pathname))) });
        }
        const local = url.searchParams.has('ntv');
        const level = local ? url.searchParams.get('ntv') : url.pathname.split('_')[1]?.split('.')[0] || 'master';
        requests.push((local ? 'local:' : 'direct:') + level);
        if (!local && level === blocked) headers['Access-Control-Allow-Origin'] = 'https://other.invalid';
        if (!local && blocked === 'forbidden') return route.fulfill({ status: 403, headers });
        const body = level === 'master' ? '#EXTM3U\n' + [144, 360].map(height =>
            '#EXT-X-STREAM-INF:BANDWIDTH=' + (height * 1000) + ',RESOLUTION=' + (height === 144 ? '256x144' : '640x360') +
            '\n' + (local ? 'm3u8.php?ntv=' + height + 'p' : 'ntv_' + height + 'p.m3u8') + '\n'
        ).join('') : fs.readFileSync(path.join(dir, parseInt(level, 10) + '.m3u8'), 'utf8')
            .replace(/^(\d+_\d+\.ts)/gm, 'https://media.invalid/$1');
        return route.fulfill({ headers, contentType: 'application/vnd.apple.mpegurl', body });
    });
    for (blocked of ['none', 'master', '144p', 'forbidden']) {
        requests = [];
        await page.goto(player);
        if (blocked === 'forbidden') {
            await page.waitForSelector('#playback-error');
            assert.deepEqual(requests, ['direct:master'], 'A readable HTTP rejection must not trigger the relay');
            continue;
        }
        await page.waitForFunction(() => window.hls?.levels.length === 2);
        assert.equal(requests.includes('media'), false, 'No video request before play');
        await page.evaluate(() => {
            window.updateQuality(144);
            // Reloading the playlist can interrupt this initial play request.
            video.play().catch(() => {});
        });
        await page.waitForFunction(() => !video.paused && video.videoHeight === 144 && video.currentTime > 0.1);
        assert.equal(await page.evaluate(() => hls.manualLevel), 0);
        await page.evaluate(() => window.updateQuality(360));
        await page.waitForFunction(() => video.videoHeight === 360);
        assert.equal(requests.filter(r => r === 'direct:master').length, 1);
        assert.equal(requests.filter(r => r === 'local:master').length, blocked === 'none' ? 0 : 1);
        assert.ok(requests.includes((blocked === 'none' ? 'direct:' : 'local:') + '360p'));
        assert.ok(requests.includes('media'));
    }
    await page.unroute(match);
}

test('HLS playback, manual quality, tracks and audio-only traffic', async t => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'multitv-hls-'));
    t.after(() => {
        for (const file of fs.readdirSync(dir)) {
            if (/^(144|360|audio)(_\d+\.ts|\.m3u8)$/.test(file)) fs.unlinkSync(path.join(dir, file));
        }
        fs.rmdirSync(dir);
    });
    generateMedia(dir, '144', '256x144', '120k');
    generateMedia(dir, '360', '640x360', '600k');
    generateMedia(dir, 'audio');
    const browser = await chromium.launch({ channel: 'chrome' });
    t.after(() => browser.close());
    const page = await browser.newPage({ viewport: { width: 460, height: 260 }, serviceWorkers: 'block' });
    page.setDefaultTimeout(10000);
    page.setDefaultNavigationTimeout(30000);
    const errors = [];
    const segments = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        const file = url.pathname.slice(1);
        if (url.origin !== new URL(base).origin) {
            if (route.request().resourceType() === 'script') errors.push('External script: ' + url.href);
            return route.abort();
        }
        // With Compose, exercise the real HTTP routes and static files. Keep media fixtures local.
        if (testPort && (file === 'm3u8' || file === 'index' || file.startsWith('assets/'))) {
            return route.continue();
        }
        if (process.env.HLS_JS_PATH && /^assets\/js\/hls-[\d.]+\.min\.js$/.test(file)) {
            return route.fulfill({ path: process.env.HLS_JS_PATH, contentType: 'application/javascript' });
        }
        if (file === 'm3u8' || file === 'index') {
            return route.fulfill({ contentType: 'text/html', body: render(file + '.php', url.search.slice(1)) });
        }
        if (file.startsWith('assets/')) return route.fulfill({ path: path.join(root, file) });
        if (file === 'cue.vtt') {
            return route.fulfill({ contentType: 'text/vtt', body: 'WEBVTT\n\n00:00:00.000 --> 00:00:23.000\nDemo subtitles\n\n' });
        }
        if (file.endsWith('.m3u8')) {
            const playlists = {
                'master.m3u8': master,
                'mixed.m3u8': mixed,
                'live.m3u8': fs.readFileSync(path.join(dir, '144.m3u8'), 'utf8').replace('#EXT-X-ENDLIST', ''),
                'en.m3u8': fs.readFileSync(path.join(dir, 'audio.m3u8')),
                '360b.m3u8': fs.readFileSync(path.join(dir, '360.m3u8'))
            };
            const body = file.endsWith('subs.m3u8')
                ? '#EXTM3U\n#EXT-X-TARGETDURATION:24\n#EXTINF:24.0,\ncue.vtt\n#EXT-X-ENDLIST\n'
                : playlists[file] || fs.readFileSync(path.join(dir, file));
            return route.fulfill({ contentType: 'application/vnd.apple.mpegurl', body });
        }
        if (file.endsWith('.ts')) {
            segments.push(file);
            const body = fs.readFileSync(path.join(dir, file));
            await new Promise(resolve => setTimeout(resolve, 80));
            return route.fulfill({ body, contentType: 'video/mp2t' });
        }
        return route.fulfill({ status: 204 });
    });

    await page.goto(base + 'm3u8?autoplay=0&channelName=Demo&streamUrl=' + encodeURIComponent(base + 'master.m3u8'));
    await page.waitForFunction(() => window.hls?.levels.length === 3);
    assert.equal(segments.length, 0);
    assert.equal(await page.evaluate(() => video.controls), false);
    assert.equal(await page.locator('#center-playback').isVisible(), true);
    assert.equal(await page.locator('#go-live').isVisible(), false);
    await page.locator('summary').click();
    assert.equal(await page.locator('#quality option').count(), 5);
    await page.selectOption('#quality', 'level:0');
    await page.locator('summary').click();
    await page.mouse.click(200, 110);
    await page.waitForFunction(() => video.currentTime > 0.15 && video.videoHeight === 144);
    assert.ok(!segments.some(name => name.startsWith('360_')));
    assert.equal(await page.locator('#resolution').innerText(), '144p');
    assert.equal(await page.locator('#clock').isVisible(), true);
    // A slow first segment can outlast the auto-hide timer. Move the pointer
    // over the bar before clicking, just as a viewer would.
    await page.mouse.move(55, 238);
    await page.locator('#mute-toggle').click();
    await page.waitForFunction(() => !video.muted);
    await page.waitForSelector('.channel-name .equalizer');
    await page.locator('#volume').fill('30');
    assert.equal(await page.evaluate(() => video.volume), 0.3);
    await page.keyboard.press('m');
    await page.waitForFunction(() => video.muted);
    await page.waitForSelector('.channel-name .equalizer', { state: 'hidden' });
    await page.locator('#play-toggle').click();
    await page.waitForFunction(() => video.paused);
    await page.locator('#seek').fill('500');
    await page.waitForFunction(() => Math.abs(video.currentTime - video.duration / 2) < 0.1);
    await page.locator('#center-playback').click();
    await page.waitForFunction(() => !video.paused && !video.seeking);
    await page.locator('#fullscreen-toggle').click();
    await page.waitForFunction(() => document.fullscreenElement === document.body);
    await page.keyboard.press('f');
    await page.waitForFunction(() => !document.fullscreenElement);
    await page.mouse.click(200, 110);
    await page.waitForFunction(() => video.paused);
    await page.mouse.click(200, 110);
    await page.waitForFunction(() => !video.paused);
    await page.locator('summary').click();
    await page.selectOption('#audio-track', '1');
    await page.waitForFunction(() => hls.audioTrack === 1);
    await page.selectOption('#subtitle-track', 'sub:1');
    await page.waitForFunction(() => hls.subtitleTrack === 1 && [...video.textTracks].some(t => t.cues?.length));
    await page.selectOption('#subtitle-track', 'off');
    await page.waitForFunction(() => hls.subtitleTrack === -1);
    await page.selectOption('#quality', 'level:2');
    await page.waitForFunction(() => hls.manualLevel === 2 && video.videoHeight === 360);
    await page.evaluate(() => window.updateQuality(144));
    await page.waitForFunction(() => hls.manualLevel === 0);
    await page.evaluate(() => window.updateQuality(0));
    await page.waitForFunction(() => hls.autoLevelEnabled);
    await page.selectOption('#subtitle-track', 'sub:1');
    await page.waitForFunction(() => hls.subtitleTrack === 1);
    await page.selectOption('#quality', 'audio');
    const start = segments.length;
    await page.waitForFunction(() => hls.url.endsWith('en.m3u8') && video.currentTime > 0 && video.videoHeight === 0);
    await page.locator('summary').click();
    assert.equal(await page.locator('#audio-screen').isVisible(), true);
    assert.equal(await page.locator('#pip-toggle').isVisible(), false);
    await page.locator('#unmute-audio').click();
    assert.equal(await page.evaluate(() => video.muted), false);
    await page.locator('summary').click();
    await page.selectOption('#audio-track', '0');
    await page.waitForFunction(() => hls.url.endsWith('audio.m3u8') && !video.paused && video.currentTime > 0);
    assert.ok(segments.length > start && segments.slice(start).every(name => name.startsWith('audio_')));
    await page.selectOption('#quality', 'level:0');
    await page.waitForFunction(() => video.videoHeight === 144 && hls.manualLevel === 0
        && hls.audioTrack === 0 && hls.subtitleTrack === 1 && !video.paused);
    assert.equal(await page.locator('#audio-screen').isVisible(), false);

    // Some streams provide an audio-only variant instead of an alternate audio group.
    await page.goto(base + 'm3u8?autoplay=0&streamUrl=' + encodeURIComponent(base + 'mixed.m3u8'));
    await page.waitForFunction(() => window.hls?.levels.length);
    const beforePlay = segments.length;
    await page.locator('summary').click();
    await page.selectOption('#quality', 'audio');
    await page.waitForFunction(() => hls.url.endsWith('audio.m3u8') && hls.levels.length);
    assert.equal(segments.length, beforePlay);
    await page.locator('summary').click();
    await page.locator('#unmute-audio').click();
    await page.waitForFunction(() => !video.paused && video.currentTime > 0.15 && video.videoHeight === 0);
    assert.ok(segments.length > beforePlay && segments.slice(beforePlay).every(name => name.startsWith('audio_')));

    await page.setViewportSize({ width: 235, height: 132 });
    await page.goto(base + 'm3u8?autoplay=0&streamUrl=' + encodeURIComponent(base + '144.m3u8'));
    await page.waitForFunction(() => window.hls?.levels.length);
    assert.equal(await page.locator('#quality option[value="audio"]').count(), 0);
    await page.mouse.click(117, 66);
    await page.waitForFunction(() => video.currentTime > 0 && !video.paused);
    await page.mouse.click(117, 66);
    await page.waitForFunction(() => video.paused);

    // Live controls use the moving seekable range, not video.duration (Infinity).
    await page.goto(base + 'm3u8?lang=tr&channelName=Demo&streamUrl=' + encodeURIComponent(base + 'live.m3u8'));
    await page.waitForFunction(() => video.duration === Infinity && video.currentTime > 1 && video.seekable.length);
    await page.mouse.move(100, 45);
    await page.waitForSelector('#go-live');
    assert.equal(await page.locator('#clock').isVisible(), false);
    assert.equal(await page.locator('#go-live').innerText(), 'CANLI');
    await page.locator('#seek').fill('200');
    await page.waitForSelector('#go-live.behind');
    await page.locator('#go-live').click();
    await page.waitForFunction(() => video.currentTime >= hls.liveSyncPosition - 2);
    await page.mouse.move(80, 50);
    await page.waitForSelector('body.idle');
    await page.mouse.move(100, 50);
    await page.waitForSelector('body:not(.idle)');
    for (const width of [235, 320, 390, 408, 800]) {
        await page.setViewportSize({ width, height: Math.round(width * 9 / 16) });
        assert.ok(await page.evaluate(() => {
            const rect = document.getElementById('fullscreen-toggle').getBoundingClientRect();
            return rect.right <= innerWidth && rect.bottom <= innerHeight;
        }), 'Controls fit a ' + width + 'px tile');
    }

    await checkNtvPlaylists(page, dir);
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(base + 'index?channelSize=16&lang=tr');
    const channels = await page.evaluate(() => window.channelList);
    for (const name of ['NTV', 'TRT Haber', 'Halk TV']) {
        assert.match(channels[name].m3u8, /^https:\/\/.+\.m3u8/);
        assert.equal(channels[name].channelId, undefined);
    }
    assert.equal(channels['Halk Televizyonu'].username, 'halktelevizyonucom');
    assert.equal(channels['Haber Global'].username, 'haberglobal');
    const toggles = await page.locator('.side-toggle').evaluateAll(buttons => buttons.map(button => {
        const { width, height, top, right } = button.getBoundingClientRect();
        const { color, backgroundColor, borderRadius } = getComputedStyle(button);
        return { width, height, top, right, color, backgroundColor, borderRadius };
    }));
    const [{ top: listTop, ...listStyle }, { top: settingsTop, ...settingsStyle }] = toggles;
    assert.deepEqual(settingsStyle, listStyle);
    assert.ok(settingsTop >= listTop + listStyle.height);
    await page.locator('.msk-optionsButton').click();
    await page.waitForSelector('#sortable .reorder');
    assert.equal(await page.locator('.channel-columns span').count(), 5);
    assert.deepEqual(await page.evaluate(() => window.channelList), channels);
    assert.equal(await page.locator('#sortable [name="su[]"]').first().inputValue(), channels.NTV.m3u8);
    await page.waitForSelector('#offcanvasRight.show:not(.showing)');
    assert.equal(await page.locator('.channel-row').count(), 16);
    for (const width of [320, 390, 768, 900, 1280]) {
        await page.setViewportSize({ width, height: 800 });
        const panel = await page.evaluate(() => {
            const body = document.querySelector('.offcanvas-body');
            const columns = document.querySelector('.channel-columns');
            const fields = [...document.querySelectorAll('.channel-row .form-control')];
            const url = document.querySelector('textarea[name="su[]"]');
            return {
                fits: body.scrollWidth <= body.clientWidth && fields.every(el => el.clientWidth >= 150),
                wrapped: url.scrollHeight <= url.clientHeight + 1,
                headings: columns.clientHeight > 0,
                labels: !!document.querySelector('.channel-row label span').clientHeight,
                overlap: body.getBoundingClientRect().bottom > document.querySelector('.editor-actions').getBoundingClientRect().top
            };
        });
        assert.deepEqual(panel, { fits: true, wrapped: true, headings: width >= 900,
            labels: width < 900, overlap: false }, 'Channel editor at ' + width + 'px');
    }
    await page.locator('#add').click();
    const row = page.locator('.channel-row').last();
    await row.locator('[name="cn[]"]').fill('Test stream');
    await row.locator('[name="su[]"]').fill(base + 'live.m3u8');
    await row.locator('.reorder').press('ArrowUp');
    const form = await page.evaluate(() => {
        const data = new FormData(document.getElementById('channel-editor'));
        return [data.getAll('cn[]')[15], data.getAll('su[]')[15], data.getAll('su[]')[0]];
    });
    assert.deepEqual(form, ['Test stream', base + 'live.m3u8', channels.NTV.m3u8]);
    // Catalog selection must not start hidden channels or reload other players.
    await page.goto(base + 'index?channelSize=4&lang=tr&autoplay=0');
    await page.setViewportSize({ width: 1280, height: 800 });
    const grid = page.locator('#screen-grid');
    const target = index => grid.locator('.screen-target[data-index="' + index + '"]');
    const firstFrame = await grid.locator('iframe[title="NTV"]').elementHandle();
    const search = page.locator('#picker-search');
    const entries = page.locator('.picker-entry:visible');
    assert.equal(await entries.count(), 0);
    await page.locator('#picker-toggle').click();
    assert.equal(await grid.locator('iframe').count(), 4);
    assert.ok(await entries.count() > 52);
    await search.fill('not-a-channel');
    assert.equal(await page.locator('#picker-empty').isVisible(), true);
    await search.fill('fatih altayli');
    assert.equal(await entries.count(), 1);
    await entries.first().dragTo(target(1), { steps: 10 });
    assert.equal(await target(1).textContent(), 'Fatih Altaylı');
    assert.equal(await page.locator('#picker-selection').isVisible(), false);
    const embed = await grid.locator('iframe[title="Fatih Altaylı"]').getAttribute('src');
    assert.match(embed, /^embed\?/);
    assert.equal(new URL(embed, base).searchParams.get('autoplay'), '0');
    await target(0).dragTo(target(1), { steps: 12 });
    assert.equal(await target(1).textContent(), 'NTV');
    assert.ok(await firstFrame.evaluate(frame => frame.isConnected));
    await page.locator('#picker-done').click();
    await page.reload();
    assert.deepEqual(await page.evaluate(() => Object.keys(window.channelList)),
        ['Fatih Altaylı', 'NTV', 'TRT Haber', 'A Haber']);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.locator('.msk-optionsButton').click();
    await page.locator('#open-picker').click();
    await page.waitForSelector('#channel-picker');
    await page.locator('#picker-category').selectOption('belediye');
    assert.equal(await entries.first().textContent(), 'Ankara Büyükşehir Belediyesi');
    await entries.first().click();
    await target(0).click();
    assert.equal(await target(0).textContent(), 'Ankara Büyükşehir Belediyesi');
    await page.locator('#picker-category').selectOption('haber');
    await search.fill('Halk TV');
    await entries.first().press('Enter');
    await target(3).press('Enter');
    const hlsUrl = await grid.locator('iframe[title="Halk TV"]').getAttribute('src');
    assert.equal(new URL(hlsUrl, base).searchParams.get('streamUrl'), channels['Halk TV'].m3u8);
    assert.equal(await page.locator('#sortable [name="su[]"]').nth(3).inputValue(), channels['Halk TV'].m3u8);
    await page.keyboard.press('Escape');
    assert.equal(await page.locator('#channel-picker').isVisible(), false);
    assert.equal(await grid.locator('.screen-target:visible').count(), 0);
    await page.locator('.msk-optionsButton').click();
    const pendingUrl = page.url();
    await page.locator('[data-type="partiler"]').click();
    await page.locator('[data-size="9"]').click();
    await page.locator('[data-type="haber"]').click();
    assert.equal(await page.locator('#sortable .channel-row').count(), 9);
    assert.equal(page.url(), pendingUrl);
    assert.equal(await page.locator('#sortable [name="cn[]"]').first().inputValue(), 'Ankara Büyükşehir Belediyesi');

    // A short custom list can fill unused slots up to its chosen screen count.
    await page.goto(base + 'index?channelSize=4&lang=tr&cn[]=Demo&cu[]=demo');
    await page.locator('#picker-toggle').click();
    await search.fill('NTV');
    await entries.first().click();
    await grid.locator('.add-screen .screen-target').click();
    assert.deepEqual(await page.evaluate(() => Object.keys(window.channelList)), ['Demo', 'NTV']);
    await page.locator('#picker-done').click();

    // Settings are a draft. The main document and unchanged players survive a save.
    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto(base + 'index?channel=4&lang=tr&autoplay=0');
    const initial = page.url();
    const ntv = await grid.locator('iframe[title="NTV"]').elementHandle();
    const rows = page.locator('#sortable .channel-row');
    const openSettings = async () => {
        await page.locator('.msk-optionsButton').click();
        await page.waitForSelector('#offcanvasRight.show:not(.showing)');
    };
    const saveSettings = async () => {
        await page.locator('.save-settings').click();
        await page.waitForSelector('#offcanvasRight', { state: 'hidden' });
    };
    const names = () => page.evaluate(() => Object.keys(window.channelList));
    const original = await names();
    await page.evaluate(() => { window.originalDocument = document; });
    await openSettings();
    await page.locator('[data-type="belediye"]').click();
    await page.locator('[data-size="9"]').click();
    assert.equal(await rows.count(), 9);
    assert.equal(await rows.first().locator('input').first().inputValue(), 'Ankara Büyükşehir Belediyesi');
    assert.equal(page.url(), initial);
    assert.deepEqual(await names(), original);
    await page.keyboard.press('Escape');
    await page.waitForSelector('#offcanvasRight', { state: 'hidden' });
    await openSettings();
    assert.equal(await rows.count(), 4);
    await page.locator('[data-size="9"]').click();
    await saveSettings();
    assert.equal((await names()).length, 9);
    assert.ok(await ntv.evaluate(frame => frame.isConnected));
    const params = new URL(page.url()).searchParams;
    assert.equal(params.get('channelSize'), '9');
    assert.equal(params.get('lang'), 'tr');
    assert.equal(params.get('autoplay'), '0');
    assert.ok(!params.has('cn[]') && !params.has('layout') && !params.has('channel'));

    await openSettings();
    await page.locator('#add').click();
    assert.equal(await rows.count(), 10);
    await rows.last().locator('.remove-channel').click();
    assert.equal(await rows.count(), 9);
    await rows.nth(1).locator('.remove-channel').click();
    await page.locator('#add').click();
    await rows.last().locator('input').first().fill('Incomplete');
    await page.locator('.save-settings').click();
    await page.waitForSelector('#settings-error');
    assert.equal((await names()).length, 9);
    await rows.last().locator('input').first().fill('');
    await page.locator('[data-size="4"]').click();
    await saveSettings();
    assert.deepEqual(await names(), ['NTV', 'TRT Haber', 'A Haber', 'TV 100']);
    assert.equal(new URL(page.url()).searchParams.getAll('cn[]').length, 8);
    assert.ok(await ntv.evaluate(frame => frame.isConnected));

    // Drop onto another list row, then swap two active rows without restarting them.
    await page.locator('#picker-toggle').click();
    const active = page.locator('#picker-active .picker-entry');
    const other = page.locator('#picker-others .picker-entry');
    assert.equal(await active.count(), 4);
    assert.equal(await other.filter({ hasText: /^NTV$/ }).count(), 0);
    await other.filter({ hasText: /^Halk TV$/ }).dragTo(active.nth(1), { steps: 12 });
    assert.equal(await target(1).textContent(), 'Halk TV');
    await active.first().dragTo(active.nth(1), { steps: 12 });
    assert.equal(await active.nth(1).textContent(), 'NTV2');
    await active.nth(2).dragTo(other.filter({ hasText: /^Haber Global$/ }), { steps: 12 });
    assert.equal(await target(2).textContent(), 'Haber Global');
    assert.ok(await ntv.evaluate(frame => frame.isConnected));
    await page.locator('#picker-done').click();
    await openSettings();
    await page.locator('[data-type="belediye"]').click();
    await saveSettings();
    assert.equal((await names())[0], 'Ankara Büyükşehir Belediyesi');
    assert.ok(await page.evaluate(() => window.originalDocument === document));
    assert.ok(!new URL(page.url()).searchParams.has('cn[]'));
    const savedNames = await names();
    // Network failure must leave the edited rows open for a retry.
    await openSettings();
    await page.locator('[data-type="haber"]').click();
    await page.route('**/*layout=json*', route => route.abort(), { times: 1 });
    await page.locator('.save-settings').click();
    await page.waitForSelector('#settings-error');
    assert.deepEqual(await names(), savedNames);
    assert.equal(await page.locator('.save-settings').isEnabled(), true);
    await page.keyboard.press('Escape');
    await page.waitForSelector('#offcanvasRight', { state: 'hidden' });
    await page.reload();
    assert.deepEqual(await names(), savedNames);
    assert.deepEqual(errors, []);
});

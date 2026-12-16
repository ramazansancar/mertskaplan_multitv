<button id="picker-toggle" class="side-toggle" type="button" aria-expanded="false" aria-controls="channel-picker"
        aria-label="<?=$i18n['channel-list']?>" title="<?=$i18n['channel-list']?>">
    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <path d="M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1"/>
    </svg>
    <span><?=$i18n['channel-list']?></span>
</button>
<aside id="channel-picker" hidden aria-labelledby="picker-title"
       data-screen="<?=$i18n['screen']?>" data-target="<?=$i18n['picker-target']?>"
       data-mute="<?=$mute?>">
    <header>
        <h2 id="picker-title"><?=$i18n['channel-list']?> <span id="picker-count"></span></h2>
        <button type="button" id="picker-close" class="btn-close btn-close-white" aria-label="<?=$i18n['close']?>"></button>
    </header>
    <div class="picker-filters">
        <input id="picker-search" type="search" placeholder="<?=$i18n['channel-search']?>" aria-label="<?=$i18n['channel-search']?>" autocomplete="off">
        <select id="picker-category" aria-label="<?=$i18n['channel-type']?>">
            <option value=""><?=$i18n['all-channels']?></option>
            <?php foreach ($catalog as $category => $entries): ?>
                <option value="<?=$category?>"><?=$i18n[$category]?></option>
            <?php endforeach; ?>
            <option value="custom" hidden><?=$i18n['custom']?></option>
        </select>
    </div>
    <div class="picker-hint" role="status">
        <span id="picker-help"><?=$i18n['picker-help']?></span>
        <button type="button" id="picker-selection" hidden></button>
    </div>
    <div id="picker-list">
        <section>
            <h3><?=$i18n['on-screen']?> <span id="picker-active-count"></span></h3>
            <div id="picker-active" class="picker-rows"></div>
        </section>
        <section>
            <h3><?=$i18n['other-channels']?> <span id="picker-other-count"></span></h3>
            <div id="picker-others" class="picker-rows"></div>
        </section>
    </div>
    <p id="picker-empty" hidden><?=$i18n['picker-empty']?></p>
    <footer>
        <span><?=$i18n['picker-saved']?></span>
        <button id="picker-done" type="button"><?=$i18n['picker-done']?></button>
    </footer>
    <script type="application/json" id="channel-catalog"><?=Security::jsonForHtml($catalog)?></script>
</aside>

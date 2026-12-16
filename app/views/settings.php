<button class="msk-optionsButton btn btn-dark position-fixed rounded-0 position-absolute top-50 end-0 translate-middle-y" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight" aria-controls="offcanvasRight" aria-label="<?php echo $i18n['settings']; ?>">
    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
        <path d="M9.405 1.05c-.413-1.4-2.397-1.4-2.81 0l-.1.34a1.464 1.464 0 0 1-2.105.872l-.31-.17c-1.283-.698-2.686.705-1.987 1.987l.169.311c.446.82.023 1.841-.872 2.105l-.34.1c-1.4.413-1.4 2.397 0 2.81l.34.1a1.464 1.464 0 0 1 .872 2.105l-.17.31c-.698 1.283.705 2.686 1.987 1.987l.311-.169a1.464 1.464 0 0 1 2.105.872l.1.34c.413 1.4 2.397 1.4 2.81 0l.1-.34a1.464 1.464 0 0 1 2.105-.872l.31.17c1.283.698 2.686-.705 1.987-1.987l-.169-.311a1.464 1.464 0 0 1 .872-2.105l.34-.1c1.4-.413 1.4-2.397 0-2.81l-.34-.1a1.464 1.464 0 0 1-.872-2.105l.17-.31c.698-1.283-.705-2.686-1.987-1.987l-.311.169a1.464 1.464 0 0 1-2.105-.872l-.1-.34zM8 10.93a2.929 2.929 0 1 1 0-5.86 2.929 2.929 0 0 1 0 5.858z"/>
    </svg>
    <span class="d-none"><?php echo $i18n['settings']; ?></span>
</button>
<div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="offcanvasRight" aria-labelledby="offcanvasRightLabel" data-bs-scroll="true" >
    <div class="offcanvas-header">
        <h4 class="offcanvas-title" id="offcanvasRightLabel">
            <svg version="1.0" xmlns="http://www.w3.org/2000/svg" width="22" height="36" viewBox="0 0 512 512" preserveAspectRatio="xMidYMid meet" style="vertical-align: top;">
                <g transform="translate(0,512) scale(0.100000,-0.100000)" fill="#fff"><path d="M1954 5101 c-69 -31 -111 -106 -101 -180 3 -23 78 -167 201 -385 108 -192 196 -352 196 -357 0 -4 -282 -10 -627 -11 -618 -3 -629 -3 -693 -25 -210 -72 -376 -248 -437 -463 -17 -62 -18 -141 -18 -1590 0 -1701 -5 -1573 70 -1725 85 -173 260 -310 450 -350 104 -22 3025 -22 3129 0 241 51 437 240 503 485 17 61 18 166 18 1590 0 1449 -1 1528 -18 1590 -66 231 -248 413 -473 470 -73 19 -111 20 -681 20 -343 0 -603 4 -603 9 0 5 88 166 197 357 219 389 224 402 181 484 -55 107 -185 132 -269 52 -25 -25 -101 -150 -224 -369 -103 -183 -191 -333 -195 -333 -4 0 -92 150 -195 333 -103 182 -201 347 -218 365 -51 52 -122 65 -193 33z m2139 -1301 c75 -28 130 -79 167 -153 l30 -62 -2 -1510 c-3 -1458 -4 -1511 -22 -1545 -38 -71 -77 -109 -144 -142 l-67 -33 -1495 0 -1495 0 -67 33 c-67 33 -106 71 -144 142 -18 34 -19 87 -22 1545 l-2 1510 30 62 c36 73 92 125 164 152 50 19 88 20 1533 20 1460 1 1483 1 1536 -19z"/>
                <path d="M2500 2505 c-152 -56 -990 -432 -1013 -454 -41 -38 -57 -73 -57 -128 0 -62 33 -121 85 -151 72 -42 113 -31 430 107 154 68 315 138 358 157 l77 33 0 -122 c0 -141 10 -185 50 -231 40 -45 79 -60 143 -54 46 5 426 164 982 412 98 44 135 92 135 176 0 113 -105 198 -208 170 -22 -5 -194 -77 -383 -160 -189 -82 -346 -150 -350 -150 -4 0 -9 62 -11 138 -3 122 -6 141 -26 177 -48 80 -130 111 -212 80z"/></g>
            </svg>
            <span>Multi TV | <?php echo $i18n['settings']; ?></span></h4>
        <div>
            <button type="button" class="btn-fullsc btn-close-white" data-bs-dismiss="offcanvas" id="fullscreen" aria-label="<?=Security::html($i18n['fullscreen'])?>"></button>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="<?=Security::html($i18n['close'])?>"></button>
        </div>
    </div>
    <div class="offcanvas-body">
        <h5>Yayın Tipi</h5>
        <div class="btn-group w-100" role="group" aria-label="<?php echo $i18n['settings']; ?>">
            <a type="button" class="btn btn-outline-info rounded-0<?=$type === 'haber' ? ' active' : ''?>" href="?type=haber">Haber</a>
            <a type="button" class="btn btn-outline-info rounded-0<?=$type === 'politikaci' ? ' active' : ''?>" href="?type=politikaci">Politikacı</a>
            <a type="button" class="btn btn-outline-info rounded-0<?=$type === 'partiler' ? ' active' : ''?>" href="?type=partiler">Partiler</a>
            <a type="button" class="btn btn-outline-info rounded-0<?=$type === 'belediye' ? ' active' : ''?>" href="?type=belediye">Belediye</a>
        </div>

        <h2 class="h5"><?php echo $i18n['number-of-channels']; ?></h2>
        <div class="btn-group w-100" role="group" aria-label="<?php echo $i18n['settings']; ?>">
            <?php foreach ([4, 9, 16, 25, 30, 40, 500] as $count): ?>
                <a class="btn btn-outline-light rounded-0<?=$channelSize === $count ? ' active' : ''?>" href="?channelSize=<?=$count?>" rel="alternate"><?=$count === 500 ? 'Tümü' : $count?></a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="">
            <div class="form-check form-switch mt-4">
                <input type="hidden" value="off" name="autoplay">
                <input class="form-check-input" type="checkbox" role="switch" id="autoplay" name="autoplay"<?=$autoplay ? ' checked' : ''?>>
                <label class="form-check-label" for="autoplay"><?=$i18n['auto-play']?></label>
            </div>
            <input type="hidden" name="channelSize" value="<?=$channelSize?>">
            <?php if (isset($_GET['lang'])): ?>
                <input type="hidden" name="lang" value="<?=$lang?>">
            <?php endif; ?>

            <h2 class="mt-4 h5"><?=$i18n['change-channels']?></h2>
            <span class="form-text">YouTube kanal kimliği, kullanıcı adı veya M3U8 yayın adresi girin.</span>
            <script type="application/json" id="channel-data"><?=Security::jsonForHtml($settings)?></script>
            <template id="channel-row">
                <div class="input-group mt-1">
                    <input aria-label="<?=Security::html($i18n['channel-name'])?>" placeholder="<?=Security::html($i18n['channel-name'])?>" name="cn[]" class="form-control rounded-0">
                    <button type="button" class="reorder btn btn-light rounded-0" aria-label="Sırala" title="Sürükleyin veya yukarı ve aşağı ok tuşlarını kullanın">↕</button>
                    <input aria-label="M3U8" placeholder="M3U8" name="su[]" class="form-control rounded-0">
                    <input aria-label="YouTube @" placeholder="YouTube @" name="cu[]" class="form-control rounded-0">
                    <input aria-label="YouTube ID" placeholder="YouTube ID" name="ci[]" class="form-control rounded-0">
                </div>
            </template>
            <div class="channel-columns" aria-hidden="true">
                <span><?=$i18n['column-name']?></span>
                <span></span>
                <span><?=$i18n['column-stream']?></span>
                <span><?=$i18n['column-handle']?></span>
                <span><?=$i18n['column-id']?></span>
            </div>
            <div id="sortable"></div>
            <button type="button" id="add" class="btn btn-outline-light w-100 rounded-0 mt-2 mb-3"><?=$i18n['add-new-channel']?></button>
            <button type="submit" class="btn btn-outline-light w-100 rounded-0 mt-2 mb-5"><?php echo $i18n['save-settings']; ?></button>
        </form>
        <div class="mt-2 py-2 text-center position-absolute bottom-0 start-50 translate-middle-x text-bg-dark" style="font-size:.78em; width: 368px;">
            <a href="https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE" rel="license external nofollow noopener" target="_blank" class="link-light text-decoration-none">MIT Lisansı<a> ile geliştirilmiştir. |
            <a href="https://github.com/ramazansancar/mertskaplan_multitv" rel="external noopener" target="_blank" class="link-light text-decoration-none">GitHub</a>
        </div>
    </div>
</div>

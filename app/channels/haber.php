<?php
$footer = 'Sadece aktif olan haber kanalları listelenmiştir. Eklenmesini istediğiniz kanallar için <a href="https://github.com/ramazansancar/mertskaplan_multitv/issues/new">buraya</a> tıklayarak bize ulaşabilirsiniz.';
$channels = array(
    //"TV8.5" => ["m3u8" => m3u8_cors("https://tv8.daioncdn.net/tv8bucuk/tv8bucuk.m3u8?app=tv8bucuk_web&ce=3", json_encode(["Referer" => "https://www.tv8bucuk.com/tv8-5-canli-yayin"]))],
    //"TV8.5" => ["m3u8" => base64_encode("https://slave.ramazansancar.workers.dev/proxy?url=aHR0cHM6Ly90djguZGFpb25jZG4ubmV0L3R2OGJ1Y3VrL3R2OGJ1Y3VrLm0zdTg%2FYXBwPXR2OGJ1Y3VrX3dlYiZjZT0zJnBwaWQ9N2I2ZDYyMjk5ODRlMTYwY2E0MTNlN2JkZTk1ZjlkZDc%3D&headers=e30=")], // https://tv8.daioncdn.net/tv8bucuk/tv8bucuk.m3u8?app=tv8bucuk_web&ce=3&ppid=7b6d6229984e160ca413e7bde95f9dd7
    //"TV8" => ["m3u8" => base64_encode("https://slave.ramazansancar.workers.dev/proxy?url=aHR0cHM6Ly90djguZGFpb25jZG4ubmV0L3R2OC90djgubXNoaWZ0Lm1lZGlhL3BsYXlpc3QubXNoaWZ0P2FwcD10djg%2FYXBwPXR2OF9tZWRpYV9wbGF5aXN0JmNlPTMmcHBpZD03YjZkNjIyOTk4NGUxNjBjYTQxM2U3YmRlOTVmOWQ3&headers=e30=")], // https://tv8.daioncdn.net/tv8/tv8.m3u8?app=7ddc255a-ef47-4e81-ab14-c0e5f2949788&ce=3&ppid=7b6d6229984e160ca413e7bde95f9dd7
    //"TV8.5" => ["m3u8" => "https://mn-nl.mncdn.com/tvnet/tvnet/playlist.m3u8"],
    // "NTV" => ["channelId" => "UC9TDTjbOjFB9jADmPhSAPsw", "username" => "NTV"],
    "NTV" => ["m3u8" => NTV_PLAYLIST],
    "Haber Global" => ["channelId" => "UCtc-a9ZUIg0_5HpsPxEO7Qg", "username" => "haberglobal"],
    // "TRT Haber" => ["channelId" => "UCBgTP2LOFVPmq15W-RH-WXA", "username" => "trthaber"],
    "TRT Haber" => ["m3u8" => "https://tv-trthaber.medya.trt.com.tr/master.m3u8"],
    "A Haber" => ["channelId" => "UCKQhfw-lzz0uKnE1fY1PsAA", "username" => "ahaber"], // telif hakkı sebebiyle kaldırıldı
    "TV 100" => ["channelId" => "UCndsdUW_oPLqpQJY9J8oIRg", "username" => "tv100"],
    // "Halk TV" => ["channelId" => "UCf_ResXZzE-o18zACUEmyvQ", "username" => "Halktvkanali"],
    "Halk TV" => ["m3u8" => "https://halktv-live.daioncdn.net/halktv/halktv.m3u8"],
    "24 TV" => ["channelId" => "UCN7VYCsI4Lx1-J4_BtjoWUA", "username" => "YirmidortTV"],
    "TGRT Haber" => ["channelId" => "UCzgrZ-CndOoylh2_e72nSBQ", "username" => "tgrthaber"],
    "KRT TV" => ["channelId" => "UCVKWwHoLwUMMa80cu_1uapA", "username" => "KRTCANLI"],
    "Ulusal Kanal" => ["channelId" => "UC6T0L26KS1NHMPbTwI1L4Eg", "username" => "ulusalkanalTV"],
    "Bengü Türk" => ["channelId" => "UChNgvcVZ_ggDdZ0zCcuuzFw", "username" => "tvbenguturk"],
    //"Kanal D" => ["channelId" => "UCFoe1tg8MuHjRzmqXtV816A", "username" => "kanald"], // Canlı yayın yok!
    //"Show TV" => ["channelId" => "UC9JMe_We017gYrRc7kZHgmg", "username" => "showtv"], // Diğer uygulamalarda oynatma, video sahibi tarafından devre dışı bırakıldı
    //"Fox TV" => ["channelId" => "UCJe13zu6MyE6Oueac41KAqg", "username" => "FOXTurkiye"], // Ülke kısıtlaması var (Türkiye için)
    //"360 TV" => ["channelId" => "UCfqRQZ40fwEdaDWPuR7tvcw", "username" => "tv360"], // YouTube kanalı üzerinden canlı yayın yok!
    "SZC TV" => ["channelId" => "UCOulx_rep5O4i9y6AyDqVvw", "username" => "Sozcutelevizyonu"],
    "Ekotürk TV" => ["channelId" => "UCAGVKxpAKwXMWdmcHbrvcwQ", "username" => "EKOTURKTV"],
    //"beIN Sports Haber" => ["channelId" => "UCPe9vNjHF1kEExT5kHwc7aw", "username" => "beinsportsturkiye"],
    "medyascope" => ["channelId" => "UCNCVuaQDvPrZ4oTKG90iqOA", "username" => "medyascope_tv"],
    "A Spor" => ["channelId" => "UCJElRTCNEmLemgirqvsW63Q", "username" => "ASpor"], // telif hakkı sebebiyle kaldırıldı
    // Konu bazlı yayınlar ve gazeteciler
    "Halk Televizyonu" => ["channelId" => HALK_TELEVIZYONU_ID, "username" => HALK_TELEVIZYONU_HANDLE],

    // Kaynak: https://x.com/onediocom/status/1854908524146364518
    // Kaynak 2: https://www.marketingturkiye.com.tr/haberler/youtubeda-reytingi-en-yuksek-gazeteci-kim/
    "Fatih Altaylı" => ["channelId" => "UCdS7OE5qbJQc7AG4SwlTzKg", "username" => "fatihaltayli"],
    "Yılmaz Özdil" => ["channelId" => "UCQmDWRUf_X8BSrrDOSZA-NA", "username" => "yilmaz_ozdil"],
    "Nevşin Mengü" => ["channelId" => "UCrG27KDq7eW4YoEOYsalU9g", "username" => "nevshinmengu"],
    "Özlem Gürses" => ["channelId" => "UCojOP7HHZvM2nZz4Rwnd6-Q", "username" => "OzlemGursesTV"],
    "Cüneyt Özdemir" => ["channelId" => "UCkwHQ7DWv9aqEtvAOSO74dQ", "username" => "cuneytozdemir"],
    "Cansu Canan Özgen" => ["channelId" => "UCpSbJr7VqLhd3kH39MzuTUQ", "username" => "CansuCananÖzgen"],
    "Levent Gültekin" => ["channelId" => "UCCi9ZyZfCqCVKieVJptUKlg", "username" => "LeventGültekinOfficial"],
    "Enver Aysever" => ["channelId" => "UCxKbAeXN4VjL_NRj_ijhH-Q", "username" => "enveraysevera"],
    "Ardan Zentürk" => ["channelId" => "UCkasik07kL9XjS-4iCVVZew", "username" => "ardanzentürk55"],
    "Selçuk Geçer" => ["channelId" => "UCqU4fCu2zSL8gamk2CgvjCQ", "username" => "selçukgeçer"],
    "Abdurrahman Uzun" => ["channelId" => "UC6VKNvOHFbjj41jiSQ5wfAw", "username" => "AbdurrahmanUzun"],
    "Fatih Portakal" => ["channelId" => "UCTRxpG0DLS9eNmeeqTsz_jQ", "username" => "FatihPortakalTV"],


    "TV5" => ["channelId" => "UCP-0oW3M7DpjmPDutckOjiA", "username" => "TV5televizyon"],
    "Bi Haber" => ["channelId" => "UCT1QJrOPtGWYyWkXry8uT4w", "username" => "bihabercanli"],
    "Artı TV" => ["channelId" => "UCxVicskgBc8OD66iLKc7Uaw", "username" => "ArtTv_Resmi"],
    "Flash Haber TV" => ["channelId" => "UCNcjCb2RnA3eMMhTZSxZu3A", "username" => "FlashHaberTV"],
    "Cadde TV" => ["channelId" => "UCPTF3NxWzcBD8rNnJuGQOSA", "username" => "Caddetvtr"], // Uzun süredir canlı yayın yok!
    //"Medya Haber TV" => ["channelId" => "UC_KlNwS1QQ9QMPRg9dGNHNw", "username" => "MedyaHaberTV1"],
    //"Medya Haber TV" => ["channelId" => "UC7V_iKHenrrXrrhhzOTDWkA", "username" => "medyatvhaber"], // Yine kapanmış :D
    //"Medya Haber TV" => ["channelId" => "UCxUf5m7XNQCjlbxr-FSPIeA", "username" => "HaberMedya2025"], // Kapanmış
    // "Medya Haber TV" => ["channelId" => "UC9iNphB47yGrxMgFd2uVHXQ", "username" => "MEDYATVCANLIYAYIN"],
    "Medya Haber TV" => ["channelId" => "UC9iNphB47yGrxMgFd2uVHXQ", "username" => "medyahaber7"],

    // Kaynak: https://lab.mertskaplan.com/multitv/tr/1000
    // Haber ve gündem
    "CNN Türk" => ["channelId" => "UCV6zcRug6Hqp1UX_FdyUeBg", "username" => "cnnturk"],
    "Habertürk" => ["channelId" => "UCn6dNfiRE_Xunu7iMyvD7AA", "username" => "haberturktv"],
    "TVNET" => ["channelId" => "UC8rh34IlJTN0lDZlTwzWzjg", "username" => "TVNET"],
    "TELE 1" => ["m3u8" => "https://tele1-live.ercdn.net/tele1/tele1.m3u8"],
    "DHA Canlı" => ["m3u8" => "https://603c568fccdf5.streamlock.net/live/dhaweb1_C5efC/playlist.m3u8"],
    "TBMM TV" => ["m3u8" => "https://meclistv-live.ercdn.net/meclistv/meclistv.m3u8"],
    "İlke TV" => ["m3u8" => "https://stream.ilketv.com.tr/hls/ilkecanli.m3u8"],
    "Ülke TV" => ["m3u8" => "https://livetv.radyotvonline.net/kanal7live/ulketv/playlist.m3u8"],
    "Akit TV" => ["channelId" => "UCbaLyHJp6S9Lsj6oT9aJsQw", "username" => "akittv"],
    "TYT Türk" => ["m3u8" => "https://tytturk-live.ercdn.net/tytturk/tytturk.m3u8"],
    "Lider Haber" => ["channelId" => "UCgH3Vo5DVMsrbDSUoSecm0Q", "username" => "liderhabertv"],
    "TRT World" => ["m3u8" => "https://tv-trtworld.medya.trt.com.tr/master.m3u8"],

    // Ekonomi ve finans
    "Bloomberg HT" => ["m3u8" => "https://tv.ensonhaber.com/bloomberght/bloomberght.m3u8"],
    "CNBC-e" => ["channelId" => "UCaO-M1dXacMwtyg0Pvovk4w", "username" => "cnbce"],
    "Finans Turk" => ["m3u8" => "https://yayin30.haber100.com/live/finansturk/playlist.m3u8"],

    // Yerel ve bölgesel haber
    "KOZA TV" => ["channelId" => "UC4Ohyy56H4EZAy0Pagsv3iA", "username" => "KozaTv"],
    "AS TV" => ["m3u8" => "https://live.artidijitalmedya.com/artidijital_astv/astv/chunks.m3u8"],
    "NİL RTV" => ["channelId" => "UCILCXTQPze_XYBMYtWCIimQ", "username" => "Nilradyotv"],
);


# Multi TV

**EN |** It allows to watch many television news channels at the same time via YouTube.

**TR |** Aynı anda birden fazla haber kanalını, televizyonu ya da YouTube kanalını izleyebileceğiniz bir çoklu ekran uygulaması.

## Çevrim içi adres / Online address: [labs.ramazansancar.com.tr/multitv/](https://labs.ramazansancar.com.tr/multitv/ "https://labs.ramazansancar.com.tr/multitv/")

## Docker ile çalıştırma

Docker Compose kuruluysa proje dizininde şu komutu çalıştırın.

```sh
docker compose up -d --build --wait
```

Uygulamayı [http://127.0.0.1:8098/](http://127.0.0.1:8098/) adresinde açın. Varsayılan ayarla yalnızca aynı bilgisayardan erişilebilir. Farklı bir port veya ağ arayüzü için `.env.example` dosyasını `.env` adıyla kopyalayın. `MULTITV_PORT` ile portu, `MULTITV_BIND` ile dinlenecek IP adresini belirleyin. Yerel ağdan erişim için sunucunun LAN IP adresini kullanabilirsiniz. Ayar veya kod değişikliklerinden sonra başlatma komutunu tekrarlayın.

Alpine 3.25 tabanlı imaj Lighttpd, PHP 8.4 FastCGI, cURL ve OPcache içerir. HTTP servisi konteyner içinde 8080 portunda çalışır. Compose uygulama dosyalarını salt okunur tutar. Yayın önbelleği `cache` adlı Docker volume’unda, geçici dosyalar bellekte saklanır. Proje dizinindeki `cache/` imaja kopyalanmaz.

- `docker compose ps` ile sağlık durumunu kontrol edin.
- `docker compose logs -f multitv` ile servis günlüklerini izleyin.
- `docker compose down` ile önbelleği koruyarak servisi durdurun ve konteyneri kaldırın.

## Açıklamalar (tr)

 - 16:9 oranındaki ekranlar için **4, 9, 16 ve 25 kanal**ı aynı anda izleme seçeneği üzerine hazırlandı. 1.5 numaralı sürümle birlikte kanal sayısının isteğe göre belirlenebilmesi sağlandı.
 - İzlenmek istenilen kanallar ve sıraları **arayüz üzerinden değiştirilebilir**.
 - **Varsayılan haber kanalları** olarak *NTV, Habertürk, Haber Global, TRT Haber, TV 100, Halk TV, 24 TV, TGRT Haber, KRT TV, TELE 1, Bengü Türk, Bloomberg HT, Ulusal Kanal, Artı TV, TVNET, Ülke TV* ve *Flash Haber TV* eklendi.
 - **CNN Türk** canlı yayını yayıncının diğer web sitelerinde oynatmayı devre dışı bıraktığı için kullanılamıyor.
 - **A Haber** canlı yayını Turkuvaz Medya avukatlarının gönderdiği telif hakkı ihlali bildiriminin ardından kaldırıldı.
 - Televizyon kanallarının YouTube bağlantıları zaman içinde değişebiliyor. Uygulamanın canlı versiyonunda zaman zaman yayın adresleri kontrol edilerek güncelleniyor. Ancak yazılım kaynak kodunda bu değişiklikler başka bir değişiklik yapılmadığı sürece yapılmayacak. (*[mertskaplan.com/iletisim](https://mertskaplan.com/iletisim) adresindeki iletişim kanalları üzerinden bildirebilirsiniz.*)

## Release notes / Sürüm notları

### [v2.0](https://github.com/mertskaplan/multitv/releases/tag/v2.0) (2024.08.13)

**EN**
- A Spanish language option has been added.
- The default language option is now selected based on the browser's language.
- The "cs" (channel slug) tag used for the channel address has been changed to "vs" (video slug) for the video address, and code has been added to ensure compatibility with older versions.
- The grid structure has been completely redesigned to provide better compatibility for 16:9 screens when viewing multiple channels simultaneously.
- The resetting of current channel settings when the number of channels is changed has been prevented.
- The unused changeChannel function has been removed.
- A custom function named translate has been created for translation texts that include variables.
- Icons in different sizes have been added.
- Adjustments have been made to the CSS code within the page.
- The number of channels that work in full compatibility with 16:9 screens has been added to the settings section.
- A typo in the $channels variable has been fixed.
- The option to add new channels has been made compatible with different language options.

**TR**
- İspanyolca dil seçeneği eklendi.
- Varsayılan dil seçeneğinin tarayıcının diline göre seçilmesi sağlandı.
- Kanal adresi için kullanılan "cs" (channel slug) etiketi video adresi için "vs" (video slug) olarak değiştirildi ve eski sürümlerle uyumluluk sağlanması için kod eklendi.
- Aynı anda izlenmek istenilen kanal sayılarında 16:9 ekranlar için daha fazla uyumluluk sağlamak için grid yapısı tamamen değiştirildi.
- Kanal sayısı değiştirildiğinde mevcut kanal ayarlarının sıfırlanması engellendi.
- Kullanılmayan changeChannel fonksiyonu kaldırıldı.
- Değişken içeren çeviri metinleri için "translate" adlı özel fonksiyon hazırlandı.
- Farklı boyutlarda ikonlar eklendi.
- Sayfa içi CSS kodlarında düzenlemeler yapıldı.
- Ayarlar bölümüne 16:9 ekranlarla tam uyumu çalışan kanal sayıları eklendi.
- $channels değişkenindeki yazım hatası giderildi.
- Yeni kanal ekleme seçeneği farklı dil seçeneklerine uyumlu hale getirildi.

### v1.6 (Not published)

**EN**
- The application has been made multilingual, with English and French language options added.
- The number of channels displayed on the screen has been limited to the defined number of channels to remove unnecessary blank space when the number of channels to be viewed simultaneously exceeds the defined number.
- A colorful animation has been added to the settings button to make it more noticeable.
- The option to disable autoplay has been removed from the Settings section. For compatibility, the setting is still available.
- To optimize JS codes, the CDN for Bootstrap, jQuery, and jQuery UI has been abandoned, and the codes have been merged into a single file.

**TR**
- Uygulama çok dilli hale getirilerek İngilizce ve Fransızca dil seçenekleri eklendi.
- Aynı anda izlenmek istenilen kanal sayısı tanımlı kanal sayısıdan fazla olduğunda ekranda oluşan gereksiz boşluğu kaldırmak için ekrandaki kanal sayısı tanımlı kanal sayısı ile sınırlandırıldı.
- Ayarlar butonunun daha fark edilebilir olması için butona renkli animasyon eklendi.
- Otomatik oynatmayı kapatma ayarı Ayarlar bölümünden kaldırıldı. Uyumluluk için ayar halen kullanılabilir şekilde bırakıldı.
- JS kodlarını optimize etmek için Bootstrap, jQuery ve jQuery UI kodları için CDN terk edilerek kodlar tek dosyada birleştirildi.

### [v1.5](https://github.com/mertskaplan/multitv/releases/tag/v1.5) (2023.02.11)

**EN**

- The number of channels has been made optional.
- Provided compatibility for 16:9 screens for each channel count.
- Prevented resetting the current settings when changing the number of channels.
- Changed the number of channels visible for horizontal screens on mobile devices to 4.

**TR**

- Kanal sayısı isteğe göre belirlenebilir hale getirildi.
- Her kanal sayısı için 16:9 ekranlara uyumluluk sağlandı
- Kanal sayısı değiştirirken mevcut ayarların korunması sağlandı.
- Mobil cihazlarda yatay ekranlar için görünen kanal sayısı 4 olarak değiştirildi.

## Technologies / Teknolojiler

- PHP >= 5.4 (1 Mart 2012) + cURL
- HTML / CSS / JavaScript
- Bootstrap 5.2.2 (CSS), 5.2.3 (JS)
- HLS / [hls.js 1.7.5](assets/js/hls-1.7.5.min.js) (yerel kopya, [lisans](assets/js/hls-1.7.5.LICENSE))

## Önbellek ve oynatma

YouTube yayın bilgilerini almak için PHP cURL uzantısını etkinleştirin. PHP kullanıcısının `cache/` dizinine yazabilmesi gerekir. Uygulama dizin yoksa oluşturmayı dener. Önbelleğe yazılamadığında yayın sorguları çalışmaya devam eder.

| Sorgu sonucu | Yeniden sorgulama süresi |
| --- | --- |
| Yayın bulundu | 1 saat |
| Yayın bulunamadı | 60 saniye |
| Kaynağa ulaşılamadı | 15 saniye |

Ana sayfa, oynatıcı ve kanal detayları aynı önbelleği kullanır. Önbellekte yalnızca yayın bilgileri tutulur. Ekranın uzağındaki oynatıcılar, kullanıcı o bölgeye yaklaştığında açılır. M3U8 alanı doğrudan HTTP veya HTTPS adreslerini ve eski Base64 bağlantılarını kabul eder.

### M3U8 yayın seçenekleri

Oynatıcının sol üstündeki menü, yayının sunduğu görüntü kalitelerini, ses kanallarını ve altyazıları listeler. Kaliteyi otomatik bırakabilir veya çözünürlük ve bit hızına göre sabitleyebilirsiniz. Ayrı bir ses akışı sunan yayınlarda **Sadece ses** seçeneği görüntü indirmeyi durdurur. Yalnızca tarayıcının kendi HLS oynatıcısının çalıştığı cihazlarda seçenekler tarayıcının sunduğu denetimlere bağlıdır.

Videoya tıklayarak veya boşluk tuşuyla oynatmayı duraklatıp sürdürebilirsiniz. `M` sesi, `F` tam ekranı açıp kapatır. Yukarı ve aşağı oklar ses düzeyini değiştirir. Sağ ve sol oklar beş saniye ileri veya geri sarar.

## İstek doğrulama

`security.php` içindeki `Security` sınıfı her sayfanın kullandığı alanları doğrular. Orijinal `$_GET` değerleri korunur. HTML ve sayfaya gömülen JSON için çıktı kodlaması ayrı yapılır.

- Kanal kimliği için `UC` ile başlayan 24 karakterlik biçim kullanılır. Kullanıcı adının başındaki `@` isteğe bağlıdır. Geçerli kimlik önceliklidir. Kimlik geçersizse uygun bir kullanıcı adı kullanılabilir.
- `detail.php` ve `embed.php` geçerli kimlik veya kullanıcı adı bulamazsa önbelleğe ya da YouTube'a başvurmadan HTTP 400 döndürür. Özel listelerde geçersiz kaynaklar atlanır.
- Kanal adı en fazla 256 bayt, HTTP veya HTTPS yayın adresi Base64 çözümlemesinden sonra en fazla 8192 bayt olabilir. Kanal sayısı 1 ile 500 arasında olmalıdır. Geçersiz değerlerde 9 kanal seçilir.

## Yerel test

Uygulamanın belgelenen asgari sürümü PHP 5.4’tür. Test betiği `random_bytes()` kullandığından PHP 7.0 veya üzerini gerektirir. PHP 7.4 veya 8.2 ile proje dizininde `php -n tests/regression.php` komutunu çalıştırabilirsiniz. Test, geçici bir dizinde örnek yayın verileri kullanır. Mevcut önbelleği değiştirmez ve dış bağlantı gerektirmez.

Oynatıcı için isteğe bağlı tarayıcı testini `node --test tests/hls-browser.cjs` ile çalıştırabilirsiniz. Node.js 18+, Playwright, Chrome, FFmpeg ve PHP CLI gereklidir. Test projedeki hls.js dosyasını kullanır, geçici bir dizinde örnek yayınlar üretir ve harici yayınlara bağlanmaz. Gerekirse `PHP_BINARY` ile PHP çalıştırılabilir dosyasını, `HLS_JS_PATH` ile denemek istediğiniz başka bir yerel hls.js dosyasını seçebilirsiniz.

Çalışan Docker servisini aynı tarayıcı testiyle sınamak için `MULTITV_TEST_PORT` değişkenine yayımlanan portu verin. Bu modda sayfalar ve statik dosyalar konteynerden alınır. Örnek yayınlar yine yerel olarak üretilir ve ana bilgisayarda PHP kurulumu gerekmez.

```sh
MULTITV_TEST_PORT=8098 node --test tests/hls-browser.cjs
```

## License / Lisans

[MIT License](https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE)

# Multi TV

[![Container image](https://github.com/ramazansancar/mertskaplan_multitv/actions/workflows/container.yml/badge.svg?branch=main)](https://github.com/ramazansancar/mertskaplan_multitv/actions/workflows/container.yml)

**EN |** Watch multiple live YouTube and HLS channels side by side. The [Docker image](https://github.com/ramazansancar/mertskaplan_multitv/pkgs/container/mertskaplan_multitv) supports Linux on AMD64 and ARM64.

**TR |** Birden fazla YouTube ve M3U8 canlı yayınını aynı ekranda izleyebilirsiniz.

## Kullanım

[Yerel Multi TV](http://127.0.0.1:8098/) varsayılan olarak dokuz haber kanalı açar. [16’lı ekranı](http://127.0.0.1:8098/?channelSize=16) veya [tüm haber kanallarını](http://127.0.0.1:8098/?channelSize=500) doğrudan açabilirsiniz.

### Listeden kanal seçme

Sağ kenardaki **Kanal listesi** düğmesini veya **Ayarlar → Listeyi aç** seçeneğini kullanın. **Ekranda** grubunda açık yayınları ekran numarasına göre görürsünüz. **Diğer kanallar** grubunda kalan yayınlar ve varsa özel kanallarınız bulunur. Listede gezinmek yeni yayın başlatmaz.

- **Fareyle** bir kanalı numaralı ekrana veya **Ekranda** grubundaki bir satıra sürükleyin. İki açık kanalı birbiri üzerine bırakarak yayınları kesmeden yerlerini değiştirebilirsiniz.
- **Telefonda** açık kanalları yatay kaydırın. Önce istediğiniz kanala, ardından hedef kanala veya ekrana dokunun. Satırın solundaki noktalardan da sürükleyebilirsiniz.
- **Klavyeyle** kanalı seçmek için Enter’a basın. Tab ile hedef ekrana geçip Enter’a basın. Esc seçimi iptal eder veya listeyi kapatır.

Aramayı kategori filtresiyle birlikte kullanabilirsiniz. Hızlı listede yaptığınız değişiklikler hemen geçerli olur ve sayfanın bağlantısına kaydedilir. **Bitti** ile listeyi kapatın. Yayın adreslerini elle değiştirmek için dişli düğmesini kullanabilirsiniz.

### Kanal sayısı ve özel yayın adresleri

1. Sağdaki dişli düğmesinden **Haber**, **Politikacı**, **Partiler** veya **Belediye** listesini seçin. Hazır seçenekler 4, 9, 16, 25, 30, 40 ve tüm kanallardır. `channelSize` parametresi 1 ile 500 arasında değer alır.
2. **Kanalları değiştir** bölümüne kanal adını ve YouTube kullanıcı adını veya kanal kimliğini girin. M3U8 kullanıyorsanız iki YouTube alanını boş bırakın. Geçerli YouTube kimliği önceliklidir.
3. **Yeni kanal ekle** ile satır ekleyin. Satırı kaldırmak için sağdaki çöp kutusuna basın. Tamamen boş satırlar kaydedilmez. Her kanalın adı farklı olmalıdır.
4. Satırın solundan sürükleyin veya sıralama düğmesine odaklanıp yukarı ve aşağı oklarını kullanın. Ekran sayısını azaltınca özel listenin kalanı **Ekran dışında** başlığının altında saklanır. Bir kanalı göstermek için yukarı taşıyın.
5. Yayın türü, kanal sayısı, otomatik oynatma ve satır düzenlemeleri **Ayarları kaydet** ile uygulanır. Kaydetmeden kapatırsanız ekran düzeni korunur. Kaydederken sayfa yenilenmez. Kaynağı ve adı aynı kalan yayınlar oynamaya devam eder. Otomatik oynatma tercihini değiştirirseniz oynatıcılar yeni tercihle açılır.

Aynı düzeni yeniden açmak için bağlantıyı yer imlerine ekleyebilirsiniz. Özel yayın adresleri de bağlantıya girer. Gizli erişim bilgileri içeren bağlantıları paylaşmayın.

Kaynaklar [kanal listelerinde](app/channels/) tanımlanır. [Partiler ekranı](http://localhost:8098/?type=partiler&channelSize=4) kanalları kuruluş tarihine göre sıralar. [Parti tablosunda](docs/Partiler.MD) her kanal için kullanılan YouTube sekmesine ulaşabilirsiniz. Yayınların erişilebilirliği ve gömülü oynatma izinleri yayıncıya bağlıdır.

## Docker ile çalıştırma

### Hazır imaj / Quick start

GitHub Container Registry (GHCR) imajı `linux/amd64` ve `linux/arm64` mimarilerini destekler. İmajı bilgisayarda veya 64 bit Raspberry Pi'de kaynak kodunu indirmeden çalıştırabilirsiniz. Aşağıdaki iki yöntemden birini seçin.

**Docker Compose** ile boş bir dizinde yalnızca [docker-compose.yaml](docker-compose.yaml) dosyasını indirin.

```sh
curl -fsSLO https://raw.githubusercontent.com/ramazansancar/mertskaplan_multitv/main/docker-compose.yaml
docker compose up -d --no-build --pull always --wait
```

Güncellemek için aynı dizinde ikinci komutu tekrar çalıştırın. Belirli bir sürümde kalmak için `docker-compose.yaml` ile aynı dizindeki `.env` dosyasında `MULTITV_IMAGE` değerini [yayımlanan etiketlerden](https://github.com/ramazansancar/mertskaplan_multitv/pkgs/container/mertskaplan_multitv/versions) biriyle ayarlayın.

**Docker CLI** ile tek komutta başlatabilirsiniz.

```sh
docker run -d --name multitv --restart unless-stopped \
  -p 127.0.0.1:8098:8080 -v multitv_cache:/var/www/multitv/cache \
  --read-only --tmpfs /tmp:rw,noexec,nosuid,nodev,size=16m,mode=1777 \
  --cap-drop ALL --security-opt no-new-privileges:true \
  ghcr.io/ramazansancar/mertskaplan_multitv:latest
```

Her iki yöntemde de [http://127.0.0.1:8098/](http://127.0.0.1:8098/) adresini açın.

### Kaynak kodundan derleme

Depoyu klonladıktan sonra proje dizininde çalıştırın. Dockerfile, resmî Alpine 3.25 imajını [Amazon ECR Public](https://gallery.ecr.aws/docker/library/alpine) üzerinden alır.

```sh
MULTITV_IMAGE=multitv:local docker compose up -d --build --pull never --wait
```

Farklı bir kayıt sunucusu kullanmak için derleme sırasında `ALPINE_IMAGE` değerini değiştirebilirsiniz. [Google’ın imaj önbelleği](https://docs.cloud.google.com/artifact-registry/docs/pull-cached-dockerhub-images) ile derlemek için aşağıdaki komutları kullanın.

```sh
MULTITV_IMAGE=multitv:local docker compose build --pull --build-arg ALPINE_IMAGE=mirror.gcr.io/library/alpine:3.25 multitv
MULTITV_IMAGE=multitv:local docker compose up -d --no-build --pull never --wait
```

### Compose ayarları

Varsayılan ayarla yalnızca aynı bilgisayardan erişilebilir. Değerleri değiştirmek için `.env` dosyası oluşturun veya [örnek dosyayı](.env.example) kopyalayın. Ardından seçtiğiniz başlatma komutunu tekrar çalıştırın.

| Değişken | Varsayılan | Kullanım |
| --- | --- | --- |
| `MULTITV_IMAGE` | `ghcr.io/ramazansancar/mertskaplan_multitv:latest` | İmaj adresi ve etiketi |
| `MULTITV_BIND` | `127.0.0.1` | Yerel ağdan erişim için sunucunun LAN IP adresini yazın. |
| `MULTITV_PORT` | `8098` | Tarayıcıdan bağlanacağınız port |

Alpine 3.25 tabanlı imaj Lighttpd, PHP 8.4 FastCGI, cURL, OpenSSL, PhpRedis ve OPcache içerir. HTTP servisi konteyner içinde 8080 portunda çalışır. Compose uygulama dosyalarını salt okunur tutar. Varsayılan dosya önbelleği `cache` adlı Docker volume’unda, geçici dosyalar bellekte saklanır. Proje dizinindeki `cache/` imaja kopyalanmaz.

- `docker compose ps` ile sağlık durumunu kontrol edin.
- `docker compose logs -f multitv` ile servis günlüklerini izleyin.
- `docker compose down` ile önbelleği koruyarak servisi durdurun ve konteyneri kaldırın.

### İsteğe bağlı Redis

`MULTITV_REDIS_HOST` boşsa uygulama dosyaları kullanır. Mevcut Redis sunucunuz için `.env` dosyasına aşağıdaki örneği kendi bilgilerinizle ekleyin. Ardından kullandığınız Compose başlatma komutunu tekrar çalıştırın. Hazır imaj kullanıyorsanız Redis desteğini içeren bir etiket seçin.

```dotenv
MULTITV_REDIS_HOST=redis
MULTITV_REDIS_PORT=6379
MULTITV_REDIS_USERNAME=
MULTITV_REDIS_PASSWORD=
MULTITV_REDIS_DB=0
MULTITV_REDIS_PREFIX=multitv
```

Uygulama yeni bir Redis servisi başlatmaz. Aynı sunucuyu başka projelerle paylaşırken her kurulum için ayrı bir önek seçin. Bağlantı kurulamazsa dosya önbelleği devreye girer. [Redis bağlantı rehberi](docs/redis.md) ortak Docker ağı, TLS, kimlik doğrulama ve kontrol adımlarını içerir.

## GitHub Actions ile imaj yayımlama

İş akışı Alpine ve testlerdeki Redis imajını Amazon ECR Public’ten alır. QEMU ve BuildKit için Google’ın `mirror.gcr.io` önbelleğindeki imajlar SHA-256 özetleriyle sabitlenmiştir. Multi TV imajı GitHub Container Registry’ye (GHCR) yayımlanır.

[Container image iş akışı](.github/workflows/container.yml) PHP regresyon testlerini ve JavaScript sözdizimi kontrollerini çalıştırır. AMD64 ve ARM64 üzerinde imajı derleyip sağlık durumunu, HTTP yollarını, yerel oynatıcı dosyasını ve önbellek yazma iznini denetler. Geçici Redis sunucusuyla kimlik doğrulamayı, anahtar önekini, toplu sorguyu ve kayıt sürelerini sınar. İki mimaride de kontroller geçince yayımlama adımı çalışır.

| Olay | GHCR etiketleri |
| --- | --- |
| `main` dalına push veya bu dalda **Actions → Container image → Run workflow** | `latest` ve `sha-<tam commit kimliği>` |
| `v` harfi ve rakamla başlayan bir Git etiketi gönderildiğinde | Git etiketinin aynısı ve `sha-<tam commit kimliği>`. `latest` korunur. |
| `main` dalına pull request veya diğer dallarda elle çalıştırma | Yalnızca testler çalışır. |

İmaj adresi `ghcr.io/<sahip>/<depo>` biçimindedir. Yayımlama adımı GitHub'ın sağladığı `GITHUB_TOKEN` ile çalışır. Fork kullanıyorsanız Compose ve Docker CLI komutlarında kendi imaj adresinizi seçin.

**İlk yayında depo sahibinin yapacağı işlem** — GHCR yeni paketleri varsayılan olarak gizli oluşturur. Kullanıcıların oturum açmadan imajı çekebilmesi için GitHub'da **Packages → mertskaplan_multitv → Package settings → Change visibility** yolundan **Public** seçin. [GitHub'ın paket görünürlüğü belgesine](https://docs.github.com/en/packages/learn-github-packages/configuring-a-packages-access-control-and-visibility) göre bu seçim geri alınamaz.

## Proje düzeni

| Yol | İçerik |
| --- | --- |
| `index.php`, `embed.php`, `detail.php`, `m3u8.php`, `get.php` | Web giriş noktaları ve geriye uyumlu YouTube arayüzü |
| [app/channels/](app/channels/) | Haber, politikacı, parti ve belediye kanal listeleri |
| [app/views/](app/views/) | Kanal listesi ve düzenleyicinin HTML şablonları |
| [app/](app/) | YouTube, NTV, oynatıcı, dil seçimi, doğrulama ve önbellek kodu |
| [assets/](assets/), [i18n/](i18n/) | Yerel arayüz dosyaları ve Türkçe, İngilizce, Fransızca, İspanyolca metinler |
| [docker/](docker/), [tests/](tests/) | Lighttpd ve PHP yapılandırması, otomatik kontroller |
| [docs/](docs/) | [Siyasi partiler](docs/Partiler.MD), [Redis rehberi](docs/redis.md) ve [geçmiş sürüm notları](docs/CHANGELOG.md) |

## Technologies / Teknolojiler

- PHP >= 5.4 ve cURL. Redis için ayrıca uyumlu bir PhpRedis eklentisi gerekir. Docker imajı PHP 8.4 kullanır.
- HTML / CSS / JavaScript
- Bootstrap 5.2.2 (CSS), 5.2.3 (JS)
- HLS / [hls.js 1.7.5](assets/js/hls-1.7.5.min.js) (yerel kopya, [sürümün lisansı](https://raw.githubusercontent.com/video-dev/hls.js/v1.7.5/LICENSE))

## YouTube kanal kontrolü

Kanalın yayın bilgilerini tarayıcıdan [kullanıcı adıyla](http://localhost:8098/get?username=medyahaber7) veya [kanal kimliğiyle](http://localhost:8098/get?channelId=UC9iNphB47yGrxMgFd2uVHXQ) sorgulayabilirsiniz. `/get` ve `/get.php` aynı JSON yanıtını verir.

```sh
curl 'http://localhost:8098/get?username=medyahaber7'
```

`status` ve `message` sorgu sonucunu, `data` kanal ve video bilgilerini gösterir. `cache: true` yanıtın sunucu önbelleğinden okunduğunu belirtir. `lastUpdate`, kaynağın son sorgulandığı zamanı saniye cinsinden Unix zaman damgası olarak verir. [`/detail`](http://localhost:8098/detail?username=medyahaber7) aynı bilgileri `cache` ve `lastUpdate` alanları olmadan döndürür.

## Önbellek ve oynatma

YouTube yayın bilgileri ve NTV oynatma listeleri için PHP cURL uzantısını etkinleştirin. PHP kullanıcısının `cache/` dizinine yazabilmesi gerekir. Uygulama dizin yoksa oluşturmayı dener. Önbelleğe yazılamadığında yayın sorguları çalışmaya devam eder.

| Sorgu sonucu | Yeniden sorgulama süresi |
| --- | --- |
| Halk Televizyonu veya parti kanalının Yayınlar sekmesinde canlı yayın ya da kayıt bulundu | 2 dakika |
| Parti kanalının Videolar sekmesinde video veya diğer YouTube kanallarında yayın bulundu | 1 saat |
| Yayın bulunamadı | 60 saniye |
| Kaynağa ulaşılamadı | 15 saniye |

Dosya ve Redis modları aynı süreleri kullanır. Ana sayfa, oynatıcı ve kanal detayları aynı önbelleği kullanır. Önbellekte yalnızca yayın bilgileri tutulur. Ekranın uzağındaki oynatıcılar, kullanıcı o bölgeye yaklaştığında açılır. M3U8 alanı doğrudan HTTP veya HTTPS adreslerini ve eski Base64 bağlantılarını kabul eder.

**Partiler** için [kanal tanımında](app/channels/partiler.php) varsayılan sekme `/streams` olur. Önce canlı yayın, yoksa son tamamlanan yayın seçilir. Güncel içeriğini video olarak paylaşan kanallarda `"tab" => "videos"` ile yalnızca `/videos` sorgulanır. Planlanan etkinlikler atlanır. [Yayın örneği](http://localhost:8098/get?username=TIPGenelMerkez) ve [video örneği](http://localhost:8098/get?username=milliyetcihareketpartisi) üzerinden JSON yanıtını inceleyebilirsiniz. `data.isLive` canlı yayın durumunu gösterir. Yüklenen videolarda ayrıca `data.isUpload` alanı `true` olur.

**Halk TV** sürekli M3U8 yayınıdır. **Halk Televizyonu** için [YouTube yayın listesinde](https://www.youtube.com/@halktelevizyonucom/streams) devam eden programa öncelik verilir. Canlı yayın yoksa son tamamlanan program “Son yayın” etiketiyle açılır. Planlanmış yayınlar atlanır. Seçim sayfa açıldığında veya yenilendiğinde yapılır. İzlediğiniz kayıt kendiliğinden değişmez.

### NTV trafiği hangi ağdan geçiyor?

**NTV’nin görüntü ve ses parçalarını tarayıcınız doğrudan yayıncının CDN’inden indirir.** Multi TV sunucusu gerektiğinde yalnızca oynatma listelerini iletir.

| İstek | İsteğin izlediği yol |
| --- | --- |
| NTV ana listesi ve kalite listeleri (`.m3u8`) | HLS.js önce doğrudan yayıncıdan ister. Tarayıcı yanıtı okuyamazsa liste istekleri için Multi TV üzerinden tekrar dener. |
| NTV ses ve görüntü parçaları (`.ts`) | Tarayıcı → yayıncının CDN’i. Multi TV sunucusu bu dosyaları indirmez, saklamaz veya tekrar göndermez. |
| Diğer doğrudan M3U8 kanalları | Tarayıcı → yayın adresi. Sunucu tarayıcıya oynatıcıyı ve adresi verir. |

Yayıncının CORS izni site adresine göre değişebilir. Örneğin `localhost` ve `127.0.0.1` farklı adreslerdir. Tarayıcı, CORS engelinde ve bazı ağ hatalarında HLS.js’e durum kodu olarak `0` bildirir. Bu durum ana listede veya bir kalite listesinde yaşanırsa oynatıcı bir kez [NTV liste hizmetine](app/ntv.php) geçer. HLS.js kullanılamadığında tarayıcının yerleşik oynatıcısı bu hizmeti baştan kullanır.

[Liste hizmeti](m3u8.php) yalnızca tanımlı NTV adreslerini kabul eder. Oturuma özel listeler paylaşılan önbelleğe girmez. Tarayıcının **Ağ / Network** sekmesindeki `m3u8.php?ntv=` istekleri bu hizmetin kullanıldığını gösterir. Kalite değişimleri ve düzenli liste yenilemeleri bu durumda sunucuya ek istek gönderir.

Her açık kanal izleyicinin internet trafiğini artırır. Sunucu ve tarayıcı aynı internet bağlantısını kullanıyorsa yayınlar ortak hattın kotasına yansır.

### M3U8 yayın seçenekleri

Fareyi kanalın üzerine getirdiğinizde veya videoya dokunduğunuzda alt kontrol çubuğu görünür. Oynatma sırasında çubuk kendiliğinden gizlenir. Sesi açık kanalları sağ üstteki hareketli ses çubuklarından ayırt edebilirsiniz. Tam ekran düğmesi seçili kanalı büyütür. Desteklenen tarayıcılarda **Resim içinde resim** düğmesiyle kanalı ayrı bir küçük pencerede izleyebilirsiniz.

Alt çubuktaki **Yayın seçenekleri** menüsünde yayının sunduğu görüntü kaliteleri, ses kanalları ve altyazılar listelenir. Kaliteyi otomatik bırakabilir veya çözünürlük ve bit hızına göre sabitleyebilirsiniz. Ayrı bir ses akışı sunan yayınlarda **Sadece ses** seçeneği görüntü indirmeyi durdurur. Yalnızca tarayıcının kendi HLS oynatıcısının çalıştığı cihazlarda seçenekler tarayıcının sunduğu denetimlere bağlıdır.

Geri sarmayı destekleyen canlı yayınlarda zaman çizgisinden geçmişe gidebilir, **CANLI** düğmesiyle güncel yayına dönebilirsiniz. Kayıtlarda geçen süre gösterilir.

Videoya tıklayarak veya boşluk tuşuyla oynatmayı duraklatıp sürdürebilirsiniz. `M` sesi, `F` tam ekranı açıp kapatır. Yukarı ve aşağı oklar ses düzeyini değiştirir. Sağ ve sol oklar beş saniye ileri veya geri sarar.

## İstek doğrulama

[app/security.php](app/security.php) içindeki `Security` sınıfı her sayfanın kullandığı alanları doğrular. Orijinal `$_GET` değerleri korunur. HTML ve sayfaya gömülen JSON için çıktı kodlaması ayrı yapılır.

- Kanal kimliği için `UC` ile başlayan 24 karakterlik biçim kullanılır. Kullanıcı adının başındaki `@` isteğe bağlıdır. Geçerli kimlik önceliklidir. Kimlik geçersizse uygun bir kullanıcı adı kullanılabilir.
- `get.php`, `detail.php` ve `embed.php` geçerli kimlik veya kullanıcı adı bulamazsa önbelleğe ya da YouTube'a başvurmadan HTTP 400 döndürür. Özel listelerde geçersiz kaynaklar atlanır.
- Kanal adı en fazla 256 bayt, HTTP veya HTTPS yayın adresi Base64 çözümlemesinden sonra en fazla 8192 bayt olabilir. Kanal sayısı 1 ile 500 arasında olmalıdır. Geçersiz değerlerde 9 kanal seçilir.

## Yerel test

Uygulamanın belgelenen asgari sürümü PHP 5.4’tür. Test betiği `random_bytes()` kullandığından PHP 7.0 veya üzerini gerektirir. PHP 7.4 veya 8.2 ile proje dizininde `php -n tests/regression.php` komutunu çalıştırabilirsiniz. Test, geçici bir dizinde örnek yayın verileri kullanır. Mevcut önbelleği değiştirmez ve dış bağlantı gerektirmez.

Oynatıcı için isteğe bağlı tarayıcı testini `node --test tests/hls-browser.cjs` ile çalıştırabilirsiniz. Node.js 18+, Playwright, Chrome, FFmpeg ve PHP CLI gereklidir. Test projedeki hls.js dosyasını kullanır, geçici bir dizinde örnek yayınlar üretir ve harici yayınlara bağlanmaz. Gerekirse `PHP_BINARY` ile PHP çalıştırılabilir dosyasını, `HLS_JS_PATH` ile denemek istediğiniz başka bir yerel hls.js dosyasını seçebilirsiniz.

Çalışan Docker servisini aynı tarayıcı testiyle sınamak için `MULTITV_TEST_PORT` değişkenine yayımlanan portu verin. Bu modda sayfalar ve statik dosyalar konteynerden alınır. Örnek yayınlar yine yerel olarak üretilir ve ana bilgisayarda PHP kurulumu gerekmez.

```sh
MULTITV_TEST_PORT=8098 node --test tests/hls-browser.cjs
```

Redis entegrasyon testi [CI iş akışındaki](.github/workflows/container.yml) dış ağa kapalı geçici sunucuyla çalışır. [tests/redis.php](tests/redis.php) yalnızca test ortamında çalıştırılmalıdır. Çevrim dışı PHP testi yerel Redis ayarlarını yok sayar.

## License / Lisans

[MIT License](https://github.com/ramazansancar/mertskaplan_multitv/blob/main/LICENSE)

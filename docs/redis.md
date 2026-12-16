# Ortak Redis sunucusunu kullanma

Multi TV, YouTube yayın kimliklerini ve kısa süreli sorgu sonuçlarını Redis’te saklayabilir. Kanal listeleri, kullanıcı ayarları, NTV oynatma listeleri ve medya dosyaları bu önbelleğe yazılmaz. Mevcut bir Redis sunucusu yeterlidir. Compose yeni bir Redis servisi başlatmaz.

## Bağlantı ayarları

[.env.example](../.env.example) dosyasını örnek alarak `docker-compose.yaml` yanındaki `.env` dosyasına aşağıdaki değerleri ekleyin. Adres, port, yetkilendirme ve veritabanı bilgilerini kendi sunucunuza göre değiştirin.

```dotenv
MULTITV_REDIS_HOST=redis
MULTITV_REDIS_PORT=6379
MULTITV_REDIS_USERNAME=multitv
MULTITV_REDIS_PASSWORD=ornek-parolayi-degistirin
MULTITV_REDIS_DB=0
MULTITV_REDIS_PREFIX=multitv-prod
```

| Değişken | Varsayılan | Açıklama |
| --- | --- | --- |
| `MULTITV_REDIS_HOST` | Boş | Boşsa dosya önbelleği kullanılır. DNS adı veya IP girin. TLS için `tls://redis.example.org` biçimini kullanın. |
| `MULTITV_REDIS_PORT` | `6379` | Sunucunun bağlantı portu. |
| `MULTITV_REDIS_USERNAME` | Boş | Redis ACL kullanıcı adı. Yalnızca parola kullanan sunucularda boş bırakın. |
| `MULTITV_REDIS_PASSWORD` | Boş | Kimlik doğrulama gerekiyorsa sunucu parolasını girin. |
| `MULTITV_REDIS_DB` | `0` | Sayısal veritabanı. Sıfırdan farklıysa sunucuda `SELECT` izni gerekir. |
| `MULTITV_REDIS_PREFIX` | `multitv` | Kuruluma özel anahtar öneki. Örneğin üretimde `multitv-prod`, denemede `multitv-test-site` kullanabilirsiniz. |

Bu ayarlar yalnızca sunucu yöneticisine aittir. Parolayı kanal düzenleyicisine veya URL’ye yazmayın. `.env` dosyasını Git’e eklemeyin ve web üzerinden erişime açmayın. Kullanıcıya yalnızca kendi anahtarları üzerinde `GET`, `MGET` ve `SET` yetkisi verin. Örnekteki anahtar deseni `multitv-prod:youtube:*` şeklindedir. Birden fazla Multi TV örneğinin aynı önbelleği kullanması için sunucu, veritabanı ve önek aynı olmalıdır.

## Redis adresini belirleme

- **Aynı Docker ağında** Redis servisinin DNS adını ve konteyner içindeki portunu kullanın.
- **Farklı Compose projelerinde** Multi TV’yi ortak ağa da bağlayabilirsiniz. Aşağıdaki örneği `docker-compose.override.yaml` dosyanıza ekleyin. `ortak-ag` önceden var olan ağın adıdır. Redis’in bu ağda `redis` adıyla erişilebilir olduğunu doğrulayın. Redis portunu internete açmanız gerekmez.
- **Docker Desktop ana bilgisayarında** çalışan bir Redis’e erişmek için `host.docker.internal` kullanabilirsiniz. Konteyner içindeki `127.0.0.1`, konteynerin kendisine gider.

```yaml
services:
  multitv:
    networks: [default, ortak]
networks:
  ortak:
    external: true
    name: ortak-ag
```

Hazır imajı kullanıyorsanız Redis destekli sürümü seçip `docker compose up -d --no-build --wait multitv` çalıştırın. Kaynak koduyla kurulumda `MULTITV_IMAGE=multitv:local docker compose up -d --build --wait multitv` kullanın. Docker CLI ile çalıştırırken `docker run` komutuna `--env-file .env` ekleyin.

Docker dışında aynı değişkenleri PHP sürecinin ortamına aktarın ve [PhpRedis](https://phpredis.github.io/phpredis/Redis.html) eklentisini etkinleştirin. TLS kullanıyorsanız OpenSSL ve sunucu sertifikasını doğrulayacak güvenilir kök sertifikalar da gerekir. PHP kodu kendi başına `.env` dosyasını okumaz.

## Doğrulama ve geri dönüş

1. Bir YouTube kanalı açın. Redis’te `<önek>:youtube:<özet>` biçiminde süreli bir anahtar oluşur. Yetkili Redis istemcinizde örneğin `SCAN 0 MATCH multitv-prod:youtube:* COUNT 100` ile kontrol edebilirsiniz. Dönen imleç sıfır olana dek sonraki sayfalara bakın.
2. Ana sayfa birden fazla kanalı tek bir `MGET` isteğiyle okur. `/embed` ve `/detail` aynı anahtarları kullanır. Aynı kanala eşzamanlı soğuk isteklerde yinelenen sorguları azaltmak için en fazla 10 saniye geçerli bir `pending` işareti kullanılır. Başarılı yazma sırasında işaretin yerine [normal ömrü olan kayıt](../README.md#önbellek-ve-oynatma) gelir.
3. Bağlantı veya kimlik doğrulama başarısız olursa uygulama dosya önbelleğine döner. `docker compose logs --tail=50 multitv` ile Redis uyarısını kontrol edin. Sonraki isteklerde bağlantı yeniden denenir. Redis erişilebilirken dosyalara ikinci bir kopya yazılmaz.
4. Dosya moduna dönmek için `MULTITV_REDIS_HOST` değerini boşaltıp konteyneri yeniden oluşturun. Redis’teki kayıtlar süreleri dolunca silinir. Uygulama paylaşılan veritabanını temizlemez.

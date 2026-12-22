---
description: Portal kurulumu için gereksinimlerin listesi ve olası sorunlara çözümler
order: 1
---

# Kurulum

Burada herhangi bir incelik yoktur. Light Portal, SMF için diğer tüm modifikasyonlar gibi - paket yöneticisi aracılığıyla kurulabilir.

## Gereksinimler

- [SMF 2.1.x](https://download.simplemachines.org)
- JavaScript etkin modern bir tarayıcı
- İnternet (portal ve birçok eklenti, CDN'den betikler ve stiller yükler)
- PHP 8.2 veya daha yüksek
- Bazı dil dizelerini doğru bir şekilde yerelleştirmek için `intl` PHP uzantısı
- Sayfaları ve blokları dışa aktarmak/içe aktarmak için `dom` ve `simplexml` PHP uzantıları
- Eklentileri dışa aktarmak/içe aktarmak için `zip` PHP uzantısı
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info Not

Portal dosyalarıyla birlikte paketi [resmi katalogdan](https://custom.simplemachines.org/mods/index.php?mod=4244) indirmeniz ve forumunuzdaki paket yöneticisi aracılığıyla yüklemeniz yeterlidir.

:::

## Deneme

Bizim [Docker dosyalarımızı](https://github.com/dragomano/Light-Portal/tree/master/_docker) veya kendi tercih ettiğiniz LAMP/WAMP/MAMP uygulamasını deneyebilirsiniz.

### Docker

İlk çalıştırmadan önce depo kökünden `_docker` dizinine girin ve `.env.example` dosyasını `.env` olarak kopyalayın.

```sh
cd _docker
cp .env.example .env
```

PowerShell’de `Copy-Item .env.example .env` komutunu kullanın.

`.env` dosyasını düzenleyin ve `PHP_VERSION` ile `SMF_VERSION` değerlerini boş bırakmayın. Yapılandırmayı doğrulayıp kapsayıcıları `_docker` dizininden başlatın.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

Compose `.env.example` dosyasını kendiliğinden yüklemez. Sürüm yoksa veya boşsa yapılandırma `.env` dosyasını belirten bir mesajla durur. Bu kontrol olmasa boş `PHP_VERSION`, Dockerfile varsayılanını geçersiz kılar ve `php:-fpm` adlı geçersiz bir imaj oluşturur.

SMF indirmesi Cloudflare denetimi gibi bir nedenle HTTP 403 hatası verirse tam kurulum ZIP’ini ve dil ZIP’lerini tarayıcıdan [resmî SMF indirme sitesinden](https://download.simplemachines.org) indirin. `SMF_VERSION=2.1.8` için bunları `_docker/dockerfiles/downloads` dizinine aşağıdaki adlarla yerleştirin.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (isteğe bağlı, örneğin `smf_2-1-8_language-russian.zip` veya `smf_2-1-8_language-spanish_es.zip`)

Başka bir SMF sürümü için, dosya isimlerindeki sürümü, noktaları tire ile değiştirerek, `.env` ile eşleşecek şekilde ayarlayın. Aynı Compose komutunu yineleyin. Derleme yerel arşivleri kullanır, eksik kurulum paketini indirir, yönlendirmeleri izler ve HTTP hatalarını bildirir. Her ZIP çıkarılmadan önce denetlenir. Tam kurulum paketini kullanın. GitHub kaynak arşivinin dizilimi farklıdır ve ek kurulum gerektirir.

Dil paketleri yalnızca `_docker/dockerfiles/downloads` dizininden alınır. Buradaki tüm `smf_<version>_language-<language>.zip` dosyaları kurulur. Başka bir dil kullanmak için Dockerfile’ı değiştirmeniz gerekmez. Dil arşivi yoksa yalnızca kurulum paketi kullanılır ve SMF yerleşik İngilizce dosyalarını korur.

`_docker/dockerfiles/dump.sql` veritabanının başlangıç şablonudur. İmaj `_docker/dockerfiles/mariadb/Dockerfile` ile oluşturulurken `_docker/dockerfiles/mariadb/render-smf-dump.sh`, `.env` içindeki `SMF_VERSION` ile `smfVersion` değerini, yönetici bilgi dosyalarını ve kurulum günlüğünü günceller. Dökümü düzenlemek veya başlangıçta `/docker-entrypoint-initdb.d` dizinine yazma izni vermek gerekmez. MariaDB dökümü yalnızca birim oluşturulurken içe aktarır. Böylece aktarımın sürüm değişikliklerinde düzenlenmesi ve `/docker-entrypoint-initdb.d`'nin konteyner başlangıcında yazılabilir olması gerekmez. MariaDB aktarımı sadece veritabanı depolama birimi oluşturulurken içeri alır; `SMF_VERSION`'u değiştirdikten sonra depolama birimini `docker compose --env-file .env down -v` before `up -d --build` komutuyla yeniden oluşturun; bunun veritabanındaki verileri sileceğini unutmayın.

#### Tarayıcı uyarısı olmadan HTTPS

nginx imajında tarayıcının güvenmediği kendinden imzalı bir sertifika vardır. Kurulum betiğini bir kez çalıştırın. Betik [mkcert](https://github.com/FiloSottile/mkcert) ile sisteme yerel bir sertifika yetkilisi ekler ve sertifikayı Git’in yok saydığı `_docker/dockerfiles/nginx/certs` dizinine yazar.

```sh
sh _docker/setup-https.sh
```

Windows’ta `.\_docker\setup-https.ps1` betiğini kullanın. Betik mkcert’in eksik olduğunu bildirirse önce onu kurun. Sertifikayı imaja eklemek için nginx’i yeniden oluşturun.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

Sertifika `localhost`, `127.0.0.1` ve `::1` için geçerlidir. `https://localhost` uyarı vermeden açılır. Betiği yeniden çalıştırın ve süresi geçtikten sonra yeniden oluşturun. Firefox ayrı bir güven deposu kullanır. Windows veya macOS’ta uyarı sürerse `about:config` içinde `security.enterprise_roots.enabled` değerini `true` yapın.

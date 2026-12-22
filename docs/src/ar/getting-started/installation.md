---
description: قائمة بمتطلبات تركيب البوابة، فضلا عن حلول للمشاكل المحتملة
order: 1
---

# تثبيت

لا توجد أي دقائق هنا. Light Portal يمكن تثبيتها مثل أي تعديل آخر لـ SMF - من خلال مدير الحزمة.

## المتطلبات

- [SMF 2.1.x](https://download.simplemachines.org)
- متصفح حديث مع تفعيل JavaScript
- الإنترنت (البوابة والعديد من الإضافات تقوم بتحميل السكربتات والأنماط من CDN)
- PHP 8.2 أو إصدار أحدث
- امتداد PHP `intl` لتوطين بعض سلاسل اللغة بشكل صحيح
- امتدادات PHP `dom` و `simplexml` لتصدير/استيراد الصفحات والكتل
- امتداد PHP `zip` لتصدير/استيراد الإضافات
- MySQL 5.7+ / MariaDB 10.5+ / PostgreSQL 12+

:::info ملاحظة

يكفي تنزيل الحزمة التي تحتوي على ملفات البوابة من [الدليل الرسمي](https://custom.simplemachines.org/mods/index.php?mod=4244) ورفعها عبر مدير الحزم في منتداك.

:::

## Testing

يمكنك تجربة [ملفات Docker](https://github.com/dragomano/Light-Portal/tree/master/_docker) أو تطبيق LAMP/WAMP/MAMP المفضّل.

### Docker

من جذر المستودع، انتقل إلى `_docker` وانسخ `.env.example` إلى `.env` قبل التشغيل الأول.

```sh
cd _docker
cp .env.example .env
```

في PowerShell، استخدم `Copy-Item .env.example .env`.

عدّل `.env` حسب الحاجة واترك `PHP_VERSION` و`SMF_VERSION` بقيم غير فارغة. تحقّق من الإعدادات وشغّل الحاويات من `_docker`.

```sh
docker compose --env-file .env config --quiet
docker compose --env-file .env up -d --build
```

لا يحمّل Compose ملف `.env.example` تلقائيًا. إذا غاب أحد الإصدارين أو كان فارغًا، يتوقف التحقق برسالة تشير إلى `.env`. دون التحقق، تتجاوز قيمة `PHP_VERSION` الفارغة قيمة Dockerfile الافتراضية وتنتج اسم الصورة غير الصالح `php:-fpm`.

إذا فشل تنزيل SMF برمز HTTP 403، مثلًا عند فحص Cloudflare للمتصفح، نزّل حزمة التثبيت الكاملة وحزم اللغات من [موقع تنزيل SMF الرسمي](https://download.simplemachines.org) وضعها في `_docker/dockerfiles/downloads`. هذه أسماء الملفات للإصدار `SMF_VERSION=2.1.8`.

- `smf_2-1-8_install.zip`
- `smf_2-1-8_language-<your_language>.zip` (اختياري، مثل `smf_2-1-8_language-russian.zip` أو `smf_2-1-8_language-spanish_es.zip`)

مع إصدار آخر، طابق أسماء الملفات مع الإصدار في `.env` باستبدال النقاط بشرطات. أعد أمر Compose للبناء من جديد. يستخدم البناء الأرشيفات المحلية إن وجدت، وينزّل حزمة التثبيت عند غيابها مع اتباع التحويلات والإبلاغ عن أخطاء HTTP. يفحص كل ZIP قبل فكّه. استخدم حزمة التثبيت الكاملة، إذ يختلف تنظيم أرشيف مصدر GitHub ويتطلب إعدادًا إضافيًا.

تُؤخذ حزم اللغات من `_docker/dockerfiles/downloads` فقط. يُثبَّت كل ملف يطابق `smf_<version>_language-<language>.zip` في هذا المجلد، لذا لا حاجة إلى تعديل Dockerfile لاستخدام لغة أخرى. إذا لم توجد حزمة لغة، تُستخدم حزمة التثبيت وحدها ويحتفظ SMF بملفاته الإنجليزية المضمّنة.

يهيّئ `_docker/dockerfiles/dump.sql` قاعدة البيانات ويعمل قالبًا. تُبنى الصورة من `_docker/dockerfiles/mariadb/Dockerfile`، ويحدّث `_docker/dockerfiles/mariadb/render-smf-dump.sh` الإصدار في `smfVersion` وملفات معلومات الإدارة وسجل التثبيت من `SMF_VERSION` في `.env`. لذا يبقى القالب على حاله ولا تلزم صلاحية الكتابة إلى `/docker-entrypoint-initdb.d` عند التشغيل. تستورد MariaDB القالب عند إنشاء وحدة التخزين فقط. بعد تغيير `SMF_VERSION`، أعد إنشاء الوحدة بـ `docker compose --env-file .env down -v` ثم `up -d --build`. يؤدي ذلك إلى حذف بيانات القاعدة.

#### HTTPS دون تحذيرات المتصفح

تضم صورة nginx شهادة موقّعة ذاتيًا لا يثق بها المتصفح. شغّل برنامج الإعداد مرة واحدة ليضيف [mkcert](https://github.com/FiloSottile/mkcert) سلطة تصديق محلية إلى مخزن ثقة النظام ويحفظ الشهادة في `_docker/dockerfiles/nginx/certs`، وهو مسار يتجاهله Git.

```sh
sh _docker/setup-https.sh
```

على Windows شغّل `.\_docker\setup-https.ps1`. ثبّت mkcert إذا أبلغ البرنامج عن غيابه، ثم أعد بناء nginx لتضمين الشهادة.

```sh
cd _docker
docker compose --env-file .env up -d --build
```

الشهادة صالحة لـ `localhost` و`127.0.0.1` و`::1`، لذا يفتح `https://localhost` دون تحذير. أعد تشغيل البرنامج والبناء بعد انتهاء صلاحيتها. لفايرفوكس مخزن ثقة منفصل. إذا استمر التحذير على Windows أو macOS، فاضبط `security.enterprise_roots.enabled` على `true` في `about:config`.

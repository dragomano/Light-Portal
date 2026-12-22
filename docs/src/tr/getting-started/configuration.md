---
description: Mevcut portal ayarlarının kısa bir özeti
order: 3
outline: [ 2, 3 ]
---

# Portal ayarları

Portal ayarlarını açmak için ana forum menüsündeki öğe veya yönetici panelindeki ilgili bölüm aracılığıyla hızlı erişimi kullanın.

Mevcut ayarların her birini ayrıntılı olarak tanımlamayacağız, yalnızca en önemli olanları anacağız.

## Genel ayarlar

Bu bölümde portal ön sayfasını tamamen özelleştirebilir, bağımsız modu etkinleştirebilir ve portal öğelerine erişmek için kullanıcı izinlerini değiştirebilirsiniz.

### Ön sayfa ve makaleler için ayarlar {#settings-for-the-front-page-and-articles}

Portal ana sayfasının içeriğini değiştirmek için uygun "portal ana sayfası" modunu seçin:

- Devre dışı
- Belirli bir sayfa (yalnızca seçilen sayfa görüntülenecektir)
- Seçili kategorilerdeki tüm sayfalar
- Seçili sayfalar
- Seçili forumlardaki tüm konular
- Seçili konular
- Seçili bölümler

### Bağımsız mod

Bu kendi ana sayfanızı belirleyebileceğiniz ve ana menüden (kullanıcı listesi, takvim vb.) istenmeyen öğeleri kaldırabileceğiniz bir moddur. Örneğin, forum kökünde `portal.php` dosyasına bakın.

### Izinler

Portalın bloklarına ve sayfalarına kimlerin erişebileceğini ve hangi işlemleri yapabileceğini belirleyin.

## Sayfalar ve bloklar

Bu bölümde, sayfaların ve blokların oluşturulması ve görüntülenmesi sırasında kullanılan genel ayarları değiştirebilirsiniz.

## Paneller

Bu bölümde, mevcut portal panellerinin bazı ayarlarını değiştirebilir ve bu panellerdeki blokların yönünü özelleştirebilirsiniz.

![Portal panelleri](panels.png)

## Çeşitli

Bu bölümde, şablon ve eklenti geliştiricileri için faydalı olabilecek portalın çeşitli yardımcı ayarlarını değiştirebilirsiniz.

### Uyumluluk modu

- Light Portal’ı benzer modifikasyonlarla birlikte kullanmak için `action` parametresini değiştirin. Ana sayfa belirttiğiniz adreste açılır.
- `action` parametresinde olduğu gibi, portal sayfalarının farklı URL’lerde açılması için `page` parametresini değiştirin.

### Bakım

- Portal tablolarının haftalık optimizasyonu - bu seçeneği etkinleştirerek, haftada bir kez veritabanındaki portal tablolarındaki boş değerler içeren satırların silinmesini ve tabloların optimize edilmesini sağlayabilirsiniz.

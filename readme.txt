=== Para Birimi ve Günlük Kur Takip ===
Contributors: oguzgulay
Requires at least: 6.5
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WooCommerce ürünlerinin kaynak fiyatlarını farklı para birimlerinde saklar, TCMB Döviz Satış kurlarıyla TL satış fiyatlarını üretir.

== Description ==

Para Birimi ve Günlük Kur Takip, WooCommerce mağaza ve sipariş para birimini TRY olarak korurken ürünlerin kaynak normal ve indirimli fiyatlarını TRY, USD, EUR veya yönetici tarafından etkinleştirilen diğer para birimlerinde yönetir.

* TCMB ForexSelling (Döviz Satış) kurunu kullanır.
* TCMB tarafından 100 birim üzerinden yayımlanan değerleri tek birim fiyatına dönüştürür.
* Türkiye saatiyle her gün 09.00 ve 16.45'te kur kontrolü yapar.
* Başarısız kontrolde 15 dakika arayla en fazla 5 ek deneme yapar.
* Her para birimi için TCMB otomatik veya manuel sabit kur seçilebilir.
* Kur değişince ilgili dövizli ürünlerin TL karşılıklarını arka planda yeniden hesaplar.
* Ürün, varyasyon, hızlı düzenleme ve toplu düzenleme ekranlarında kaynak fiyat alanları sunar.
* Yönetim başlangıç ekranında güncel kur, kur tarihi ve güncellik durumunu gösterir.
* Geçerli kur alınamazsa son geçerli TL fiyatını korur; kuru otomatik olarak 1 kabul etmez.

== Installation ==

1. Eklenti klasörünü /wp-content/plugins/ altına yükleyin.
2. WordPress yönetim panelinden WooCommerce'i etkinleştirin.
3. Para Birimi ve Günlük Kur Takip eklentisini etkinleştirin.
4. WooCommerce mağaza para biriminin TRY olduğunu doğrulayın.
5. Kur Takibi > Ayarlar ekranından kullanılacak para birimlerini ve kur kaynağını seçin.

== Frequently Asked Questions ==

= Müşteri döviz fiyatı görür mü? =

Hayır. WooCommerce satış fiyatları ve siparişler TL olarak tutulur. Döviz yalnızca ürünün kaynak fiyat bilgisidir.

= TCMB bağlantısı kurulamazsa ne olur? =

Son geçerli kur ve TL fiyat korunur. Yönetici panelinde hata ve güncellik uyarısı gösterilir.

= Eklenti kaldırıldığında fiyatlar silinir mi? =

Hayır. WooCommerce'e son yazılan TL fiyatlar, kaynak fiyat meta verileri ve kur geçmişi otomatik silinmez.

== Changelog ==

= 1.0.0 =

* Bağımsız depo ve ürün adı oluşturuldu.
* TCMB ve manuel kur yönetimi, dinamik para birimleri ve WooCommerce kaynak fiyat entegrasyonu belgelendi.

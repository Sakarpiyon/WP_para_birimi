# Para Birimi ve Günlük Kur Takip

WooCommerce ürünlerinin kaynak fiyatlarını farklı para birimlerinde saklayan, müşteriye gösterilen satış fiyatlarını güncel kurla Türk lirasına çeviren WordPress eklentisidir.

## Temel özellikler

- WooCommerce mağaza para birimi ve siparişleri her zaman TRY olarak kalır.
- Ürün ve varyasyonlarda kaynak para birimi, kaynak normal fiyat ve kaynak indirimli fiyat saklanır.
- TCMB `today.xml` kaynağındaki **Döviz Satış (`ForexSelling`)** değeri kullanılır.
- `Unit` alanı dikkate alınır; örneğin 100 JPY için yayımlanan kur tek JPY değerine normalleştirilir.
- Para birimi bazında TCMB otomatik kur veya manuel sabit kur seçilebilir.
- Türkiye saatiyle her gün 09.00 ve 16.45'te kontrol yapılır; başarısızlıkta 15 dakika arayla en fazla 5 ek deneme planlanır.
- Kur değiştiğinde ilgili ürünlerin TL fiyatları yüzlük gruplar halinde arka planda yeniden hesaplanır.
- Yönetim panelinde kur durumu, son kontrol, son başarılı alım ve ürün dağılımı görüntülenir.

## Gereksinimler

- WordPress 6.5 veya üzeri
- PHP 8.1 veya üzeri
- WooCommerce
- Mağaza para birimi: TRY

## Kurulum

1. Bu depoyu `wp-content/plugins/para-birimi-gunluk-kur-takip` dizinine kopyalayın.
2. WooCommerce'in etkin olduğundan emin olun.
3. WordPress yönetim panelinden eklentiyi etkinleştirin.
4. **Kur Takibi > Ayarlar** ekranında para birimlerini ve kur kaynaklarını yapılandırın.
5. İlk kur alımı için **Şimdi Kontrol Et** düğmesini kullanın.

## Belgeler

- [Mimari](docs/architecture.md)
- [Kur yönetimi ve işletim](docs/operations.md)
- [Entegrasyon sözleşmesi](docs/integration.md)
- [Test rehberi](docs/testing.md)
- [Değişiklik geçmişi](CHANGELOG.md)

## Hızlı test

```bash
node tests/static.cjs
php tests/integration.php /absolute/path/to/wp-load.php
php tests/tcmb-smoke.php /absolute/path/to/wp-load.php
```

Son komut TCMB'ye gerçek ağ isteği gönderir ve test WordPress veritabanındaki kur durumunu günceller. Ayrıntılar için [test rehberine](docs/testing.md) bakın.

## Geriye dönük uyumluluk

Eklentinin görünen adı değiştirilmiş olsa da mevcut kurulumlar ve Fiyat Yöneticisi entegrasyonu bozulmasın diye `ArslanCurrencyManager` namespace'i, `ACM_*` sabitleri, `acm_*` genel API fonksiyonları, `_acm_*` meta anahtarları ve `acm_rate_history` tablosu korunur.

## Lisans ve geliştirici

GPL-2.0-or-later lisansı ile dağıtılır.

Geliştirici: [Oğuz GÜLAY](https://www.linkedin.com/in/oguzgulay/)

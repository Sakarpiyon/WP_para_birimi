# Test rehberi

## Statik test

```bash
node tests/static.cjs
```

Önyükleyici, güvenlik kontrolleri, TCMB alanı, zamanlama, WooCommerce hook'ları, genel API ve yönetim ekranlarının beklenen sözleşmesini denetler.

## WordPress/WooCommerce entegrasyon testi

```bash
php tests/integration.php /absolute/path/to/wp-load.php
```

Geçici bir ürün üzerinde kaynak fiyat kaydı, TL dönüşümü, sipariş satırı anlık görüntüsü, manuel kur, dinamik para birimi ve güncellik durumunu sınar; oluşturduğu geçici veriyi temizler.

## Canlı TCMB duman testi

```bash
php tests/tcmb-smoke.php /absolute/path/to/wp-load.php
```

TCMB'ye gerçek istek gönderir; USD, EUR ve JPY kurlarının pozitif olduğunu ve JPY `Unit` normalizasyonunu doğrular. Bu test WordPress veritabanındaki kur durumunu ve geçmişini günceller, bu nedenle yalnız test/staging ortamında çalıştırılmalıdır.

## PHP sözdizimi

```bash
php -l arslan-currency-manager.php
php -l includes/Plugin.php
php -l includes/Rates.php
php -l includes/Products.php
php -l includes/Admin.php
```

Dağıtımdan önce tüm PHP dosyaları için aynı kontrol uygulanmalıdır.

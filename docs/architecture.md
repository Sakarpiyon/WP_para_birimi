# Mimari

## Bileşenler

- `arslan-currency-manager.php`: eklenti önyükleyicisi, sürüm sabitleri, autoloader ve genel entegrasyon API'si.
- `includes/Plugin.php`: bileşenlerin kaydı, etkinleştirme/devre dışı bırakma ve günlük kur zamanlayıcısı.
- `includes/Rates.php`: ayarlar, TCMB XML alımı, kur doğrulama, birim normalizasyonu, manuel kur ve kur geçmişi.
- `includes/Products.php`: ürün/varyasyon kaynak fiyat alanları, WooCommerce TL fiyat türetimi, liste/hızlı/toplu düzenleme ve yeniden fiyatlama kuyruğu.
- `includes/Admin.php`: bağımsız yönetim menüsü, genel bakış, ayarlar, uyarılar ve WordPress başlangıç ekranı bileşeni.
- `admin/views/`: yönetim ekranı sunumları.

## Fiyat akışı

1. Yönetici ürünün kaynak para birimini ve kaynak fiyatlarını kaydeder.
2. TRY dışındaki para birimi için aktif kur `Rates::rate()` üzerinden alınır.
3. Kaynak fiyat kurla çarpılır ve yapılandırılmış TL yuvarlaması uygulanır.
4. Sonuç WooCommerce'in `_regular_price`, `_sale_price` ve `_price` alanlarına TL olarak yazılır.
5. Kullanılan kur ile kur tarihi ürün meta verisinde anlık görüntü olarak saklanır.
6. Kur değiştiğinde yalnız ilgili para birimine bağlı ürünler, 100 ürünlük arka plan işleriyle yeniden fiyatlanır.

## Veri kalıcılığı

Ürün kaynak bilgileri `_acm_source_currency`, `_acm_source_regular`, `_acm_source_sale`, `_acm_conversion_rate` ve `_acm_rate_date` meta alanlarında tutulur. Kur ayarları `acm_settings`, güncel durum `acm_rate_state` seçeneklerinde; geçmiş ise `{prefix}acm_rate_history` tablosunda saklanır.

Eklentinin devre dışı bırakılması veya kaldırılması verileri otomatik silmez. Bu tercih satış fiyatlarının ve denetim geçmişinin yanlışlıkla kaybolmasını engeller.

## Yetkilendirme ve güvenlik

- Yönetim ekranları ve işlemler `manage_woocommerce` yetkisi gerektirir.
- Form işlemleri WordPress nonce doğrulaması kullanır.
- TCMB çağrısı `wp_safe_remote_get()` ile, zaman aşımı ve sınırlı yönlendirme kullanılarak yapılır.
- XML, ağ erişimini kapatan `LIBXML_NONET` ile ayrıştırılır.
- Geçersiz veya eksik kur hiçbir zaman 1 olarak varsayılmaz.

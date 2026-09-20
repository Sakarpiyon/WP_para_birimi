# Entegrasyon sözleşmesi

WooCommerce mağaza para birimi TRY olarak kalır. `_regular_price`, `_sale_price` ve `_price` her zaman müşteriye gösterilecek TL tutarlarıdır.

Kaynak fiyat meta alanları:

- `_acm_source_currency`: `TRY` veya Kur Takibi ayarlarından etkinleştirilmiş üç harfli para birimi kodu
- `_acm_source_regular`: kaynak normal fiyat
- `_acm_source_sale`: kaynak indirimli fiyat
- `_acm_conversion_rate`: son TL dönüşüm kuru
- `_acm_rate_date`: kullanılan kur tarihi

## Genel API

Diğer eklentiler aşağıdaki genel fonksiyonları kullanmalıdır:

| Fonksiyon | Dönüş | Açıklama |
| --- | --- | --- |
| `acm_get_active_rate(string $currency)` | `?float` | Para biriminin aktif TL kurunu verir. |
| `acm_convert_to_try(float $amount, string $currency)` | `?float` | Kaynak tutarı aktif kur ve yuvarlama ayarıyla TL'ye çevirir. |
| `acm_get_enabled_currencies()` | `array` | TRY ve etkin kaynak para birimlerini kod/etiket olarak verir. |
| `acm_get_product_source_prices(int $product_id)` | `?array` | Ürünün kaynak para birimi, fiyatları ve son kur anlık görüntüsünü verir. |
| `acm_update_product_source_prices(int $product_id, string $currency, $regular, $sale)` | `bool` | Kaynak fiyatları doğrular, kaydeder ve TL karşılığını üretir. |

Geçerli kur yoksa kur ve dönüşüm fonksiyonları sessizce 1 kabul etmez; `null` döndürür.

Fiyat Yöneticisi ve diğer eklentiler meta alanlarına doğrudan yazmak yerine `acm_update_product_source_prices()` fonksiyonunu kullanmalıdır. Böylece doğrulama, TL türetme ve kur anlık görüntüsü tek yerde kalır.

## Davranış sözleşmesi

- TRY ürünlerinde kur 1'dir ve kaynak fiyat doğrudan WooCommerce fiyatına aktarılır.
- Dövizli üründe geçerli kur yoksa güncelleme başarısız olur; mevcut TL fiyat değiştirilmez.
- Kaynak indirimli fiyat boşsa WooCommerce indirimli fiyatı temizlenir.
- Sipariş satırına satın alma anındaki kaynak fiyat ve kur bilgileri `_acm_*` meta alanlarıyla eklenir.
- Eklentinin görünen adının değişmesi API veya veri anahtarlarını değiştirmez.

Eklenti devre dışı bırakılırsa son üretilen WooCommerce TL fiyatları korunur. Kaynak fiyatlar ve kur geçmişi kaldırma sırasında otomatik silinmez.

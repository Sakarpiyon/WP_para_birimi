# Kur yönetimi ve işletim

## Otomatik kur kaynağı

Eklenti `https://www.tcmb.gov.tr/kurlar/today.xml` adresini okur ve her etkin para birimi için `ForexSelling` alanını kullanır. `Unit` değeri 1'den büyükse yayımlanan değer bu sayıya bölünerek tek birim kuru hesaplanır.

## Zamanlama

Günlük ana kontroller sunucunun saat diliminden bağımsız biçimde `Europe/Istanbul` saat dilimine göre planlanır:

- 09.00: erişilebilir son resmi kuru ve sabah durumunu doğrular.
- 16.45: TCMB'nin normal iş günündeki günlük yayınından sonra yeni kuru almayı hedefler.

Kontrol başarısızsa aynı çalıştırma için 15 dakika arayla en fazla 5 ek deneme planlanır. Başarı halinde yeni deneme oluşturulmaz. WordPress Cron trafikle tetiklendiği için düşük trafikli sitelerde sistem cronunun `wp-cron.php` çağırması önerilir.

## Manuel kur

Her etkin para birimi bağımsız olarak manuel moda alınabilir. Manuel değer pozitif bir sayı olmalıdır ve değiştirilene kadar sabit kalır. Manuel kur kullanılan para birimi otomatik TCMB alımına dahil edilmez.

## Güncellik ve hata davranışı

- Son kontrol, son başarılı alım, kur tarihi ve son hata yönetim ekranında tutulur.
- TCMB modundaki kur iki günden eskiyse yönetici uyarılır.
- Ağ, HTTP, XML veya eksik kur hatasında son geçerli kur ve WooCommerce TL fiyatları korunur.
- Başarılı yeni kur alımında etkilenen ürünler arka planda yeniden fiyatlanır.

## Yayına alma kontrol listesi

1. WooCommerce mağaza para biriminin TRY olduğunu doğrulayın.
2. Kullanılacak para birimlerini ekleyin ve kur modlarını seçin.
3. **Şimdi Kontrol Et** ile ilk kuru alın.
4. Yönetim başlangıç ekranında kur tarihi ve durumun güncel olduğunu doğrulayın.
5. TRY ve dövizli birer test ürününde normal/indirimli fiyat dönüşümünü kontrol edin.
6. `wp-cron.php` çalışmasının engellenmediğini doğrulayın.

# Bursa Kitap Takası

![PHP](https://img.shields.io/badge/PHP-8%2B-1B4332?style=flat-square)
![MySQL](https://img.shields.io/badge/MySQL-UTF8MB4-C45D35?style=flat-square)
![PDO](https://img.shields.io/badge/Veritaban%C4%B1-PDO%20Prepared%20Statements-2D6A4F?style=flat-square)
![Framework](https://img.shields.io/badge/Ba%C4%9F%C4%B1ml%C4%B1l%C4%B1k-Saf%20PHP%20%2F%20CSS%20%2F%20JS-5B645E?style=flat-square)

**Bursa Kitap Takası**, üniversite öğrencilerinin kampüste ders kitaplarını WhatsApp gruplarında kaybolmadan, doğrudan ve ücretsiz olarak takas edebilmesi için geliştirilmiş tam teşekküllü bir web uygulamasıdır.

Harici bir framework veya Composer kurulumu gerektirmez; doğrudan **XAMPP**, **MAMP** veya **Laragon** üzerinde çalışır.

---

## Öne Çıkan Özellikler

- **Editoryal Bağımsız Kitabevi Estetiği:** Sıcak kağıt kremi (`#F8F6F1`), Bursa Yeşili (`#1B4332`) ve Kitap Ayracı Kiremit (`#C45D35`) renk paleti; `Fraunces` ve `Plus Jakarta Sans` tipografisi ile mobil uyumlu modern kart tasarımı.
- **Canlı Arama ve Durum Filtresi:** Kitap adı, yazar, bölüm veya takas tercihine göre anlık AJAX araması (`api-ilanlar.php`) ve kitap durumu filtresi (`Yeni gibi`, `İyi durumda`, `Notlu`, `Yıpranmış`).
- **Tam Üyelik Sistemi:** `password_hash()` / `password_verify()` ve PHP native `$_SESSION` oturum yönetimi (`kayit.php`, `giris.php`, `cikis.php`).
- **Güvenli Kitap Fotoğrafı Yükleme:** Yalnızca `JPG`, `PNG` ve `WEBP` kabul eden (gerçek MIME + `getimagesize` doğrulamalı), en fazla 3 MB boyutlu ve rastgele isimli yükleme sistemi + 8 adet hazır editoryal SVG kapak görseli (`uploads/samples/`).
- **Takas Teklifi & 3 Sekmeli Hesabım Paneli (`panelim.php`):**
  1. **İlanlarım:** Düzenle / Sil kısayolları ve bekleyen teklif sayısı rozetleri.
  2. **Gelen Takas İstekleri:** Kabul Et / Reddet aksiyonları (kabul edilince iletişim için öğrenci e-postası açılır).
  3. **Gönderdiğim İstekler:** `Bekliyor` / `Kabul Edildi` / `Reddedildi` durum rozetleri ve mükerrer bekleyen istek engeli.

---

## Güvenlik Mimarisi

| Güvenlik Katmanı | Uygulama Detayı |
|---|---|
| **Yetkilendirme & IDOR Koruması (`HTTP 403`)** | `ilan-duzenle.php`, `ilan-sil.php` ve `takas-islem.php` dosyalarının en başında veritabanından kaydın `kullanici_id` değeri çekilerek `$_SESSION['kullanici_id']` ile karşılaştırılır. Başkasının ilanına URL (`GET`) veya form (`POST`) üzerinden yapılan yetkisiz erişim denemeleri **`HTTP 403 Forbidden`** ve net Türkçe uyarıyla reddedilir. Ayrıca `UPDATE` / `DELETE` sorgularında ek savunma olarak `WHERE id = ? AND kullanici_id = ?` koşulu bulunur. |
| **SQL Enjeksiyon Koruması (PDO)** | Tüm veritabanı sorguları `PDO::ATTR_EMULATE_PREPARES => false` ayarıyla **PDO Prepared Statements** üzerinden çalıştırılır. |
| **CSRF Koruması** | Giriş, kayıt, çıkış, ilan ekleme, düzenleme, silme, takas isteği gönderme ve onay/red dahil tüm `POST` formlarında `hash_equals()` ile doğrulanan oturuma özel CSRF token kullanılır. |
| **XSS Koruması** | Tüm kullanıcı kaynaklı çıktılar `e()` yardımcısı (`htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')`) ile kaçışlanır. |
| **Oturum Güvenliği** | `HttpOnly` ve `SameSite=Lax` çerez bayrakları + giriş/kayıt sonrası `session_regenerate_id(true)`. Oturumsuz korumalı sayfa erişimleri (`ilan-ekle.php`, `panelim.php`) giriş sayfasına yönlendirilir. |
| **Dosya Yükleme Güvenliği** | `finfo` MIME doğrulaması, `getimagesize()` kontrolü, 3 MB sınırı, `bin2hex(random_bytes(16))` ile rastgele dosya adı ve `uploads/.htaccess` ile script yürütme engeli. |

---

## Proje Yapısı

```text
bursa-kitap-takasi/
├── config/
│   └── db.php               # Tek noktadan PDO MySQL bağlantısı
├── includes/
│   ├── auth.php             # Oturum, CSRF, XSS, görsel yükleme ve 403/404 yardımcıları
│   ├── header.php           # Ortak HTML5 üst bilgi ve duyarlı navigasyon
│   └── footer.php           # Ortak alt bilgi
├── assets/
│   ├── css/style.css        # Saf CSS3 (CSS Variables, Flexbox, Grid)
│   └── js/app.js            # Vanilla JS (canlı arama, önizleme, sekmeler)
├── uploads/
│   ├── .htaccess            # Yüklenen klasörde PHP yürütme engeli
│   └── samples/             # 8 adet editoryal SVG kitap kapağı
├── database.sql             # Veritabanı şeması + örnek kullanıcı/ilan/istek verileri
├── index.php                # Ana sayfa vitrini, canlı arama ve durum filtresi
├── api-ilanlar.php          # Canlı arama JSON uç noktası
├── kayit.php / giris.php / cikis.php
├── ilan-ekle.php / ilan-detay.php / ilan-duzenle.php / ilan-sil.php
├── panelim.php / takas-islem.php
└── README.md
```

---

## Kurulum Adımları (XAMPP / MAMP / Laragon)

### 1. Projeyi Sunucu Kök Dizinine Yerleştirin
Depoyu yerel web sunucunuzun kök dizinine klonlayın veya kopyalayın:
- **MAMP (macOS):** `/Applications/MAMP/htdocs/bursa-kitap-takasi`
- **XAMPP (macOS):** `/Applications/XAMPP/htdocs/bursa-kitap-takasi`
- **XAMPP (Windows):** `C:\xampp\htdocs\bursa-kitap-takasi`
- **Laragon (Windows):** `C:\laragon\www\bursa-kitap-takasi`

### 2. Veritabanını İçe Aktarın (`database.sql`)

**phpMyAdmin üzerinden (Önerilen):**
1. Apache ve MySQL servislerini başlatın.
2. phpMyAdmin'i açın (`http://localhost:8888/phpMyAdmin` veya `http://localhost/phpmyadmin`).
3. Üst menüden **İçe Aktar (Import)** sekmesine geçin, proje kökündeki `database.sql` dosyasını seçip içe aktarın.
4. `bursa_kitap_takasi` veritabanı (`kullanicilar`, `ilanlar`, `takas_istekleri`), 2 hazır test öğrenci hesabı, 8 ders kitabı ilanı ve 2 örnek takas isteği otomatik olarak oluşacaktır.

**MySQL CLI üzerinden:**
```bash
mysql -u root -p < database.sql
```

### 3. Veritabanı Bağlantısını Kontrol Edin (`config/db.php`)
Bağlantı ayarları tek bir dosyada toplanmıştır: **`config/db.php`**
- **MAMP (macOS):** Varsayılan port `8889`, kullanıcı `root`, şifre `root` (veya MAMP `unix_socket`).
- **XAMPP / Laragon:** Kullanıcı `root`, şifre boş (`''`), host `127.0.0.1`, port `3306` olacak şekilde `$dsn` satırını `mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4` biçiminde kullanabilirsiniz.

### 4. Uygulamayı Tarayıcıda Açın
- **MAMP:** `http://localhost:8888/bursa-kitap-takasi/`
- **XAMPP / Laragon:** `http://localhost/bursa-kitap-takasi/`

---

## Hazır Demo Hesapları

`database.sql` içe aktarıldığında aşağıdaki iki test hesabı (şifre: **`123456`**) ve 8 kitap ilanı hazır gelir:

| Öğrenci | E-posta | Şifre | Sahip Olduğu Örnek İlanlar |
|---|---|---|---|
| **Topluluk Başkanı Ece** | `ece@uludag.edu.tr` | `123456` | `#1` Calculus 1 (Thomas), `#3` Algoritma ve Programlamaya Giriş, `#5` Lineer Cebir, `#7` İşletmeye Giriş |
| **Bedirhan** | `bedirhan@uludag.edu.tr` | `123456` | `#2` Veritabanı Sistemleri, `#4` Genel Fizik 1 (Serway), `#6` Web Tabanlı Programlama, `#8` Bilgisayar Ağları |

---

## Güvenlik Kuralı Testi (IDOR / HTTP 403)

1. `ece@uludag.edu.tr` / `123456` hesabıyla giriş yapın.
2. Bedirhan'a ait olan `#2` numaralı ilanı düzenlemek veya silmek için adres çubuğuna şu URL'leri yazın:
   - `ilan-duzenle.php?id=2`
   - `ilan-sil.php?id=2`
3. **Beklenen Sonuç:** Sunucu her iki istekte de **`HTTP 403 Forbidden`** döndürür ve şu uyarıyı gösterir:
   > *"Bu ilanı düzenleme veya silme yetkiniz yok. Yalnızca kendi ilanınız üzerinde işlem yapabilirsiniz."*
4. Oturum kapalıyken `ilan-ekle.php` veya `panelim.php` adresine gidildiğinde kullanıcı otomatik olarak `giris.php` ekranına yönlendirilir.

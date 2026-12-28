<?php
declare(strict_types=1);

/**
 * Bursa Kitap Takası - Oturum, Güvenlik, CSRF ve Yardımcı Fonksiyonlar
 */

if (session_status() === PHP_SESSION_NONE) {
    $guvenliBaglanti = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $guvenliBaglanti,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const GECERLI_KITAP_DURUMLARI = [
    'Yeni gibi',
    'İyi durumda',
    'Notlu',
    'Yıpranmış',
];

const MAKSIMUM_GORSEL_BOYUTU = 3 * 1024 * 1024; // 3 MB

/**
 * XSS korumalı HTML çıktı kaçışı.
 */
function e(?string $metin): string
{
    return htmlspecialchars((string) $metin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Oturuma özel CSRF token döndürür (yoksa üretir).
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Formlar için gizli CSRF input alanı üretir.
 */
function csrfAlani(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Gelen POST isteğindeki CSRF token'ı sabit zamanda doğrular.
 */
function csrfDogrula(): bool
{
    $gelen = $_POST['csrf_token'] ?? '';
    $oturumToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($gelen) || !is_string($oturumToken) || $gelen === '' || $oturumToken === '') {
        return false;
    }
    return hash_equals($oturumToken, $gelen);
}

/**
 * Kullanıcının oturum açıp açmadığını döndürür.
 */
function girisYapilmisMi(): bool
{
    return isset($_SESSION['kullanici_id']) && (int) $_SESSION['kullanici_id'] > 0;
}

/**
 * Oturum açmış kullanıcının ID değerini döndürür.
 */
function aktifKullaniciId(): ?int
{
    return girisYapilmisMi() ? (int) $_SESSION['kullanici_id'] : null;
}

/**
 * Oturum açmış kullanıcının temel bilgilerini döndürür.
 */
function aktifKullanici(): ?array
{
    if (!girisYapilmisMi()) {
        return null;
    }
    return [
        'id'       => (int) $_SESSION['kullanici_id'],
        'ad_soyad' => (string) ($_SESSION['kullanici_ad'] ?? ''),
        'email'    => (string) ($_SESSION['kullanici_email'] ?? ''),
        'bolum'    => (string) ($_SESSION['kullanici_bolum'] ?? ''),
    ];
}

/**
 * Tek seferlik bildirim (flash) mesajı kaydeder.
 */
function flashAyarla(string $tur, string $mesaj): void
{
    $_SESSION['flash'] = [
        'tur'   => $tur, // basari | hata | uyari | bilgi
        'mesaj' => $mesaj,
    ];
}

/**
 * Varsa flash mesajını okur ve oturumdan siler.
 */
function flashGetir(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Yalnızca giriş yapmış kullanıcıların erişebileceği sayfaları korur.
 */
function girisGerekli(?string $yonlendirmeMesaji = null): void
{
    if (!girisYapilmisMi()) {
        flashAyarla('uyari', $yonlendirmeMesaji ?? 'Bu sayfaya erişmek için önce giriş yapmalısınız.');
        $hedef = $_SERVER['REQUEST_URI'] ?? 'index.php';
        // Açık yönlendirme (open redirect) koruması: sadece yerel göreli yol kabul et
        if (str_starts_with($hedef, 'http://') || str_starts_with($hedef, 'https://') || str_starts_with($hedef, '//')) {
            $hedef = 'index.php';
        }
        header('Location: giris.php?yonlendir=' . rawurlencode($hedef));
        exit;
    }
}

/**
 * Oturumu güvenle başlatır ve oturum sabitleme (session fixation) koruması uygular.
 */
function oturumuBaslat(array $kullanici): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici_id']    = (int) $kullanici['id'];
    $_SESSION['kullanici_ad']    = (string) $kullanici['ad_soyad'];
    $_SESSION['kullanici_email'] = (string) $kullanici['email'];
    $_SESSION['kullanici_bolum'] = (string) $kullanici['bolum'];
    $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
}

/**
 * Kitap durumu için CSS rozet sınıfı döndürür.
 */
function durumSinifi(string $durum): string
{
    return match ($durum) {
        'Yeni gibi'   => 'badge-yeni',
        'İyi durumda' => 'badge-iyi',
        'Notlu'       => 'badge-notlu',
        'Yıpranmış'   => 'badge-yipranmis',
        default       => 'badge-iyi',
    };
}

/**
 * Takas isteği durumu için Türkçe etiket ve CSS sınıfı döndürür.
 */
function takasDurumBilgisi(string $durum): array
{
    return match ($durum) {
        'kabul' => ['etiket' => 'Kabul Edildi', 'sinif' => 'status-kabul'],
        'red'   => ['etiket' => 'Reddedildi', 'sinif' => 'status-red'],
        default => ['etiket' => 'Bekliyor', 'sinif' => 'status-bekliyor'],
    };
}

/**
 * Veritabanı tarihini okunabilir Türkçe biçime çevirir.
 */
function tarihFormatla(string $tarih): string
{
    $aylar = [
        1  => 'Ocak',
        2  => 'Şubat',
        3  => 'Mart',
        4  => 'Nisan',
        5  => 'Mayıs',
        6  => 'Haziran',
        7  => 'Temmuz',
        8  => 'Ağustos',
        9  => 'Eylül',
        10 => 'Ekim',
        11 => 'Kasım',
        12 => 'Aralık',
    ];

    $zaman = strtotime($tarih);
    if ($zaman === false) {
        return $tarih;
    }

    $gun = (int) date('j', $zaman);
    $ay  = $aylar[(int) date('n', $zaman)] ?? date('m', $zaman);
    $yil = date('Y', $zaman);
    return "{$gun} {$ay} {$yil}";
}

/**
 * Kullanıcının bekleyen gelen takas isteği sayısını döndürür.
 */
function bekleyenIstekSayisi(PDO $pdo, int $kullaniciId): int
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM takas_istekleri ti
         INNER JOIN ilanlar i ON i.id = ti.ilan_id
         WHERE i.kullanici_id = ? AND ti.durum = ?'
    );
    $stmt->execute([$kullaniciId, 'bekliyor']);
    return (int) $stmt->fetchColumn();
}

/**
 * Yüklenen kitap fotoğrafını doğrular (jpg/png/webp, max 3MB) ve rastgele isimle kaydeder.
 * Dönüş: ['basarili' => bool, 'yol' => ?string, 'hata' => ?string]
 */
function kitapFotografiYukle(array $dosya, bool $zorunlu = true): array
{
    if (!isset($dosya['error']) || is_array($dosya['error'])) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Geçersiz dosya yükleme isteği.'];
    }

    if ($dosya['error'] === UPLOAD_ERR_NO_FILE) {
        if ($zorunlu) {
            return ['basarili' => false, 'yol' => null, 'hata' => 'Lütfen kitabın bir fotoğrafını yükleyin.'];
        }
        return ['basarili' => true, 'yol' => null, 'hata' => null];
    }

    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        $mesaj = match ($dosya['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Dosya boyutu çok büyük. En fazla 3 MB fotoğraf yükleyebilirsiniz.',
            default => 'Fotoğraf yüklenirken bir hata oluştu. Lütfen tekrar deneyin.',
        };
        return ['basarili' => false, 'yol' => null, 'hata' => $mesaj];
    }

    if (($dosya['size'] ?? 0) <= 0 || $dosya['size'] > MAKSIMUM_GORSEL_BOYUTU) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Fotoğraf boyutu en fazla 3 MB olabilir.'];
    }

    $geciciYol = (string) ($dosya['tmp_name'] ?? '');
    if ($geciciYol === '' || !is_uploaded_file($geciciYol)) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Yüklenen dosya doğrulanamadı.'];
    }

    // MIME tipi kontrolü (finfo + getimagesize)
    $izinliMime = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($geciciYol);

    if (!isset($izinliMime[$mime])) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Yalnızca JPG, PNG veya WEBP formatında fotoğraf yükleyebilirsiniz.'];
    }

    $gorselBilgisi = @getimagesize($geciciYol);
    if ($gorselBilgisi === false) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Yüklenen dosya geçerli bir görsel değil.'];
    }

    $hedefKlasor = dirname(__DIR__) . '/uploads';
    if (!is_dir($hedefKlasor) && !mkdir($hedefKlasor, 0755, true)) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Yükleme klasörü oluşturulamadı.'];
    }

    $uzanti = $izinliMime[$mime];
    $yeniAd = 'kitap_' . bin2hex(random_bytes(16)) . '.' . $uzanti;
    $tamYol = $hedefKlasor . '/' . $yeniAd;

    if (!move_uploaded_file($geciciYol, $tamYol)) {
        return ['basarili' => false, 'yol' => null, 'hata' => 'Fotoğraf sunucuya kaydedilemedi.'];
    }

    return ['basarili' => true, 'yol' => 'uploads/' . $yeniAd, 'hata' => null];
}

/**
 * Kullanıcı tarafından yüklenmiş eski görseli diskten temizler (örnek SVG kapaklara dokunmaz).
 */
function eskiFotografiSil(?string $goreliYol): void
{
    if (!$goreliYol || str_starts_with($goreliYol, 'uploads/samples/')) {
        return;
    }
    if (!str_starts_with($goreliYol, 'uploads/')) {
        return;
    }
    $dosyaAdi = basename($goreliYol);
    $tamYol = dirname(__DIR__) . '/uploads/' . $dosyaAdi;
    if (is_file($tamYol)) {
        @unlink($tamYol);
    }
}

/**
 * Yetkisiz erişim (HTTP 403) ekranı gösterir ve betiği sonlandırır.
 */
function yetkisizErisimGoster(
    PDO $pdo,
    string $mesaj = 'Bu ilanı düzenleme veya silme yetkiniz yok. Yalnızca kendi ilanınız üzerinde işlem yapabilirsiniz.'
): void {
    http_response_code(403);
    $sayfaBasligi = 'Yetkisiz İşlem (403)';
    require __DIR__ . '/header.php';
    ?>
    <section class="container state-page">
        <div class="state-card state-card-danger">
            <span class="state-code">HTTP 403 · YETKİSİZ ERİŞİM</span>
            <h1>Bu işlem için yetkiniz bulunmuyor</h1>
            <p class="state-message"><?= e($mesaj) ?></p>
            <div class="state-actions">
                <a href="panelim.php" class="btn btn-primary">İlanlarıma Dön</a>
                <a href="index.php" class="btn btn-outline">Ana Sayfaya Git</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

/**
 * Kayıt bulunamadı (HTTP 404) ekranı gösterir ve betiği sonlandırır.
 */
function kayitBulunamadiGoster(PDO $pdo, string $mesaj = 'Aradığınız kitap ilanı bulunamadı veya silinmiş olabilir.'): void
{
    http_response_code(404);
    $sayfaBasligi = 'Bulunamadı (404)';
    require __DIR__ . '/header.php';
    ?>
    <section class="container state-page">
        <div class="state-card">
            <span class="state-code">HTTP 404 · BULUNAMADI</span>
            <h1>İlan bulunamadı</h1>
            <p class="state-message"><?= e($mesaj) ?></p>
            <div class="state-actions">
                <a href="index.php" class="btn btn-primary">Tüm Kitaplara Göz At</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

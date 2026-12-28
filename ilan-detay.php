<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$ilanId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ilanId && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $ilanId = filter_input(INPUT_POST, 'ilan_id', FILTER_VALIDATE_INT);
}

if (!$ilanId || $ilanId <= 0) {
    kayitBulunamadiGoster($pdo, 'Geçersiz ilan numarası.');
}

$stmt = $pdo->prepare(
    'SELECT i.*, k.ad_soyad, k.email, k.bolum
     FROM ilanlar i
     INNER JOIN kullanicilar k ON k.id = i.kullanici_id
     WHERE i.id = ?
     LIMIT 1'
);
$stmt->execute([$ilanId]);
$ilan = $stmt->fetch();

if (!$ilan) {
    kayitBulunamadiGoster($pdo);
}

$aktifId = aktifKullaniciId();
$ilanSahibiMi = ($aktifId !== null && $aktifId === (int) $ilan['kullanici_id']);

// Giriş yapmış kullanıcı için mevcut bekleyen isteği kontrol et
$mevcutBekleyenIstek = null;
if ($aktifId !== null && !$ilanSahibiMi) {
    $kontrolStmt = $pdo->prepare(
        'SELECT id, mesaj, olusturma_tarihi
         FROM takas_istekleri
         WHERE isteyen_id = ? AND ilan_id = ? AND durum = ?
         LIMIT 1'
    );
    $kontrolStmt->execute([$aktifId, $ilanId, 'bekliyor']);
    $mevcutBekleyenIstek = $kontrolStmt->fetch() ?: null;
}

$istekHatasi = '';
$mesajDegeri = '';

// Takas İsteği Gönderme (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'takas_istegi') {
    if (!girisYapilmisMi()) {
        girisGerekli('Takas isteği göndermek için önce giriş yapmalısınız.');
    }

    if (!csrfDogrula()) {
        $istekHatasi = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } elseif ($ilanSahibiMi) {
        $istekHatasi = 'Kendi kitabınız için takas isteği gönderemezsiniz.';
    } elseif ($mevcutBekleyenIstek !== null) {
        $istekHatasi = 'Bu ilan için zaten bekleyen bir takas isteğiniz bulunuyor.';
    } else {
        $mesajDegeri = trim((string) ($_POST['mesaj'] ?? ''));
        if (mb_strlen($mesajDegeri) > 600) {
            $istekHatasi = 'Teklif notunuz en fazla 600 karakter olabilir.';
        } else {
            $ekleStmt = $pdo->prepare(
                'INSERT INTO takas_istekleri (isteyen_id, ilan_id, mesaj, durum) VALUES (?, ?, ?, ?)'
            );
            $ekleStmt->execute([
                $aktifId,
                $ilanId,
                $mesajDegeri !== '' ? $mesajDegeri : null,
                'bekliyor',
            ]);

            flashAyarla('basari', 'Takas isteğiniz ilan sahibine iletildi! Durumunu Hesabım > Gönderdiğim İstekler sekmesinden takip edebilirsiniz.');
            header('Location: ilan-detay.php?id=' . $ilanId);
            exit;
        }
    }
}

// İlan sahibine bu ilana gelen bekleyen istek sayısını göster
$ilanaGelenBekleyen = 0;
if ($ilanSahibiMi) {
    $sayStmt = $pdo->prepare('SELECT COUNT(*) FROM takas_istekleri WHERE ilan_id = ? AND durum = ?');
    $sayStmt->execute([$ilanId, 'bekliyor']);
    $ilanaGelenBekleyen = (int) $sayStmt->fetchColumn();
}

$sayfaBasligi = (string) $ilan['kitap_adi'];
require __DIR__ . '/includes/header.php';
?>

<section class="container page-section">
    <nav class="breadcrumb" aria-label="Sayfa yolu">
        <a href="index.php">Kitap Vitrini</a>
        <span aria-hidden="true">/</span>
        <span><?= e($ilan['kitap_adi']) ?></span>
    </nav>

    <div class="detail-grid">
        <div class="detail-cover-card">
            <div class="detail-cover-frame">
                <img
                    src="<?= e($ilan['fotograf_yolu']) ?>"
                    alt="<?= e($ilan['kitap_adi']) ?> kitap fotoğrafı"
                >
            </div>
        </div>

        <article class="detail-info-card">
            <div class="detail-top-meta">
                <span class="badge <?= e(durumSinifi($ilan['durum'])) ?>">
                    <?= e($ilan['durum']) ?>
                </span>
                <span class="detail-date">
                    Yayın tarihi: <?= e(tarihFormatla($ilan['olusturma_tarihi'])) ?>
                </span>
            </div>

            <h1><?= e($ilan['kitap_adi']) ?></h1>
            <p class="detail-author">Yazar: <?= e($ilan['yazar']) ?></p>

            <div class="detail-meta-grid">
                <div class="meta-tile">
                    <span class="meta-tile-label">Takas Tercihi</span>
                    <span class="meta-tile-value"><?= e($ilan['takas_tercihi']) ?></span>
                </div>

                <div class="meta-tile">
                    <span class="meta-tile-label">İlan Sahibi</span>
                    <span class="meta-tile-value"><?= e($ilan['ad_soyad']) ?></span>
                    <span class="meta-tile-sub"><?= e($ilan['bolum']) ?></span>
                </div>
            </div>

            <div class="detail-description">
                <h2>Kitap Hakkında &amp; Teslimat Bilgisi</h2>
                <p><?= e($ilan['aciklama']) ?></p>
            </div>

            <?php if ($ilanSahibiMi): ?>
                <div class="owner-actions-box">
                    <div class="owner-actions-text">
                        <strong>Bu ilan size ait</strong>
                        <span>
                            <?php if ($ilanaGelenBekleyen > 0): ?>
                                Bu kitap için <?= $ilanaGelenBekleyen ?> bekleyen takas isteğiniz var.
                                <a href="panelim.php?sekme=gelen" style="text-decoration:underline; font-weight:600;">İstekleri incele</a>
                            <?php else: ?>
                                İlan bilgilerini güncelleyebilir veya takas tamamlandıysa yayından kaldırabilirsiniz.
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="owner-actions-buttons">
                        <a href="ilan-duzenle.php?id=<?= (int) $ilan['id'] ?>" class="btn btn-primary">İlanı Düzenle</a>
                        <form
                            action="ilan-sil.php"
                            method="post"
                            class="inline-form"
                            data-confirm="“<?= e($ilan['kitap_adi']) ?>” ilanını kalıcı olarak silmek istediğinize emin misiniz?"
                        >
                            <?= csrfAlani() ?>
                            <input type="hidden" name="id" value="<?= (int) $ilan['id'] ?>">
                            <button type="submit" class="btn btn-danger">İlanı Sil</button>
                        </form>
                    </div>
                </div>
            <?php elseif ($aktifId === null): ?>
                <div class="swap-request-box">
                    <h2>Bu kitabı takas etmek ister misin?</h2>
                    <p>Takas isteği göndermek ve ilan sahibine kısa bir teklif notu bırakmak için öğrenci hesabınla giriş yap.</p>
                    <a href="giris.php?yonlendir=<?= rawurlencode('ilan-detay.php?id=' . (int) $ilan['id']) ?>" class="btn btn-accent">
                        Giriş Yap ve Takas İsteği Gönder
                    </a>
                </div>
            <?php elseif ($mevcutBekleyenIstek !== null): ?>
                <div class="alert alert-bilgi" role="status" style="margin-bottom:0;">
                    <div>
                        <strong>Bekleyen takas isteğiniz var.</strong><br>
                        Bu kitap için <?= e(tarihFormatla($mevcutBekleyenIstek['olusturma_tarihi'])) ?> tarihinde bir teklif gönderdiniz.
                        İlan sahibi yanıtlayana kadar aynı ilana tekrar istek gönderemezsiniz.
                        <div style="margin-top:10px;">
                            <a href="panelim.php?sekme=gonderilen" class="btn btn-outline btn-sm">Gönderdiğim İsteklere Git</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="swap-request-box">
                    <h2>Takas İsteği Gönder</h2>
                    <p>Elinde takas için önerebileceğin kitabı ve kampüste buluşabileceğin uygun zamanı kısaca yazabilirsin.</p>

                    <?php if ($istekHatasi !== ''): ?>
                        <div class="alert alert-hata" role="alert">
                            <span><?= e($istekHatasi) ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="ilan-detay.php?id=<?= (int) $ilan['id'] ?>">
                        <?= csrfAlani() ?>
                        <input type="hidden" name="islem" value="takas_istegi">
                        <input type="hidden" name="ilan_id" value="<?= (int) $ilan['id'] ?>">

                        <div class="form-group">
                            <label for="mesaj">Kısa Teklif Notu (Opsiyonel)</label>
                            <textarea
                                id="mesaj"
                                name="mesaj"
                                rows="3"
                                maxlength="600"
                                placeholder="Örn. Merhaba, bende temiz durumda Fizik 1 kitabı var. Yarın öğleden sonra Kütüphane önünde takas edebilir miyiz?"
                            ><?= e($mesajDegeri) ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-accent btn-lg">Takas İsteği Gönder</button>
                    </form>
                </div>
            <?php endif; ?>
        </article>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

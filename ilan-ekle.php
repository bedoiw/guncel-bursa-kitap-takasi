<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

girisGerekli('Yeni kitap ilanı eklemek için önce giriş yapmalısınız.');

$hatalar = [];
$kitapAdi = '';
$yazar = '';
$durum = 'İyi durumda';
$takasTercihi = '';
$aciklama = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfDogrula()) {
        $hatalar[] = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } else {
        $kitapAdi     = trim((string) ($_POST['kitap_adi'] ?? ''));
        $yazar        = trim((string) ($_POST['yazar'] ?? ''));
        $durum        = trim((string) ($_POST['durum'] ?? ''));
        $takasTercihi = trim((string) ($_POST['takas_tercihi'] ?? ''));
        $aciklama     = trim((string) ($_POST['aciklama'] ?? ''));

        if ($takasTercihi === '') {
            $takasTercihi = 'Herhangi';
        }

        if (mb_strlen($kitapAdi) < 2 || mb_strlen($kitapAdi) > 180) {
            $hatalar[] = 'Kitap adı 2 ile 180 karakter arasında olmalıdır.';
        }

        if (mb_strlen($yazar) < 2 || mb_strlen($yazar) > 140) {
            $hatalar[] = 'Yazar adı 2 ile 140 karakter arasında olmalıdır.';
        }

        if (!in_array($durum, GECERLI_KITAP_DURUMLARI, true)) {
            $hatalar[] = 'Lütfen geçerli bir kitap durumu seçin.';
        }

        if (mb_strlen($takasTercihi) > 150) {
            $hatalar[] = 'Takas tercihi en fazla 150 karakter olabilir.';
        }

        if (mb_strlen($aciklama) < 10 || mb_strlen($aciklama) > 2000) {
            $hatalar[] = 'Açıklama alanı en az 10, en fazla 2000 karakter olmalıdır.';
        }

        $yuklenenYol = null;
        if ($hatalar === []) {
            $yuklemeSonucu = kitapFotografiYukle($_FILES['fotograf'] ?? [], true);
            if (!$yuklemeSonucu['basarili']) {
                $hatalar[] = (string) $yuklemeSonucu['hata'];
            } else {
                $yuklenenYol = (string) $yuklemeSonucu['yol'];
            }
        }

        if ($hatalar === [] && $yuklenenYol !== null) {
            $stmt = $pdo->prepare(
                'INSERT INTO ilanlar (kullanici_id, kitap_adi, yazar, durum, takas_tercihi, aciklama, fotograf_yolu)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                aktifKullaniciId(),
                $kitapAdi,
                $yazar,
                $durum,
                $takasTercihi,
                $aciklama,
                $yuklenenYol,
            ]);

            $yeniIlanId = (int) $pdo->lastInsertId();
            flashAyarla('basari', 'Kitap ilanınız başarıyla yayınlandı!');
            header('Location: ilan-detay.php?id=' . $yeniIlanId);
            exit;
        }
    }
}

$sayfaBasligi = 'Yeni İlan Ekle';
require __DIR__ . '/includes/header.php';
?>

<section class="container page-section">
    <div class="form-card form-card-wide">
        <div class="form-header">
            <h1>Yeni Kitap İlanı Ekle</h1>
            <p>Takas etmek istediğin ders kitabının bilgilerini ve net bir fotoğrafını paylaş.</p>
        </div>

        <?php if ($hatalar !== []): ?>
            <div class="alert alert-hata" role="alert">
                <ul class="error-list">
                    <?php foreach ($hatalar as $hata): ?>
                        <li><?= e($hata) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="ilan-ekle.php" enctype="multipart/form-data" novalidate>
            <?= csrfAlani() ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="kitap_adi">Kitap Adı</label>
                    <input
                        type="text"
                        id="kitap_adi"
                        name="kitap_adi"
                        value="<?= e($kitapAdi) ?>"
                        placeholder="Örn. Calculus 1 (Thomas)"
                        required
                        maxlength="180"
                    >
                </div>

                <div class="form-group">
                    <label for="yazar">Yazar</label>
                    <input
                        type="text"
                        id="yazar"
                        name="yazar"
                        value="<?= e($yazar) ?>"
                        placeholder="Örn. George B. Thomas"
                        required
                        maxlength="140"
                    >
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="durum">Kitabın Durumu</label>
                    <select id="durum" name="durum" required>
                        <?php foreach (GECERLI_KITAP_DURUMLARI as $secenek): ?>
                            <option value="<?= e($secenek) ?>" <?= $durum === $secenek ? 'selected' : '' ?>>
                                <?= e($secenek) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="takas_tercihi">Takas Tercihi</label>
                    <input
                        type="text"
                        id="takas_tercihi"
                        name="takas_tercihi"
                        value="<?= e($takasTercihi) ?>"
                        placeholder="Örn. Fizik 1 veya Herhangi"
                        maxlength="150"
                    >
                    <span class="form-hint">Boş bırakırsanız otomatik olarak “Herhangi” kaydedilir.</span>
                </div>
            </div>

            <div class="form-group">
                <label for="aciklama">Açıklama ve Teslimat Notu</label>
                <textarea
                    id="aciklama"
                    name="aciklama"
                    placeholder="Baskı yılı, kitap içindeki not durumu ve kampüste buluşabileceğiniz nokta (ör. Merkez Kütüphane önü) hakkında kısa bilgi yazın..."
                    required
                    maxlength="2000"
                ><?= e($aciklama) ?></textarea>
            </div>

            <div class="form-group">
                <label for="fotograf">Kitap Fotoğrafı</label>
                <div class="upload-box">
                    <div id="fotograf-onizleme" class="upload-preview">
                        <span>Önizleme</span>
                    </div>
                    <div>
                        <input
                            type="file"
                            id="fotograf"
                            name="fotograf"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            required
                        >
                        <span class="form-hint">Yalnızca JPG, PNG veya WEBP formatında, en fazla 3 MB boyutunda görsel yükleyebilirsiniz.</span>
                        <span id="fotograf-hata" class="form-hint" style="color: #99321C; font-weight: 600;"></span>
                    </div>
                </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:24px;">
                <button type="submit" class="btn btn-primary btn-lg">İlanı Yayınla</button>
                <a href="index.php" class="btn btn-ghost btn-lg">Vazgeç</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

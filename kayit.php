<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (girisYapilmisMi()) {
    header('Location: panelim.php');
    exit;
}

$hatalar = [];
$adSoyad = '';
$email = '';
$bolum = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfDogrula()) {
        $hatalar[] = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } else {
        $adSoyad     = trim((string) ($_POST['ad_soyad'] ?? ''));
        $email       = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $bolum       = trim((string) ($_POST['bolum'] ?? ''));
        $sifre       = (string) ($_POST['sifre'] ?? '');
        $sifreTekrar = (string) ($_POST['sifre_tekrar'] ?? '');

        if (mb_strlen($adSoyad) < 2 || mb_strlen($adSoyad) > 120) {
            $hatalar[] = 'Ad soyad alanı 2 ile 120 karakter arasında olmalıdır.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $hatalar[] = 'Lütfen geçerli bir e-posta adresi girin.';
        }

        if (mb_strlen($bolum) < 2 || mb_strlen($bolum) > 120) {
            $hatalar[] = 'Lütfen okuduğunuz bölümü girin (ör. Bilgisayar Mühendisliği).';
        }

        if (mb_strlen($sifre) < 6) {
            $hatalar[] = 'Şifreniz en az 6 karakter olmalıdır.';
        }

        if ($sifre !== $sifreTekrar) {
            $hatalar[] = 'Girdiğiniz şifreler birbiriyle eşleşmiyor.';
        }

        if ($hatalar === []) {
            $kontrol = $pdo->prepare('SELECT id FROM kullanicilar WHERE email = ? LIMIT 1');
            $kontrol->execute([$email]);
            if ($kontrol->fetch()) {
                $hatalar[] = 'Bu e-posta adresiyle kayıtlı bir hesap zaten var.';
            } else {
                $sifreHash = password_hash($sifre, PASSWORD_DEFAULT);
                $ekle = $pdo->prepare(
                    'INSERT INTO kullanicilar (ad_soyad, email, sifre_hash, bolum) VALUES (?, ?, ?, ?)'
                );
                $ekle->execute([$adSoyad, $email, $sifreHash, $bolum]);

                $yeniId = (int) $pdo->lastInsertId();
                oturumuBaslat([
                    'id'       => $yeniId,
                    'ad_soyad' => $adSoyad,
                    'email'    => $email,
                    'bolum'    => $bolum,
                ]);

                flashAyarla('basari', 'Hoş geldin ' . $adSoyad . '! Hesabın oluşturuldu, hemen kitap ekleyebilir veya takas isteği gönderebilirsin.');
                header('Location: index.php');
                exit;
            }
        }
    }
}

$sayfaBasligi = 'Kayıt Ol';
require __DIR__ . '/includes/header.php';
?>

<section class="container page-section">
    <div class="auth-wrap">
        <div class="form-card">
            <div class="form-header">
                <h1>Topluluğa Katıl</h1>
                <p>Üniversite e-postanla hızlıca hesap oluştur, elindeki ders kitaplarını takasa aç.</p>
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

            <form method="post" action="kayit.php" novalidate>
                <?= csrfAlani() ?>

                <div class="form-group">
                    <label for="ad_soyad">Ad Soyad</label>
                    <input
                        type="text"
                        id="ad_soyad"
                        name="ad_soyad"
                        value="<?= e($adSoyad) ?>"
                        placeholder="Örn. Ayşe Karaca"
                        required
                        maxlength="120"
                        autocomplete="name"
                    >
                </div>

                <div class="form-group">
                    <label for="email">E-posta Adresi</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        placeholder="ornek@uludag.edu.tr"
                        required
                        maxlength="190"
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label for="bolum">Bölüm</label>
                    <input
                        type="text"
                        id="bolum"
                        name="bolum"
                        value="<?= e($bolum) ?>"
                        placeholder="Örn. Bilgisayar Mühendisliği"
                        required
                        maxlength="120"
                    >
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="sifre">Şifre</label>
                        <input
                            type="password"
                            id="sifre"
                            name="sifre"
                            placeholder="En az 6 karakter"
                            required
                            minlength="6"
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="sifre_tekrar">Şifre Tekrar</label>
                        <input
                            type="password"
                            id="sifre_tekrar"
                            name="sifre_tekrar"
                            placeholder="Şifreni tekrar yaz"
                            required
                            minlength="6"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Hesap Oluştur</button>
            </form>

            <p class="auth-switch">
                Zaten hesabın var mı? <a href="giris.php">Giriş Yap</a>
            </p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

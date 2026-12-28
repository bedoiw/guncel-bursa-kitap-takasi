<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (girisYapilmisMi()) {
    header('Location: panelim.php');
    exit;
}

$hata = '';
$email = '';
$yonlendir = trim((string) ($_GET['yonlendir'] ?? $_POST['yonlendir'] ?? ''));

// Açık yönlendirme (open redirect) koruması
if (
    $yonlendir === '' ||
    str_starts_with($yonlendir, 'http://') ||
    str_starts_with($yonlendir, 'https://') ||
    str_starts_with($yonlendir, '//') ||
    str_contains($yonlendir, "\r") ||
    str_contains($yonlendir, "\n")
) {
    $yonlendir = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfDogrula()) {
        $hata = 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.';
    } else {
        $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
        $sifre = (string) ($_POST['sifre'] ?? '');

        if ($email === '' || $sifre === '') {
            $hata = 'Lütfen e-posta adresinizi ve şifrenizi girin.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, ad_soyad, email, sifre_hash, bolum FROM kullanicilar WHERE email = ? LIMIT 1'
            );
            $stmt->execute([$email]);
            $kullanici = $stmt->fetch();

            if ($kullanici && password_verify($sifre, (string) $kullanici['sifre_hash'])) {
                oturumuBaslat($kullanici);
                flashAyarla('basari', 'Tekrar hoş geldin, ' . $kullanici['ad_soyad'] . '!');
                header('Location: ' . $yonlendir);
                exit;
            }

            $hata = 'E-posta adresi veya şifre hatalı. Lütfen bilgilerinizi kontrol edin.';
        }
    }
}

$sayfaBasligi = 'Giriş Yap';
require __DIR__ . '/includes/header.php';
?>

<section class="container page-section">
    <div class="auth-wrap">
        <div class="form-card">
            <div class="form-header">
                <h1>Giriş Yap</h1>
                <p>İlanlarını yönetmek ve takas teklifi göndermek için öğrenci hesabınla oturum aç.</p>
            </div>

            <?php if ($hata !== ''): ?>
                <div class="alert alert-hata" role="alert">
                    <span><?= e($hata) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="giris.php" novalidate>
                <?= csrfAlani() ?>
                <input type="hidden" name="yonlendir" value="<?= e($yonlendir) ?>">

                <div class="form-group">
                    <label for="email">E-posta Adresi</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= e($email) ?>"
                        placeholder="ornek@uludag.edu.tr"
                        required
                        autocomplete="email"
                    >
                </div>

                <div class="form-group">
                    <label for="sifre">Şifre</label>
                    <input
                        type="password"
                        id="sifre"
                        name="sifre"
                        placeholder="Şifrenizi girin"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Giriş Yap</button>
            </form>

            <p class="auth-switch">
                Henüz hesabın yok mu? <a href="kayit.php">Ücretsiz Kayıt Ol</a>
            </p>

            <div class="demo-box">
                <strong>Hazır Test Hesapları (Şifre: 123456)</strong>
                <div>• Topluluk Başkanı Ece: <code>ece@uludag.edu.tr</code></div>
                <div>• Bedirhan: <code>bedirhan@uludag.edu.tr</code></div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

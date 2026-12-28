<?php
declare(strict_types=1);

$aktifSayfa = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$baslikMetni = isset($sayfaBasligi) && $sayfaBasligi !== ''
    ? $sayfaBasligi . ' — Bursa Kitap Takası'
    : 'Bursa Kitap Takası — Kampüste Ders Kitabı Takası';

$kullanici = aktifKullanici();
$bekleyenSayisi = 0;
if ($kullanici !== null && isset($pdo) && $pdo instanceof PDO) {
    try {
        $bekleyenSayisi = bekleyenIstekSayisi($pdo, $kullanici['id']);
    } catch (Throwable) {
        $bekleyenSayisi = 0;
    }
}
$flash = flashGetir();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($baslikMetni) ?></title>
    <meta name="description" content="Bursa Kitap Takası: Üniversite öğrencilerinin kampüste ders kitaplarını doğrudan, güvenle ve ücretsiz takas edebildiği topluluk platformu.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="index.php" class="brand" aria-label="Bursa Kitap Takası Ana Sayfa">
                <span class="brand-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M5 3.5A1.5 1.5 0 0 1 6.5 2h11A1.5 1.5 0 0 1 19 3.5V22l-7-4.2L5 22V3.5Z" fill="#1B4332"/>
                        <path d="M9 7.5h6M9 11h6" stroke="#F8F6F1" stroke-width="1.6" stroke-linecap="round"/>
                        <circle cx="16.5" cy="5.5" r="2.2" fill="#C45D35"/>
                    </svg>
                </span>
                <span class="brand-text">
                    <strong>Bursa Kitap Takası</strong>
                    <small>Kampüs Ders Kitabı Topluluğu</small>
                </span>
            </a>

            <button type="button" class="nav-toggle" aria-label="Menüyü aç/kapat" aria-expanded="false" aria-controls="ana-menu">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <nav id="ana-menu" class="site-nav" aria-label="Ana gezinme">
                <a href="index.php" class="nav-link <?= $aktifSayfa === 'index.php' ? 'is-active' : '' ?>">Kitap Vitrini</a>

                <?php if ($kullanici !== null): ?>
                    <a href="ilan-ekle.php" class="nav-link <?= $aktifSayfa === 'ilan-ekle.php' ? 'is-active' : '' ?>">+ İlan Ekle</a>
                    <a href="panelim.php" class="nav-link <?= $aktifSayfa === 'panelim.php' ? 'is-active' : '' ?>">
                        Hesabım
                        <?php if ($bekleyenSayisi > 0): ?>
                            <span class="nav-pill" title="<?= $bekleyenSayisi ?> bekleyen gelen takas isteği"><?= $bekleyenSayisi ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="nav-user">
                        <span class="nav-user-name" title="<?= e($kullanici['bolum']) ?>"><?= e($kullanici['ad_soyad']) ?></span>
                        <form action="cikis.php" method="post" class="inline-form">
                            <?= csrfAlani() ?>
                            <button type="submit" class="btn btn-ghost btn-sm">Çıkış Yap</button>
                        </form>
                    </div>
                <?php else: ?>
                    <a href="giris.php" class="nav-link <?= $aktifSayfa === 'giris.php' ? 'is-active' : '' ?>">Giriş Yap</a>
                    <a href="kayit.php" class="btn btn-primary btn-sm">Ücretsiz Katıl</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php if ($flash !== null): ?>
        <div class="container flash-wrap">
            <div class="alert alert-<?= e($flash['tur']) ?>" role="status">
                <span><?= e($flash['mesaj']) ?></span>
                <button type="button" class="alert-close" aria-label="Bildirimi kapat">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <main class="site-main">

<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$arama = trim((string) ($_GET['q'] ?? ''));
$durum = trim((string) ($_GET['durum'] ?? ''));

if ($durum !== '' && !in_array($durum, GECERLI_KITAP_DURUMLARI, true)) {
    $durum = '';
}

$kosullar = [];
$parametreler = [];

if ($arama !== '') {
    $kosullar[] = '(i.kitap_adi LIKE ? OR i.yazar LIKE ? OR i.takas_tercihi LIKE ? OR k.bolum LIKE ?)';
    $kalip = '%' . $arama . '%';
    array_push($parametreler, $kalip, $kalip, $kalip, $kalip);
}

if ($durum !== '') {
    $kosullar[] = 'i.durum = ?';
    $parametreler[] = $durum;
}

$sql = 'SELECT i.id, i.kitap_adi, i.yazar, i.durum, i.takas_tercihi, i.fotograf_yolu, i.olusturma_tarihi,
               k.ad_soyad, k.bolum
        FROM ilanlar i
        INNER JOIN kullanicilar k ON k.id = i.kullanici_id';

if ($kosullar !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $kosullar);
}

$sql .= ' ORDER BY i.olusturma_tarihi DESC, i.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($parametreler);
$ilanlar = $stmt->fetchAll();

// Topluluk özet istatistikleri
$toplamIlan = (int) $pdo->query('SELECT COUNT(*) FROM ilanlar')->fetchColumn();
$toplamOgrenci = (int) $pdo->query('SELECT COUNT(*) FROM kullanicilar')->fetchColumn();

$sayfaBasligi = 'Kampüste Ders Kitabı Takası';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="hero-eyebrow">Bursa Üniversite Topluluğu</span>
            <h1>Kampüste Ders Kitabı Takası — WhatsApp gruplarında kaybolma</h1>
            <p class="hero-lead">
                Dönem bittiğinde kitaplığın köşesinde bekleyen ders kitaplarını doğrudan kampüsteki arkadaşlarınla takas et.
                Aradığın dersi filtrele, tek tıkla takas teklifi gönder ve elden teslim et.
            </p>
            <div class="hero-actions">
                <?php if (girisYapilmisMi()): ?>
                    <a href="ilan-ekle.php" class="btn btn-primary btn-lg">+ Yeni Kitap İlanı Ekle</a>
                    <a href="panelim.php" class="btn btn-outline btn-lg">Hesabım &amp; İsteklerim</a>
                <?php else: ?>
                    <a href="kayit.php" class="btn btn-primary btn-lg">Öğrenci Hesabı Oluştur</a>
                    <a href="giris.php" class="btn btn-outline btn-lg">Giriş Yap</a>
                <?php endif; ?>
            </div>
        </div>

        <aside class="hero-note-card" aria-label="Topluluk özeti">
            <div class="hero-stats">
                <div>
                    <span class="stat-value"><?= $toplamIlan ?></span>
                    <span class="stat-label">Raftaki aktif ders kitabı</span>
                </div>
                <div>
                    <span class="stat-value"><?= $toplamOgrenci ?></span>
                    <span class="stat-label">Kayıtlı kampüs öğrencisi</span>
                </div>
            </div>
            <p class="hero-tip">
                <strong>Nasıl işler?</strong> Kitabını fotoğraflayıp ekle, istediğin ders kitabını yaz.
                Gelen teklifleri <em>Hesabım</em> ekranından kabul et ve kütüphane önünde takas et.
            </p>
        </aside>
    </div>
</section>

<section class="container filter-section" aria-label="Kitap arama ve filtreleme">
    <form id="filtre-formu" class="filter-bar" method="get" action="index.php">
        <div class="search-input-wrap">
            <svg class="search-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="11" cy="11" r="7"></circle>
                <line x1="20" y1="20" x2="16.65" y2="16.65"></line>
            </svg>
            <input
                type="search"
                id="arama-kutusu"
                name="q"
                value="<?= e($arama) ?>"
                placeholder="Kitap adı, yazar veya takas tercihi ara (ör. Calculus, Fizik 1, Serway)..."
                aria-label="Kitap adı, yazar veya takas tercihi ara"
                autocomplete="off"
            >
        </div>

        <div>
            <select id="durum-filtresi" name="durum" aria-label="Kitap durumuna göre filtrele">
                <option value="">Tüm Durumlar</option>
                <?php foreach (GECERLI_KITAP_DURUMLARI as $secenek): ?>
                    <option value="<?= e($secenek) ?>" <?= $durum === $secenek ? 'selected' : '' ?>>
                        <?= e($secenek) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="display:flex; gap:8px;">
            <button type="submit" class="btn btn-primary">Filtrele</button>
            <a
                href="index.php"
                id="filtre-sifirla"
                class="btn btn-ghost"
                <?= ($arama === '' && $durum === '') ? 'hidden' : '' ?>
            >Temizle</a>
        </div>
    </form>

    <div class="results-meta">
        <span id="sonuc-sayisi" class="results-count">
            <strong><?= count($ilanlar) ?></strong> kitap ilanı listeleniyor
        </span>
        <span>En yeni eklenenler üstte gösterilir</span>
    </div>

    <div id="kitap-vitrini" class="books-grid">
        <?php if ($ilanlar === []): ?>
            <div class="empty-state" style="grid-column: 1 / -1;">
                <h3>Aramanızla eşleşen kitap bulunamadı</h3>
                <p>Farklı bir kitap adı, yazar veya takas tercihi deneyebilir ya da durum filtresini temizleyebilirsiniz.</p>
                <a href="index.php" class="btn btn-outline">Tüm Kitapları Göster</a>
            </div>
        <?php else: ?>
            <?php foreach ($ilanlar as $ilan): ?>
                <article class="book-card">
                    <a href="ilan-detay.php?id=<?= (int) $ilan['id'] ?>" class="book-cover-link">
                        <img
                            src="<?= e($ilan['fotograf_yolu']) ?>"
                            alt="<?= e($ilan['kitap_adi']) ?> kapak görseli"
                            loading="lazy"
                        >
                        <span class="badge <?= e(durumSinifi($ilan['durum'])) ?> book-cover-badge">
                            <?= e($ilan['durum']) ?>
                        </span>
                    </a>
                    <div class="book-body">
                        <h3 class="book-title">
                            <a href="ilan-detay.php?id=<?= (int) $ilan['id'] ?>">
                                <?= e($ilan['kitap_adi']) ?>
                            </a>
                        </h3>
                        <p class="book-author"><?= e($ilan['yazar']) ?></p>

                        <div class="book-swap-box">
                            <span class="book-swap-label">Takas Tercihi</span>
                            <span class="book-swap-value"><?= e($ilan['takas_tercihi']) ?></span>
                        </div>

                        <div class="book-footer">
                            <span class="book-owner" title="<?= e($ilan['bolum']) ?>">
                                <?= e($ilan['ad_soyad']) ?>
                            </span>
                            <span><?= e(tarihFormatla($ilan['olusturma_tarihi'])) ?></span>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

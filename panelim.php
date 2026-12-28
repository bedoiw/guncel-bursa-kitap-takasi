<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

girisGerekli('Hesabım panelini görüntülemek için önce giriş yapmalısınız.');

$kullanici = aktifKullanici();
$kullaniciId = (int) $kullanici['id'];

$aktifSekme = (string) ($_GET['sekme'] ?? 'ilanlarim');
if (!in_array($aktifSekme, ['ilanlarim', 'gelen', 'gonderilen'], true)) {
    $aktifSekme = 'ilanlarim';
}

// 1. Kullanıcının kendi ilanları
$ilanlarStmt = $pdo->prepare(
    'SELECT i.*,
            (SELECT COUNT(*) FROM takas_istekleri ti WHERE ti.ilan_id = i.id AND ti.durum = ?) AS bekleyen_istek_sayisi
     FROM ilanlar i
     WHERE i.kullanici_id = ?
     ORDER BY i.olusturma_tarihi DESC, i.id DESC'
);
$ilanlarStmt->execute(['bekliyor', $kullaniciId]);
$ilanlarim = $ilanlarStmt->fetchAll();

// 2. Kullanıcının ilanlarına gelen takas istekleri
$gelenStmt = $pdo->prepare(
    'SELECT ti.id, ti.ilan_id, ti.mesaj, ti.durum, ti.olusturma_tarihi,
            i.kitap_adi, i.fotograf_yolu, i.takas_tercihi,
            k.ad_soyad AS isteyen_ad, k.bolum AS isteyen_bolum, k.email AS isteyen_email
     FROM takas_istekleri ti
     INNER JOIN ilanlar i ON i.id = ti.ilan_id
     INNER JOIN kullanicilar k ON k.id = ti.isteyen_id
     WHERE i.kullanici_id = ?
     ORDER BY FIELD(ti.durum, "bekliyor", "kabul", "red"), ti.olusturma_tarihi DESC'
);
$gelenStmt->execute([$kullaniciId]);
$gelenIstekler = $gelenStmt->fetchAll();

// 3. Kullanıcının gönderdiği takas istekleri
$gonderilenStmt = $pdo->prepare(
    'SELECT ti.id, ti.ilan_id, ti.mesaj, ti.durum, ti.olusturma_tarihi,
            i.kitap_adi, i.yazar, i.fotograf_yolu, i.takas_tercihi,
            k.ad_soyad AS sahip_ad, k.bolum AS sahip_bolum, k.email AS sahip_email
     FROM takas_istekleri ti
     INNER JOIN ilanlar i ON i.id = ti.ilan_id
     INNER JOIN kullanicilar k ON k.id = i.kullanici_id
     WHERE ti.isteyen_id = ?
     ORDER BY ti.olusturma_tarihi DESC, ti.id DESC'
);
$gonderilenStmt->execute([$kullaniciId]);
$gonderilenIstekler = $gonderilenStmt->fetchAll();

$sayfaBasligi = 'Hesabım';
require __DIR__ . '/includes/header.php';
?>

<section class="container page-section">
    <div class="panel-header">
        <div>
            <h1>Merhaba, <?= e($kullanici['ad_soyad']) ?></h1>
            <p><?= e($kullanici['bolum']) ?> · <?= e($kullanici['email']) ?></p>
        </div>
        <a href="ilan-ekle.php" class="btn btn-primary">+ Yeni Kitap İlanı Ekle</a>
    </div>

    <div class="tabs-nav" role="tablist" aria-label="Hesap sekmeleri">
        <button
            type="button"
            class="tab-btn <?= $aktifSekme === 'ilanlarim' ? 'is-active' : '' ?>"
            data-tab="ilanlarim"
            role="tab"
            aria-selected="<?= $aktifSekme === 'ilanlarim' ? 'true' : 'false' ?>"
        >
            İlanlarım
            <span class="tab-count"><?= count($ilanlarim) ?></span>
        </button>

        <button
            type="button"
            class="tab-btn <?= $aktifSekme === 'gelen' ? 'is-active' : '' ?>"
            data-tab="gelen"
            role="tab"
            aria-selected="<?= $aktifSekme === 'gelen' ? 'true' : 'false' ?>"
        >
            Gelen Takas İstekleri
            <span class="tab-count"><?= count($gelenIstekler) ?></span>
        </button>

        <button
            type="button"
            class="tab-btn <?= $aktifSekme === 'gonderilen' ? 'is-active' : '' ?>"
            data-tab="gonderilen"
            role="tab"
            aria-selected="<?= $aktifSekme === 'gonderilen' ? 'true' : 'false' ?>"
        >
            Gönderdiğim İstekler
            <span class="tab-count"><?= count($gonderilenIstekler) ?></span>
        </button>
    </div>

    <!-- SEKME 1: İLANLARIM -->
    <div class="tab-panel <?= $aktifSekme === 'ilanlarim' ? 'is-active' : '' ?>" data-tab-panel="ilanlarim" role="tabpanel">
        <?php if ($ilanlarim === []): ?>
            <div class="empty-state">
                <h3>Henüz kitap ilanı eklemediniz</h3>
                <p>Elinizdeki ders kitaplarını ekleyerek kampüsteki diğer öğrencilerle hemen takasa başlayabilirsiniz.</p>
                <a href="ilan-ekle.php" class="btn btn-primary">İlk İlanını Ekle</a>
            </div>
        <?php else: ?>
            <div class="panel-list">
                <?php foreach ($ilanlarim as $ilan): ?>
                    <article class="panel-item">
                        <div class="panel-item-left">
                            <a href="ilan-detay.php?id=<?= (int) $ilan['id'] ?>" class="panel-thumb">
                                <img src="<?= e($ilan['fotograf_yolu']) ?>" alt="<?= e($ilan['kitap_adi']) ?>">
                            </a>
                            <div class="panel-item-info">
                                <h3>
                                    <a href="ilan-detay.php?id=<?= (int) $ilan['id'] ?>">
                                        <?= e($ilan['kitap_adi']) ?>
                                    </a>
                                </h3>
                                <div class="panel-item-meta">
                                    <span><?= e($ilan['yazar']) ?></span>
                                    <span>·</span>
                                    <span class="badge <?= e(durumSinifi($ilan['durum'])) ?>"><?= e($ilan['durum']) ?></span>
                                    <span>·</span>
                                    <span>Takas: <strong><?= e($ilan['takas_tercihi']) ?></strong></span>
                                </div>
                                <div class="panel-item-meta" style="margin-bottom:0;">
                                    <span>Yayın: <?= e(tarihFormatla($ilan['olusturma_tarihi'])) ?></span>
                                    <?php if ((int) $ilan['bekleyen_istek_sayisi'] > 0): ?>
                                        <span>·</span>
                                        <span class="badge status-bekliyor">
                                            <?= (int) $ilan['bekleyen_istek_sayisi'] ?> bekleyen teklif
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="panel-item-actions">
                            <a href="ilan-detay.php?id=<?= (int) $ilan['id'] ?>" class="btn btn-ghost btn-sm">Görüntüle</a>
                            <a href="ilan-duzenle.php?id=<?= (int) $ilan['id'] ?>" class="btn btn-outline btn-sm">Düzenle</a>
                            <form
                                action="ilan-sil.php"
                                method="post"
                                class="inline-form"
                                data-confirm="“<?= e($ilan['kitap_adi']) ?>” ilanını kalıcı olarak silmek istediğinize emin misiniz?"
                            >
                                <?= csrfAlani() ?>
                                <input type="hidden" name="id" value="<?= (int) $ilan['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- SEKME 2: GELEN TAKAS İSTEKLERİ -->
    <div class="tab-panel <?= $aktifSekme === 'gelen' ? 'is-active' : '' ?>" data-tab-panel="gelen" role="tabpanel">
        <?php if ($gelenIstekler === []): ?>
            <div class="empty-state">
                <h3>Henüz gelen takas isteği yok</h3>
                <p>İlanlarınıza diğer öğrencilerden takas teklifi geldiğinde burada görünecek ve tek tıkla kabul veya reddedebileceksiniz.</p>
                <a href="index.php" class="btn btn-outline">Kitap Vitrinine Dön</a>
            </div>
        <?php else: ?>
            <div class="panel-list">
                <?php foreach ($gelenIstekler as $istek): ?>
                    <?php $durumBilgi = takasDurumBilgisi((string) $istek['durum']); ?>
                    <article class="panel-item">
                        <div class="panel-item-left">
                            <a href="ilan-detay.php?id=<?= (int) $istek['ilan_id'] ?>" class="panel-thumb">
                                <img src="<?= e($istek['fotograf_yolu']) ?>" alt="<?= e($istek['kitap_adi']) ?>">
                            </a>
                            <div class="panel-item-info">
                                <h3>
                                    <a href="ilan-detay.php?id=<?= (int) $istek['ilan_id'] ?>">
                                        <?= e($istek['kitap_adi']) ?>
                                    </a>
                                </h3>
                                <div class="panel-item-meta">
                                    <span>Teklif eden: <strong><?= e($istek['isteyen_ad']) ?></strong> (<?= e($istek['isteyen_bolum']) ?>)</span>
                                    <span>·</span>
                                    <span><?= e(tarihFormatla($istek['olusturma_tarihi'])) ?></span>
                                    <span>·</span>
                                    <span class="badge <?= e($durumBilgi['sinif']) ?>"><?= e($durumBilgi['etiket']) ?></span>
                                </div>

                                <?php if (!empty($istek['mesaj'])): ?>
                                    <p class="panel-message">“<?= e($istek['mesaj']) ?>”</p>
                                <?php endif; ?>

                                <?php if ($istek['durum'] === 'kabul'): ?>
                                    <div class="panel-item-meta" style="margin-top:8px; margin-bottom:0;">
                                        <span>Buluşma iletişimi için e-posta: <strong><?= e($istek['isteyen_email']) ?></strong></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="panel-item-actions">
                            <?php if ($istek['durum'] === 'bekliyor'): ?>
                                <form action="takas-islem.php" method="post" class="inline-form">
                                    <?= csrfAlani() ?>
                                    <input type="hidden" name="istek_id" value="<?= (int) $istek['id'] ?>">
                                    <input type="hidden" name="karar" value="kabul">
                                    <button type="submit" class="btn btn-primary btn-sm">Kabul Et</button>
                                </form>

                                <form
                                    action="takas-islem.php"
                                    method="post"
                                    class="inline-form"
                                    data-confirm="Bu takas isteğini reddetmek istediğinize emin misiniz?"
                                >
                                    <?= csrfAlani() ?>
                                    <input type="hidden" name="istek_id" value="<?= (int) $istek['id'] ?>">
                                    <input type="hidden" name="karar" value="red">
                                    <button type="submit" class="btn btn-danger btn-sm">Reddet</button>
                                </form>
                            <?php else: ?>
                                <span class="badge <?= e($durumBilgi['sinif']) ?>"><?= e($durumBilgi['etiket']) ?></span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- SEKME 3: GÖNDERDİĞİM İSTEKLER -->
    <div class="tab-panel <?= $aktifSekme === 'gonderilen' ? 'is-active' : '' ?>" data-tab-panel="gonderilen" role="tabpanel">
        <?php if ($gonderilenIstekler === []): ?>
            <div class="empty-state">
                <h3>Henüz takas isteği göndermediniz</h3>
                <p>İhtiyacınız olan ders kitabını vitrinden seçip kısa bir teklif notuyla takas isteği gönderebilirsiniz.</p>
                <a href="index.php" class="btn btn-primary">Kitaplara Göz At</a>
            </div>
        <?php else: ?>
            <div class="panel-list">
                <?php foreach ($gonderilenIstekler as $istek): ?>
                    <?php $durumBilgi = takasDurumBilgisi((string) $istek['durum']); ?>
                    <article class="panel-item">
                        <div class="panel-item-left">
                            <a href="ilan-detay.php?id=<?= (int) $istek['ilan_id'] ?>" class="panel-thumb">
                                <img src="<?= e($istek['fotograf_yolu']) ?>" alt="<?= e($istek['kitap_adi']) ?>">
                            </a>
                            <div class="panel-item-info">
                                <h3>
                                    <a href="ilan-detay.php?id=<?= (int) $istek['ilan_id'] ?>">
                                        <?= e($istek['kitap_adi']) ?>
                                    </a>
                                </h3>
                                <div class="panel-item-meta">
                                    <span>İlan sahibi: <strong><?= e($istek['sahip_ad']) ?></strong> (<?= e($istek['sahip_bolum']) ?>)</span>
                                    <span>·</span>
                                    <span><?= e(tarihFormatla($istek['olusturma_tarihi'])) ?></span>
                                </div>

                                <?php if (!empty($istek['mesaj'])): ?>
                                    <p class="panel-message">Notunuz: “<?= e($istek['mesaj']) ?>”</p>
                                <?php endif; ?>

                                <?php if ($istek['durum'] === 'kabul'): ?>
                                    <div class="panel-item-meta" style="margin-top:8px; margin-bottom:0;">
                                        <span>Takas onaylandı! İletişim e-postası: <strong><?= e($istek['sahip_email']) ?></strong></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="panel-item-actions">
                            <span class="badge <?= e($durumBilgi['sinif']) ?>"><?= e($durumBilgi['etiket']) ?></span>
                            <a href="ilan-detay.php?id=<?= (int) $istek['ilan_id'] ?>" class="btn btn-ghost btn-sm">İlana Git</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

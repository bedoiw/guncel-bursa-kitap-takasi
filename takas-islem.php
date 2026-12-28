<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

girisGerekli('Takas isteklerini yönetmek için önce giriş yapmalısınız.');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: panelim.php?sekme=gelen');
    exit;
}

if (!csrfDogrula()) {
    flashAyarla('hata', 'Güvenlik doğrulaması (CSRF) başarısız oldu. Lütfen tekrar deneyin.');
    header('Location: panelim.php?sekme=gelen');
    exit;
}

$istekId = filter_input(INPUT_POST, 'istek_id', FILTER_VALIDATE_INT);
$karar   = trim((string) ($_POST['karar'] ?? ''));

if (!$istekId || $istekId <= 0 || !in_array($karar, ['kabul', 'red'], true)) {
    flashAyarla('hata', 'Geçersiz takas işlem isteği.');
    header('Location: panelim.php?sekme=gelen');
    exit;
}

// İsteği ve bağlı olduğu ilanın sahibini veritabanından çek
$stmt = $pdo->prepare(
    'SELECT ti.id, ti.durum, i.kullanici_id AS ilan_sahibi_id, i.kitap_adi
     FROM takas_istekleri ti
     INNER JOIN ilanlar i ON i.id = ti.ilan_id
     WHERE ti.id = ?
     LIMIT 1'
);
$stmt->execute([$istekId]);
$istek = $stmt->fetch();

if (!$istek) {
    kayitBulunamadiGoster($pdo, 'İşlem yapmak istediğiniz takas isteği bulunamadı.');
}

// YETKİLENDİRME KONTROLÜ: Sadece ilanın sahibi onaylayabilir veya reddedebilir
if ((int) $istek['ilan_sahibi_id'] !== (int) $_SESSION['kullanici_id']) {
    yetkisizErisimGoster(
        $pdo,
        'Bu takas isteğini onaylama veya reddetme yetkiniz yok. Yalnızca kendi ilanınıza gelen istekleri yönetebilirsiniz.'
    );
}

if ($istek['durum'] !== 'bekliyor') {
    flashAyarla('bilgi', 'Bu takas isteği daha önce yanıtlanmış.');
    header('Location: panelim.php?sekme=gelen');
    exit;
}

$guncelle = $pdo->prepare('UPDATE takas_istekleri SET durum = ? WHERE id = ? AND durum = ?');
$guncelle->execute([$karar, $istekId, 'bekliyor']);

if ($karar === 'kabul') {
    flashAyarla('basari', '“' . $istek['kitap_adi'] . '” için takas isteğini kabul ettiniz! Öğrencinin e-posta adresi iletişim için açıldı.');
} else {
    flashAyarla('bilgi', '“' . $istek['kitap_adi'] . '” için gelen takas isteği reddedildi.');
}

header('Location: panelim.php?sekme=gelen');
exit;

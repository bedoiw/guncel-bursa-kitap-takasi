<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=UTF-8');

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
$satirlar = $stmt->fetchAll();

$sonuc = array_map(static function (array $ilan): array {
    return [
        'id'            => (int) $ilan['id'],
        'kitap_adi'     => (string) $ilan['kitap_adi'],
        'yazar'         => (string) $ilan['yazar'],
        'durum'         => (string) $ilan['durum'],
        'durum_sinifi'  => durumSinifi((string) $ilan['durum']),
        'takas_tercihi' => (string) $ilan['takas_tercihi'],
        'fotograf_yolu' => (string) $ilan['fotograf_yolu'],
        'ad_soyad'      => (string) $ilan['ad_soyad'],
        'bolum'         => (string) $ilan['bolum'],
        'tarih'         => tarihFormatla((string) $ilan['olusturma_tarihi']),
    ];
}, $satirlar);

echo json_encode(['ilanlar' => $sonuc], JSON_UNESCAPED_UNICODE);

<?php
declare(strict_types=1);

/**
 * Bursa Kitap Takası - Veritabanı Bağlantı Ayarları
 * XAMPP / MAMP / Laragon yerel ortamları için tek noktadan PDO yönetimi.
 * MAMP kullanıyorsanız $dbPass değerini 'root' ve gerekirse $dbPort değerini '8889' yapın.
 */

$dbHost = getenv('BKT_DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('BKT_DB_PORT') ?: '8889';
$dbName = getenv('BKT_DB_NAME') ?: 'bursa_kitap_takasi';
$dbUser = getenv('BKT_DB_USER') ?: 'root';
$dbPass = getenv('BKT_DB_PASS') !== false ? (string) getenv('BKT_DB_PASS') : 'root';

$dsn = "mysql:unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock;dbname={$dbName};charset=utf8mb4";




$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="tr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Veritabanı Bağlantı Hatası — Bursa Kitap Takası</title>
        <style>
            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                background: #F8F6F1;
                color: #1C211E;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                padding: 24px;
            }
            .box {
                max-width: 540px;
                background: #FFFFFF;
                border: 1px solid #E5E0D5;
                border-top: 4px solid #C45D35;
                border-radius: 12px;
                padding: 28px 32px;
            }
            h1 { margin: 0 0 12px; font-size: 1.35rem; color: #1B4332; }
            p { margin: 0 0 12px; line-height: 1.6; color: #5B645E; }
            code {
                background: #F1ECE2;
                color: #1C211E;
                padding: 2px 6px;
                border-radius: 4px;
                font-size: 0.9em;
            }
        </style>
    </head>
    <body>
        <div class="box">
            <h1>Veritabanına bağlanılamadı</h1>
            <p><strong>Bursa Kitap Takası</strong> uygulaması MySQL sunucusuna ulaşamıyor.</p>
            <p>Lütfen MySQL servisinin çalıştığından, <code>database.sql</code> dosyasının içe aktarıldığından ve <code>config/db.php</code> içindeki bağlantı bilgilerinin ortamınıza (XAMPP, MAMP veya Laragon) uygun olduğundan emin olun.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

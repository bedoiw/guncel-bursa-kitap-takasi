<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfDogrula()) {
        flashAyarla('hata', 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar çıkış yapmayı deneyin.');
        header('Location: index.php');
        exit;
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();

    session_start();
    flashAyarla('bilgi', 'Oturumunuz güvenli bir şekilde kapatıldı.');
    header('Location: index.php');
    exit;
}

header('Location: index.php');
exit;

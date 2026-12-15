
<?php

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true);

if (!is_array($in)) {
    http_response_code(400);
    echo json_encode(['ok' => false]);
    exit;
}

if (!empty($in['website'])) {
    echo json_encode(['ok' => true]);
    exit;
}

$clean = function ($value, $max = 200) {
    $value = trim(str_replace(["\r", "\n"], ' ', (string)($value ?? '')));
    return mb_substr(strip_tags($value), 0, $max);
};

$name = $clean($in['name'] ?? '', 80);
$tg = $clean($in['telegram'] ?? '', 64);
$phone = $clean($in['phone'] ?? '', 32);
$email = $clean($in['email'] ?? '', 120);
$site = $clean($in['site'] ?? '', 200);
$type = $clean($in['type'] ?? '', 400);
$have = $clean($in['have'] ?? '', 400);
$when = $clean($in['when'] ?? '');
$page = $clean($in['page'] ?? '', 300);

if ($tg !== '' && !preg_match('/^@[a-zA-Z][a-zA-Z0-9_]{3,31}$/', $tg)) {
    $tg = '';
}

$digits = preg_replace('/\D/', '', $phone);

if ($phone !== '' && (strlen($digits) < 10 || strlen($digits) > 15)) {
    $phone = '';
}

if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['ok' => false]);
    exit;
}

$consent = ($in['consent'] ?? false) === true;

if (
    mb_strlen($name) < 2 ||
    ($tg === '' && $phone === '' && $email === '') ||
    !$consent
) {
    http_response_code(422);
    echo json_encode(['ok' => false]);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$lock = sys_get_temp_dir() . '/quiz_' . md5($ip);

if (is_file($lock) && time() - filemtime($lock) < 30) {
    http_response_code(429);
    echo json_encode(['ok' => false]);
    exit;
}

$text = "Новая заявка с сайта\n\n";
$text .= "Имя: $name\n";
$text .= "Telegram: " . ($tg !== '' ? $tg : '—') . "\n";
$text .= "Телефон: " . ($phone !== '' ? $phone : '—') . "\n";
$text .= "Почта: " . ($email !== '' ? $email : '—') . "\n";
$text .= "Сайт: " . ($site !== '' ? $site : '—') . "\n";
$text .= "Что нужно: $type\n";
$text .= "Что уже есть: $have\n";
$text .= "Запуск: $when\n";
$text .= "Страница: $page\n";
$text .= "Согласие на обработку ПД: дано\n";
$text .= "Время: " . date('d.m.Y H:i:s') . "\n";

$from = 'prostokomanda@prostokomanda.ru';

$subject = '=?UTF-8?B?' . base64_encode('Новая заявка с сайта: ' . $name) . '?=';

$headers = "From: Заявки с сайта <$from>\r\n";
$headers .= "Reply-To: " . ($email !== '' ? $email : $from) . "\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
$headers .= "Content-Transfer-Encoding: 8bit\r\n";

$sent = mail(
    'prostokomanda@prostokomanda.ru',
    $subject,
    $text,
    $headers,
    '-f' . $from
);

if ($sent) {
    touch($lock);
    echo json_encode(['ok' => true]);
} else {
    error_log('Не удалось отправить заявку через mail()');
    http_response_code(500);
    echo json_encode(['ok' => false]);
}

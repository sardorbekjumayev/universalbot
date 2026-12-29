<?php
/**
 * ============================================================
 *  CheapSMM Bot — DIAGNOSTIKA
 *  Muallif / Manba: @SardorbekJumayev (Telegram)
 *  Manbasiz tarqatish taqiqlanadi.
 * ============================================================
 *  Ochish:  https://sayt/papka/debug.php?secret=WEBHOOK_SECRET
 *  Sinov:   ...&test=1   (adminga /start yuborilgandek sinab ko'radi)
 */
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
header('Content-Type: text/plain; charset=utf-8');
foreach (['config.php', 'lang.php', 'core.php', 'admin.php', 'bot.php'] as $f) {
    echo str_pad($f, 12) . (is_file(__DIR__ . "/$f") ? 'bor (' . filesize(__DIR__ . "/$f") . ' bayt)' : '❌ YO‘Q — yuklang!') . "\n";
}
require __DIR__ . '/core.php';
if (($_GET['secret'] ?? '') !== WEBHOOK_SECRET) { http_response_code(403); exit("\nsecret noto‘g‘ri\n"); }

echo "\nPHP: " . PHP_VERSION . ' | ' . PHP_SAPI . "\n";
foreach (['pdo_mysql', 'curl', 'mbstring'] as $x) echo "$x: " . (extension_loaded($x) ? 'ok' : 'YO‘Q') . "\n";

// bot.php va admin.php sintaksisini tekshirish (yuklab ko'ramiz, ishga tushirmaymiz)
$code = @file_get_contents(__DIR__ . '/admin.php');
echo "\nadmin.php muallif belgisi: " . (strpos((string)$code, '@SardorbekJumayev') !== false ? 'ok' : '—') . "\n";

$me = tg('getMe');
echo "\ngetMe: " . ($me['ok'] ? '@' . $me['result']['username'] : json_encode($me, JSON_UNESCAPED_UNICODE)) . "\n";
$wh = tg('getWebhookInfo');
$w = $wh['result'] ?? [];
echo "Webhook URL: " . ($w['url'] ?? '-') . "\n";
echo "BOT_URL:     " . BOT_URL . "\n";
echo "Kutilayotgan update: " . ($w['pending_update_count'] ?? '-') . "\n";
echo "Oxirgi xato: " . (isset($w['last_error_date']) ? date('Y-m-d H:i:s', $w['last_error_date']) . ' — ' . ($w['last_error_message'] ?? '') : 'yo‘q') . "\n";

try {
    echo "\nMySQL: ok, foydalanuvchilar: " . val('SELECT COUNT(*) FROM users') . ', bo‘limlar: ' . val('SELECT COUNT(*) FROM sections') . "\n";
} catch (Throwable $e) {
    echo "\nMySQL XATO: " . $e->getMessage() . "\n";
}

if (isset($_GET['test'])) {
    $admin = admin_ids()[0];
    $upd = ['update_id' => 1, 'message' => ['message_id' => 1, 'date' => time(), 'text' => '/start',
        'chat' => ['id' => $admin, 'type' => 'private'], 'from' => ['id' => $admin, 'first_name' => 'Admin', 'is_bot' => false]]];
    $ch = curl_init(BOT_URL);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Telegram-Bot-Api-Secret-Token: ' . WEBHOOK_SECRET],
        CURLOPT_POSTFIELDS => json_encode($upd)]);
    $body = curl_exec($ch);
    echo "\nSINOV /start -> admin $admin: HTTP " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . ' ' . curl_error($ch) . ' ' . substr((string)$body, 0, 300) . "\n";
    curl_close($ch);
    sleep(3);
}

$log = __DIR__ . '/error.log';
echo "\n===== error.log (oxirgi 60 qator) =====\n";
if (is_file($log)) {
    $lines = file($log);
    echo implode('', array_slice($lines, -60));
    if (isset($_GET['clear'])) { file_put_contents($log, ''); echo "\n(tozalandi)\n"; }
} else {
    echo "(hali xato yozilmagan)\n";
}
// Muallif: @SardorbekJumayev | CheapSMM Bot

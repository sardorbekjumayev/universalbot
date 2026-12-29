<?php
/**
 * ============================================================
 *  CheapSMM Bot — O'RNATISH USTASI
 *  Muallif / Manba: @SardorbekJumayev (Telegram)
 *  Manbasiz (@SardorbekJumayev ko'rsatilmagan holda) tarqatish,
 *  sotish yoki o'zingizniki qilib ishlatish TAQIQLANADI.
 * ============================================================
 *
 *  Ishlatish: fayllarni hostingga yuklang va brauzerda oching:
 *     https://saytingiz.uz/papka/setup.php
 *  Forma to'ldirilgach config.php avtomatik yoziladi, baza jadvallari
 *  yaratiladi va webhook o'rnatiladi. Keyin setup.php ni o'chirib tashlang.
 */
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi

$LOCK = __DIR__ . '/setup.lock';
$CONFIG = __DIR__ . '/config.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function page(string $body): void
{
    echo '<!DOCTYPE html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>CheapSMM Bot — o‘rnatish</title><style>
        *{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#0f1117;color:#e7e9ee}
        .w{max-width:560px;margin:32px auto;padding:0 16px}.c{background:#181b24;border:1px solid #262b38;border-radius:14px;padding:24px}
        h1{font-size:22px;margin:0 0 4px}p.s{color:#9aa3b5;margin:0 0 20px;font-size:14px}
        label{display:block;font-size:13px;color:#b8c0d0;margin:14px 0 6px}small{color:#7d879b;font-size:12px}
        input{width:100%;padding:11px 12px;border-radius:9px;border:1px solid #2f3546;background:#0f1117;color:#fff;font-size:15px}
        input:focus{outline:none;border-color:#6c8cff}button{margin-top:22px;width:100%;padding:13px;border:0;border-radius:10px;background:#5b7cfa;color:#fff;font-size:16px;font-weight:600;cursor:pointer}
        .g{display:grid;grid-template-columns:1fr 1fr;gap:0 12px}.h{font-size:13px;font-weight:700;color:#8fa6ff;margin-top:22px;text-transform:uppercase;letter-spacing:.04em}
        .err{background:#3a1820;border:1px solid #6b2433;color:#ffb3c0;padding:12px;border-radius:9px;margin-bottom:12px;font-size:14px}
        .ok{background:#13301f;border:1px solid #1f6b3d;color:#a8f0c4;padding:12px;border-radius:9px;margin-bottom:12px;font-size:14px}
        code{background:#0f1117;padding:2px 6px;border-radius:5px;font-size:13px;word-break:break-all}a{color:#8fa6ff}
        .f{text-align:center;color:#6b7488;font-size:12px;margin-top:16px}
        </style></head><body><div class="w"><div class="c">' . $body
        . '</div><div class="f">CheapSMM Bot · Dasturchi: <a href="https://t.me/saidazaam">@SardorbekJumayev</a> · Manbasiz tarqatish taqiqlanadi</div></div></body></html>';
}
function getme(string $token): ?array
{
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/getMe');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    $r = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    return ($r['ok'] ?? false) ? $r['result'] : null;
}

if (file_exists($LOCK)) {
    page('<h1>✅ Bot allaqachon o‘rnatilgan</h1><p class="s">Qayta o‘rnatish uchun <code>setup.lock</code> faylini o‘chiring.<br>Xavfsizlik uchun <code>setup.php</code> ni ham o‘chirib tashlang.</p>');
    exit;
}

// Talablar
$need = [];
if (version_compare(PHP_VERSION, '7.4', '<')) $need[] = 'PHP 7.4 yoki yangiroq kerak (hozir ' . PHP_VERSION . ')';
foreach (['pdo_mysql', 'curl', 'mbstring', 'json'] as $ext) if (!extension_loaded($ext)) $need[] = "PHP kengaytmasi yo‘q: <b>$ext</b>";
if (!is_writable(__DIR__)) $need[] = 'Papkaga yozib bo‘lmaydi — papka huquqini 755 qiling';
if ($need) { page('<h1>⚠️ Hosting talablarga javob bermaydi</h1><div class="err">' . implode('<br>', $need) . '</div>'); exit; }

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$autoUrl = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'saytingiz.uz') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/bot.php';

$v = [
    'token' => trim($_POST['token'] ?? ''), 'admins' => trim($_POST['admins'] ?? ''),
    'db_host' => trim($_POST['db_host'] ?? 'localhost'), 'db_name' => trim($_POST['db_name'] ?? ''),
    'db_user' => trim($_POST['db_user'] ?? ''), 'db_pass' => (string)($_POST['db_pass'] ?? ''),
    'url' => trim($_POST['url'] ?? $autoUrl),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1) Token
    $me = preg_match('~^\d+:[\w-]{30,}$~', $v['token']) ? getme($v['token']) : null;
    if (!$me) $errors[] = 'Bot token noto‘g‘ri. @BotFather dan olingan tokenni to‘liq kiriting.';
    // 2) Adminlar
    $admins = array_values(array_filter(array_map('intval', preg_split('~[\s,]+~', $v['admins']))));
    if (!$admins) $errors[] = 'Admin ID kiriting (o‘z ID ingizni @userinfobot dan bilib olasiz).';
    // 3) URL
    if (!preg_match('~^https://.+/bot\.php$~', $v['url'])) $errors[] = 'Webhook manzili https:// bilan boshlanib, /bot.php bilan tugashi kerak (Telegram faqat HTTPS bilan ishlaydi).';
    // 4) MySQL
    if (!$errors) {
        try {
            $pdo = new PDO('mysql:host=' . $v['db_host'] . ';charset=utf8mb4', $v['db_user'], $v['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            if (!preg_match('~^[A-Za-z0-9_]+$~', $v['db_name'])) throw new Exception('Baza nomida faqat lotin harf, raqam va _ bo‘lsin');
            // Baza yo'q bo'lsa — yaratishga urinamiz (ba'zi hostinglarda ruxsat yo'q, unda panel orqali yarating)
            try { $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $v['db_name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); } catch (Throwable $t) {}
            $pdo->exec('USE `' . $v['db_name'] . '`');
        } catch (Throwable $ex) {
            $errors[] = 'MySQL ga ulanib bo‘lmadi: ' . e($ex->getMessage()) . '<br><small>Baza nomi, foydalanuvchi va parolni hosting panelidagi (cPanel → MySQL Databases) bilan solishtiring. Foydalanuvchi bazaga «ALL PRIVILEGES» bilan biriktirilgan bo‘lishi kerak.</small>';
        }
    }
    // 5) config.php ni yozish
    if (!$errors) {
        $secret = bin2hex(random_bytes(16));
        $x = fn($s) => var_export($s, true);
        $cfg = "<?php\n/**\n * CheapSMM Bot — sozlamalar (setup.php tomonidan yaratildi " . date('Y-m-d H:i') . ")\n"
            . " * Muallif / Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi\n */\n"
            . "define('BOT_TOKEN', " . $x($v['token']) . ");\n"
            . "define('ADMINS', [" . implode(', ', $admins) . "]);\n\n"
            . "define('DB_HOST', " . $x($v['db_host']) . ");\ndefine('DB_NAME', " . $x($v['db_name']) . ");\n"
            . "define('DB_USER', " . $x($v['db_user']) . ");\ndefine('DB_PASS', " . $x($v['db_pass']) . ");\n\n"
            . "define('WEBHOOK_SECRET', " . $x($secret) . ");\ndefine('BOT_URL', " . $x($v['url']) . ");\n\n"
            . "date_default_timezone_set('Asia/Tashkent');\n// Muallif: @SardorbekJumayev\n";
        if (@file_put_contents($CONFIG, $cfg) === false) {
            $errors[] = 'config.php ga yozib bo‘lmadi. Fayl huquqini 644/666 qiling.';
        } else {
            file_put_contents($LOCK, date('c'));
            // install.php jadvallarni yaratadi va webhookni o'rnatadi
            header('Location: install.php?secret=' . $secret . '&setup=1');
            exit;
        }
    }
}

$err = $errors ? '<div class="err">' . implode('<br><br>', $errors) . '</div>' : '';
$warn = !$https ? '<div class="err">⚠️ Sayt HTTP orqali ochilgan. Telegram webhook uchun <b>HTTPS (SSL)</b> shart — hosting panelida bepul SSL (Let’s Encrypt) ni yoqing.</div>' : '';
page('<h1>🤖 CheapSMM Bot — o‘rnatish</h1><p class="s">3 ta qadam: bot, admin, MySQL. Qolganini usta o‘zi bajaradi.</p>' . $warn . $err . '
<form method="post" autocomplete="off">
 <div class="h">1. Bot</div>
 <label>Bot token <small>— @BotFather → /newbot</small></label>
 <input name="token" required placeholder="1234567890:AAH..." value="' . e($v['token']) . '">
 <label>Admin Telegram ID <small>— @userinfobot dan bilib oling; bir nechta bo‘lsa vergul bilan</small></label>
 <input name="admins" required placeholder="123456789" value="' . e($v['admins']) . '">

 <div class="h">2. MySQL baza</div>
 <div class="g">
  <div><label>Host</label><input name="db_host" required value="' . e($v['db_host']) . '"></div>
  <div><label>Baza nomi</label><input name="db_name" required placeholder="user_cheapsmm" value="' . e($v['db_name']) . '"></div>
  <div><label>Foydalanuvchi</label><input name="db_user" required placeholder="user_bot" value="' . e($v['db_user']) . '"></div>
  <div><label>Parol</label><input name="db_pass" type="password" value="' . e($v['db_pass']) . '"></div>
 </div>
 <small>cPanel: «MySQL Databases» bo‘limida baza + foydalanuvchi yarating va foydalanuvchini bazaga «ALL PRIVILEGES» bilan qo‘shing.</small>

 <div class="h">3. Webhook</div>
 <label>bot.php manzili <small>— avtomatik aniqlandi</small></label>
 <input name="url" required value="' . e($v['url']) . '">

 <button type="submit">🚀 O‘rnatish</button>
</form>');
// Muallif: @SardorbekJumayev | CheapSMM Bot

<?php
/**
 * ============================================================
 *  CheapSMM Bot — SMM xizmatlari uchun Telegram bot (PHP)
 *  Muallif / Manba: @SardorbekJumayev (Telegram)
 *  Bu kod @SardorbekJumayev tomonidan yozilgan.
 *  Manbasiz (@SardorbekJumayev ko'rsatilmagan holda) tarqatish,
 *  sotish yoki o'zingizniki qilib ishlatish TAQIQLANADI.
 * ============================================================
 */
// Bir marta (yoki yangilanishdan keyin qayta) oching:
//   https://sayt/papka/install.php?secret=WEBHOOK_SECRET
// Eski bazani buzmaydi — yetishmayotgan jadval/ustunlarni qo'shadi.
require __DIR__ . '/core.php';

if (php_sapi_name() !== 'cli' && ($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403);
    exit('secret noto‘g‘ri');
}
$log = [];
function run(string $sql): void
{
    global $log;
    try { db()->exec($sql); } catch (Throwable $e) {
        // "Duplicate column" kabi xatolar — ustun allaqachon bor, normal holat
        if (strpos($e->getMessage(), 'Duplicate') === false) $log[] = 'Xato: ' . $e->getMessage();
    }
}
$E = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
$STYLE = "icon VARCHAR(16) DEFAULT '', style VARCHAR(16) DEFAULT '', emoji_id VARCHAR(32) DEFAULT ''";

run("CREATE TABLE IF NOT EXISTS users (
  uid INT AUTO_INCREMENT PRIMARY KEY, tg_id BIGINT NOT NULL UNIQUE,
  name VARCHAR(255) DEFAULT '', username VARCHAR(64) DEFAULT '', lang VARCHAR(2) DEFAULT '', phone VARCHAR(32) DEFAULT '',
  balance DECIMAL(15,2) NOT NULL DEFAULT 0, deposited DECIMAL(15,2) NOT NULL DEFAULT 0,
  referrer BIGINT DEFAULT NULL, ref_count INT NOT NULL DEFAULT 0, ref_paid TINYINT NOT NULL DEFAULT 0,
  banned TINYINT NOT NULL DEFAULT 0, step VARCHAR(64) DEFAULT '', data TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) AUTO_INCREMENT=10000 $E");

run("CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) PRIMARY KEY, v TEXT) $E");
run("CREATE TABLE IF NOT EXISTS buttons (bkey VARCHAR(64) PRIMARY KEY, text_uz VARCHAR(255) DEFAULT '', text_ru VARCHAR(255) DEFAULT '', text_en VARCHAR(255) DEFAULT '', $STYLE) $E");
run("ALTER TABLE buttons ADD COLUMN icon VARCHAR(16) DEFAULT '' AFTER text_en");
run("CREATE TABLE IF NOT EXISTS texts (tkey VARCHAR(64) NOT NULL, lang VARCHAR(2) NOT NULL, body TEXT, PRIMARY KEY (tkey, lang)) $E");

run("CREATE TABLE IF NOT EXISTS channels (
  id INT AUTO_INCREMENT PRIMARY KEY, chat_id VARCHAR(64) DEFAULT '', name VARCHAR(255) NOT NULL, url VARCHAR(255) DEFAULT '',
  check_sub TINYINT DEFAULT 1, active TINYINT DEFAULT 1, joined_count INT DEFAULT 0, $STYLE, sort INT DEFAULT 0
) $E");
run("CREATE TABLE IF NOT EXISTS join_requests (chat_id VARCHAR(64) NOT NULL, user_id BIGINT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (chat_id, user_id)) $E");

run("CREATE TABLE IF NOT EXISTS sections (
  id INT AUTO_INCREMENT PRIMARY KEY, parent_id INT NOT NULL DEFAULT 0, name VARCHAR(255) NOT NULL,
  $STYLE, sort INT DEFAULT 0, active TINYINT DEFAULT 1, INDEX(parent_id)
) $E");

run("CREATE TABLE IF NOT EXISTS providers (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, url VARCHAR(500) NOT NULL DEFAULT '', api_key VARCHAR(255) DEFAULT '',
  usd_rate DECIMAL(15,4) DEFAULT 12800, markup DECIMAL(8,2) DEFAULT 30, active TINYINT DEFAULT 1
) $E");
run("CREATE TABLE IF NOT EXISTS provider_cache (provider_id INT PRIMARY KEY, data MEDIUMTEXT, updated_at DATETIME) $E");

run("CREATE TABLE IF NOT EXISTS services (
  id INT AUTO_INCREMENT PRIMARY KEY, section_id INT NOT NULL, name VARCHAR(255) NOT NULL,
  api_id INT NOT NULL DEFAULT 0, provider_id VARCHAR(32) DEFAULT '', api_rate DECIMAL(15,6) DEFAULT 0, auto_price TINYINT DEFAULT 1,
  price DECIMAL(15,2) NOT NULL DEFAULT 0, min INT NOT NULL DEFAULT 10, max INT NOT NULL DEFAULT 10000,
  refill VARCHAR(255) DEFAULT '', cancel_txt VARCHAR(255) DEFAULT '', avg_time VARCHAR(255) DEFAULT '', description TEXT,
  $STYLE, sort INT DEFAULT 0, active TINYINT DEFAULT 1, INDEX(section_id), INDEX(api_id)
) $E");

run("CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT NOT NULL, service_id INT NOT NULL, service_name VARCHAR(255) DEFAULT '',
  api_id INT NOT NULL DEFAULT 0, provider_order VARCHAR(64) DEFAULT '', link TEXT, quantity INT NOT NULL,
  price DECIMAL(15,2) NOT NULL, status VARCHAR(32) DEFAULT 'Pending', remains INT DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(user_id), INDEX(status)
) AUTO_INCREMENT=1000 $E");

run("CREATE TABLE IF NOT EXISTS pay_methods (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, type VARCHAR(16) DEFAULT 'manual', info TEXT, rate DECIMAL(15,2) DEFAULT 0,
  $STYLE, sort INT DEFAULT 0, active TINYINT DEFAULT 1
) $E");
run("CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id BIGINT NOT NULL, method VARCHAR(255) DEFAULT '', amount DECIMAL(15,2) NOT NULL,
  status VARCHAR(16) DEFAULT 'pending', created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(user_id), INDEX(status)
) $E");
run("CREATE TABLE IF NOT EXISTS links (
  id INT AUTO_INCREMENT PRIMARY KEY, place VARCHAR(16) NOT NULL DEFAULT 'support', name VARCHAR(255) NOT NULL,
  url VARCHAR(500) DEFAULT '', body TEXT, $STYLE, sort INT DEFAULT 0
) $E");
run("CREATE TABLE IF NOT EXISTS num_servers (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(255) NOT NULL, $STYLE, sort INT DEFAULT 0, active TINYINT DEFAULT 1) $E");
run("CREATE TABLE IF NOT EXISTS num_products (
  id INT AUTO_INCREMENT PRIMARY KEY, server_id INT NOT NULL, name VARCHAR(255) NOT NULL, price DECIMAL(15,2) NOT NULL DEFAULT 0,
  $STYLE, sort INT DEFAULT 0, active TINYINT DEFAULT 1, INDEX(server_id)
) $E");
run("CREATE TABLE IF NOT EXISTS num_stock (
  id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, content TEXT NOT NULL,
  sold_to BIGINT DEFAULT NULL, price DECIMAL(15,2) DEFAULT 0, sold_at DATETIME DEFAULT NULL, INDEX(product_id), INDEX(sold_to)
) $E");
run("CREATE TABLE IF NOT EXISTS savdolar_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  merchant_order_id VARCHAR(64) NOT NULL UNIQUE,
  user_id BIGINT NOT NULL,
  product_id INT NOT NULL,
  product_title VARCHAR(255) DEFAULT '',
  delivery_type VARCHAR(32) DEFAULT '',
  quote_id VARCHAR(64) NOT NULL,
  quoted_price_uzs INT NOT NULL DEFAULT 0,
  accepted_price_uzs INT NOT NULL DEFAULT 0,
  idempotency_key VARCHAR(64) NOT NULL UNIQUE,
  order_request_json TEXT NOT NULL,
  savdolar_order_id VARCHAR(64) DEFAULT '',
  status VARCHAR(32) NOT NULL DEFAULT 'intent',
  charged TINYINT NOT NULL DEFAULT 0,
  refunded TINYINT NOT NULL DEFAULT 0,
  user_debited TINYINT NOT NULL DEFAULT 0,
  user_refunded TINYINT NOT NULL DEFAULT 0,
  delivery_available TINYINT NOT NULL DEFAULT 0,
  activation_sent TINYINT NOT NULL DEFAULT 0,
  activation_identifier VARCHAR(255) DEFAULT '',
  last_error TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX(user_id),
  INDEX(savdolar_order_id),
  INDEX(status)
) $E");

// --- Eski versiyadan yangilash ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
foreach (['channels', 'sections', 'services', 'pay_methods', 'links', 'num_servers', 'num_products'] as $tb) {
    run("ALTER TABLE `$tb` ADD COLUMN icon VARCHAR(16) DEFAULT ''");
}
run("ALTER TABLE channels ADD COLUMN check_sub TINYINT DEFAULT 1");
run("ALTER TABLE channels ADD COLUMN active TINYINT DEFAULT 1");
run("ALTER TABLE channels ADD COLUMN joined_count INT DEFAULT 0");
run("ALTER TABLE services ADD COLUMN api_id INT NOT NULL DEFAULT 0");
run("ALTER TABLE services ADD COLUMN api_rate DECIMAL(15,6) DEFAULT 0");
run("ALTER TABLE services ADD COLUMN auto_price TINYINT DEFAULT 1");
run("ALTER TABLE orders ADD COLUMN api_id INT NOT NULL DEFAULT 0");
// Eski bitta API sozlamasini provayderga ko'chirish
$oldKey = val("SELECT v FROM settings WHERE k = 'smm_api_key'");
if ($oldKey && !val('SELECT COUNT(*) FROM providers')) {
    q('INSERT INTO providers (name, url, api_key, usd_rate, markup) VALUES (?, ?, ?, ?, ?)', [
        'Asosiy panel', (string)val("SELECT v FROM settings WHERE k = 'smm_api_url'"), $oldKey,
        (float)(val("SELECT v FROM settings WHERE k = 'usd_rate'") ?: 12800), (float)(val("SELECT v FROM settings WHERE k = 'markup'") ?: 30),
    ]);
    $pid = db()->lastInsertId();
    q("UPDATE services SET api_id = ? WHERE provider_id <> '' AND api_id = 0", [$pid]);
    q("UPDATE orders SET api_id = ? WHERE provider_order <> '' AND api_id = 0", [$pid]);
}

// --- Namuna ma'lumotlar (faqat bo'sh bazaga) ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
if (!val('SELECT COUNT(*) FROM sections')) {
    foreach (['Telegram', 'Instagram', 'YouTube', 'TikTok', 'Avto xizmatlar'] as $i => $p) {
        [$ic, $em] = SEED_EMOJI[$p];
        q("INSERT INTO sections (parent_id, name, icon, emoji_id, style, sort) VALUES (0, ?, ?, ?, 'primary', ?)", [$p, $ic, $em, $i]);
    }
    $tgId = val("SELECT id FROM sections WHERE name = 'Telegram'");
    $cats = [['👥', 'Obunachilar'], ['👁', 'Ko‘rishlar'], ['👍', 'Reaksiyalar'], ['💬', 'Izohlar'], ['↗️', 'Ulashishlar'], ['📊', 'Ovozlar'],
        ['🌠', 'Hikoyalar'], ['🤖', 'Bot uchun obuna'], ['📮', 'BOOST ovozlar'], ['💝', 'Hadiyalar'], ['⭐️', 'STARS'], ['💫', 'PREMIUM']];
    foreach ($cats as $i => [$ic, $c]) q("INSERT INTO sections (parent_id, name, icon, style, sort) VALUES (?, ?, ?, 'primary', ?)", [$tgId, $c, $ic, $i]);
    $subId = val("SELECT id FROM sections WHERE name = 'Obunachilar'");
    q("INSERT INTO sections (parent_id, name, icon, style) VALUES (?, 'O‘zbek obunachi', '🇺🇿', 'primary')", [$subId]);
    $uzId = db()->lastInsertId();
    foreach ([['14 Kun', 6771], ['30 Kun', 8646], ['60 Kun', 14062], ['90 Kun', 19791]] as $i => [$n, $p]) {
        q("INSERT INTO services (section_id, name, price, min, max, avg_time, description, style, sort) VALUES (?, ?, ?, 50, 2000, '5 daqiqa', '', 'primary', ?)",
            [$uzId, "O‘zbek obunachi (♻️$n)", $p, $i]);
    }
}
if (!val('SELECT COUNT(*) FROM pay_methods')) {
    [$ic, $em] = SEED_EMOJI['Kartaga o‘tkazma'];
    q("INSERT INTO pay_methods (name, type, info, icon, emoji_id, style, sort) VALUES ('Kartaga o‘tkazma', 'manual', ?, ?, ?, 'success', 1)",
        ["💳 Karta: <code>8600 0000 0000 0000</code>\n👤 Egasi: Ism Familiya", $ic, $em]);
    [$ic, $em] = SEED_EMOJI['Stars orqali [avto]'];
    q("INSERT INTO pay_methods (name, type, info, rate, icon, emoji_id, style, sort) VALUES ('Stars orqali [avto]', 'stars', '', 200, ?, ?, 'success', 2)", [$ic, $em]);
}
if (!val('SELECT COUNT(*) FROM links')) {
    q("INSERT INTO links (place, name, icon, url, style, sort) VALUES ('support', 'Admin', '📞', 'https://t.me/username', 'primary', 1)");
    q("INSERT INTO links (place, name, icon, url, style, sort) VALUES ('support', 'Yordam chat', '👥', 'https://t.me/username', '', 2)");
    q("INSERT INTO links (place, name, icon, body, style, sort) VALUES ('info', 'Ommaviy Oferta', '📄', 'Oferta matni shu yerda.', 'primary', 1)");
    q("INSERT INTO links (place, name, icon, body, style, sort) VALUES ('info', 'Qo‘llanma', '📖', 'Qo‘llanma matni shu yerda.', 'primary', 2)");
}
if (!val('SELECT COUNT(*) FROM num_servers')) {
    q("INSERT INTO num_servers (name, icon, style, sort) VALUES ('Server-1', '🌐', 'primary', 1), ('Server-2', '🌐', 'primary', 2)");
}

// --- Webhook ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
$r = tg('setWebhook', [
    'url' => BOT_URL,
    'secret_token' => WEBHOOK_SECRET,
    'allowed_updates' => ['message', 'callback_query', 'pre_checkout_query', 'chat_join_request'],
]);
bot_username();
if (php_sapi_name() === 'cli') {
    echo ($log ? implode("\n", $log) . "\n" : '') . "Baza tayyor. Webhook: " . json_encode($r, JSON_UNESCAPED_UNICODE) . "\n";
    exit;
}
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
$u = bot_username();
$dir = __DIR__;
$cronUrl = preg_replace('~bot\.php$~', 'cron.php', BOT_URL) . '?secret=' . WEBHOOK_SECRET;
echo '<!DOCTYPE html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>CheapSMM Bot — tayyor</title>'
    . '<style>body{margin:0;font-family:system-ui,Segoe UI,Roboto,sans-serif;background:#0f1117;color:#e7e9ee}.w{max-width:620px;margin:32px auto;padding:0 16px}'
    . '.c{background:#181b24;border:1px solid #262b38;border-radius:14px;padding:24px}h1{margin:0 0 12px;font-size:22px}code{display:block;background:#0f1117;padding:10px;border-radius:8px;margin:6px 0 14px;font-size:13px;word-break:break-all}'
    . '.ok{background:#13301f;border:1px solid #1f6b3d;color:#a8f0c4;padding:12px;border-radius:9px}.err{background:#3a1820;border:1px solid #6b2433;color:#ffb3c0;padding:12px;border-radius:9px;margin-bottom:12px}'
    . 'a.b{display:block;text-align:center;margin-top:16px;padding:13px;border-radius:10px;background:#5b7cfa;color:#fff;text-decoration:none;font-weight:600}.f{text-align:center;color:#6b7488;font-size:12px;margin-top:16px}a{color:#8fa6ff}</style></head><body><div class="w"><div class="c">'
    . ($log ? '<div class="err">' . nl2br(h(implode("\n", $log))) . '</div>' : '')
    . (($r['ok'] ?? false) ? '<div class="ok">✅ Baza jadvallari yaratildi va webhook o‘rnatildi!</div>' : '<div class="err">❌ Webhook o‘rnatilmadi: ' . h($r['description'] ?? '') . '<br>SSL (HTTPS) yoqilganini va BOT_URL to‘g‘riligini tekshiring.</div>')
    . '<h1 style="margin-top:18px">Keyingi qadamlar</h1>'
    . '<p>1. Botga kiring va <b>/start</b> bosing, keyin <b>/admin</b>.</p>'
    . '<p>2. Hosting panelida <b>Cron Jobs</b> qo‘shing (har 5 daqiqada):</p><code>*/5 * * * * php ' . h($dir) . '/cron.php</code>'
    . '<p>Kuniga 1 marta narxlarni yangilash:</p><code>0 4 * * * php ' . h($dir) . '/cron.php prices</code>'
    . '<p>Agar hostingda php buyrug‘i ishlamasa, URL orqali:</p><code>*/5 * * * * wget -q -O /dev/null "' . h($cronUrl) . '"</code>'
    . '<p>3. Xavfsizlik uchun <b>setup.php</b> faylini o‘chiring.</p>'
    . '<p>4. Admin panel → <b>API provayderlar</b> → SMM panelingizni ulang.</p>'
    . ($u ? '<a class="b" href="https://t.me/' . h($u) . '">🤖 @' . h($u) . ' ga o‘tish</a>' : '')
    . '</div><div class="f">CheapSMM Bot v' . BOT_VERSION . ' · Dasturchi: <a href="https://t.me/saidazaam">@SardorbekJumayev</a> · Manbasiz tarqatish taqiqlanadi</div></div></body></html>';
// Muallif: @SardorbekJumayev | CheapSMM Bot

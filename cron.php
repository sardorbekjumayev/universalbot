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
// Har 5 daqiqada:   php /yo'l/cron.php            — buyurtma statuslari + pul qaytarish
// Kuniga 1-2 marta: php /yo'l/cron.php prices     — narx, min/max ni provayderlardan yangilash
// (yoki brauzer orqali: cron.php?secret=WEBHOOK_SECRET[&prices=1])
require __DIR__ . '/core.php';

$cli = php_sapi_name() === 'cli';
if (!$cli && ($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403);
    exit;
}
set_time_limit(0);
$LANG = 'uz';

$orders = rows("SELECT * FROM orders WHERE provider_order <> '' AND api_id > 0 AND status NOT IN ('Completed', 'Canceled', 'Partial', 'Error') ORDER BY id LIMIT 2000");
sync_orders($orders);
echo 'Orders: ' . count($orders) . "\n";

$svCount = savdolar_sync_pending(true);
echo 'Savdolar: ' . $svCount . "\n";

if (($cli && in_array('prices', $argv ?? [], true)) || isset($_GET['prices'])) {
    foreach (rows('SELECT * FROM providers WHERE active = 1') as $p) {
        echo $p['name'] . ': ' . json_encode(sync_prices($p)) . "\n";
    }
}
// Muallif: @SardorbekJumayev | CheapSMM Bot

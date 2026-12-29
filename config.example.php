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
// ============ SOZLAMALAR (namuna) ============
// Odatda bu faylga tegmang: setup.php avtomatik config.php ni yaratadi.
// Qo'lda sozlamoqchi bo'lsangiz — shu faylni config.php nomi bilan nusxalab, to'ldiring.
// @BotFather dan olingan token
define('BOT_TOKEN', '123456:ABC-DEF...');

// Adminlarning Telegram ID raqamlari (bir nechta bo'lishi mumkin)
define('ADMINS', [123456789]);

// MySQL ma'lumotlar bazasi
define('DB_HOST', 'localhost');
define('DB_NAME', 'cheapsmm');
define('DB_USER', 'root');
define('DB_PASS', '');

// Webhook uchun maxfiy so'z (faqat lotin harf/raqam, _ va -). install.php va cron.php ham shu bilan himoyalanadi
define('WEBHOOK_SECRET', 'change_me_random_secret_123');

// bot.php joylashgan to'liq https manzil
define('BOT_URL', 'https://example.com/cheapsmm/bot.php');

date_default_timezone_set('Asia/Tashkent');

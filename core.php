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
// config.php ni setup.php yaratadi. Hali yo'q bo'lsa — o'rnatish ustasiga yo'naltiramiz.
// Manba: @SardorbekJumayev
if (!is_file(__DIR__ . '/config.php')) {
    if (php_sapi_name() !== 'cli' && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'bot.php') { header('Location: setup.php'); exit; }
    http_response_code(503);
    exit("config.php topilmadi. Avval setup.php ni oching.\n");
}
require_once __DIR__ . '/config.php';

// Muallif (manba) — o'chirmang!
const BOT_AUTHOR = '@SardorbekJumayev';
const BOT_VERSION = '2.1';

// Xatolar bot papkasidagi error.log ga yoziladi (debug.php orqali ko'rish mumkin)
// Manba: @SardorbekJumayev
ini_set('log_errors', '1');
ini_set('display_errors', '0');
ini_set('error_log', __DIR__ . '/error.log');
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log('FATAL: ' . $e['message'] . ' @' . basename($e['file']) . ':' . $e['line']);
    }
});
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/savdolar.php';

// ================= DB =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function db(): PDO
{
    static $pdo = null;
    if (!$pdo) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function row(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }

// ================= Premium emoji =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// Sozlamalarda yoqilgan bo'lsa — premium emoji (tugma ikonkasi va matndagi <tg-emoji>) ishlatiladi,
// aks holda avtomatik oddiy emoji bilan almashtiriladi.
function premium_on(): bool { return setting('premium_emoji') === '1'; }

// Tugmalarni yakuniy ko'rinishga keltiradi: premium yoqilgan bo'lsa ikonka, aks holda oddiy emoji matn boshida
function finalize_markup(array $mk, bool $premium): array
{
    foreach (['inline_keyboard', 'keyboard'] as $k) {
        if (!isset($mk[$k])) continue;
        foreach ($mk[$k] as &$r) {
            foreach ($r as &$b) {
                $plain = $b['_p'] ?? '';
                unset($b['_p']);
                if ($premium && !empty($b['icon_custom_emoji_id'])) continue;
                unset($b['icon_custom_emoji_id']);
                if ($plain !== '') $b['text'] = $plain . ' ' . $b['text'];
            }
            unset($b);
        }
        unset($r);
    }
    return $mk;
}
function strip_tg_emoji(string $s): string
{
    return preg_replace('~<tg-emoji[^>]*>(.*?)</tg-emoji>~su', '$1', $s);
}

// ================= Telegram =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// $premium: null = sozlamaga qarab, true/false = majburan
function tg(string $method, array $params = [], ?bool $premium = null, bool $retry = true): array
{
    $usePremium = $premium ?? premium_on();
    $send = $params;
    if (isset($send['reply_markup']) && is_array($send['reply_markup'])) $send['reply_markup'] = finalize_markup($send['reply_markup'], $usePremium);
    if (!$usePremium) foreach (['text', 'caption'] as $k) if (isset($send[$k])) $send[$k] = strip_tg_emoji($send[$k]);

    $ch = curl_init('https://api.telegram.org/bot' . BOT_TOKEN . '/' . $method);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($send, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => 30,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    $j = json_decode((string)$res, true) ?: ['ok' => false, 'description' => 'no response'];
    if (!$j['ok']) {
        $desc = (string)($j['description'] ?? '');
        // Premium emoji ishlatib bo'lmasa — oddiy emoji bilan qayta yuboramiz
        if ($retry && $usePremium && stripos($desc, 'emoji') !== false) return tg($method, $params, false, false);
        if (stripos($desc, 'message is not modified') === false) error_log("TG $method: $res");
    }
    return $j;
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function fmt($n): string
{
    $n = round((float)$n, 2);
    return number_format($n, floor($n) == $n ? 0 : 2, '.', ' ');
}
function pe(string $id, string $fallback): string { return '<tg-emoji emoji-id="' . h($id) . '">' . $fallback . '</tg-emoji>'; }

// ================= Javob yuborish =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
$CBQ = null;
function send($chat, string $text, $markup = null, array $extra = []): array
{
    $p = ['chat_id' => $chat, 'text' => $text, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]] + $extra;
    if ($markup) $p['reply_markup'] = $markup;
    return tg('sendMessage', $p);
}
function edit($chat, int $mid, string $text, $markup = null): array
{
    $p = ['chat_id' => $chat, 'message_id' => $mid, 'text' => $text, 'parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]];
    if ($markup) $p['reply_markup'] = $markup;
    $r = tg('editMessageText', $p);
    if (!$r['ok'] && stripos($r['description'] ?? '', 'not modified') === false) {
        tg('deleteMessage', ['chat_id' => $chat, 'message_id' => $mid]);
        return send($chat, $text, $markup);
    }
    return $r;
}
function show(string $text, $markup = null): array
{
    global $CBQ, $U;
    if ($CBQ && isset($CBQ['message']['message_id'])) return edit($U['tg_id'], $CBQ['message']['message_id'], $text, $markup);
    return send($U['tg_id'], $text, $markup);
}
function del_cb_msg(): void
{
    global $CBQ, $U;
    if ($CBQ && isset($CBQ['message']['message_id'])) tg('deleteMessage', ['chat_id' => $U['tg_id'], 'message_id' => $CBQ['message']['message_id']]);
}
$CB_ANSWERED = false;
function answer(string $text = '', bool $alert = false): void
{
    global $CBQ, $CB_ANSWERED;
    if (!$CBQ || $CB_ANSWERED) return;
    $CB_ANSWERED = true;
    tg('answerCallbackQuery', ['callback_query_id' => $CBQ['id'], 'text' => mb_substr($text, 0, 190), 'show_alert' => $alert]);
}

// ================= Sozlamalar / matnlar =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
$SETTINGS = null;
function setting(string $k): string
{
    global $SETTINGS;
    if ($SETTINGS === null) {
        $SETTINGS = [];
        try { foreach (rows('SELECT k, v FROM settings') as $r) $SETTINGS[$r['k']] = $r['v']; } catch (Throwable $e) {}
    }
    return (string)($SETTINGS[$k] ?? (DEFAULT_SETTINGS[$k] ?? ''));
}
function set_setting(string $k, string $v): void
{
    global $SETTINGS;
    q('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
    if ($SETTINGS !== null) $SETTINGS[$k] = $v;
}
function t(string $key, array $vars = [], ?string $lang = null): string
{
    global $LANG;
    $lang = $lang ?: ($LANG ?: 'uz');
    $b = val('SELECT body FROM texts WHERE tkey = ? AND lang = ?', [$key, $lang]);
    if ($b === null && $lang !== 'uz') $b = val('SELECT body FROM texts WHERE tkey = ? AND lang = ?', [$key, 'uz']);
    if ($b === null) $b = TEXTS[$key][$lang] ?? TEXTS[$key]['uz'] ?? $key;
    foreach ($vars as $k => $v) $b = str_replace('{' . $k . '}', (string)$v, $b);
    return $b;
}

// ================= Tugmalar =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
$BTN_CACHE = [];
function btn_cfg(string $key): array
{
    global $BTN_CACHE;
    if (!isset($BTN_CACHE[$key])) {
        $r = row('SELECT * FROM buttons WHERE bkey = ?', [$key]);
        $d = BUTTONS[$key] ?? ['uz' => $key];
        $BTN_CACHE[$key] = [
            'uz' => ($r['text_uz'] ?? '') !== '' ? $r['text_uz'] : $d['uz'],
            'ru' => ($r['text_ru'] ?? '') !== '' ? $r['text_ru'] : ($d['ru'] ?? $d['uz']),
            'en' => ($r['text_en'] ?? '') !== '' ? $r['text_en'] : ($d['en'] ?? $d['uz']),
            'icon' => $r ? (string)$r['icon'] : ($d['icon'] ?? ''),
            'style' => $r ? (string)$r['style'] : ($d['style'] ?? ''),
            'emoji' => $r ? (string)$r['emoji_id'] : ($d['emoji'] ?? ''),
        ];
    }
    return $BTN_CACHE[$key];
}
function btn_text(string $key, ?string $lang = null): string
{
    global $LANG;
    return btn_cfg($key)[$lang ?: ($LANG ?: 'uz')];
}
function save_btn(string $key, array $fields): void
{
    global $BTN_CACHE;
    $c = btn_cfg($key);
    $d = array_merge(['text_uz' => $c['uz'], 'text_ru' => $c['ru'], 'text_en' => $c['en'], 'icon' => $c['icon'], 'style' => $c['style'], 'emoji_id' => $c['emoji']], $fields);
    q('REPLACE INTO buttons (bkey, text_uz, text_ru, text_en, icon, style, emoji_id) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$key, $d['text_uz'], $d['text_ru'], $d['text_en'], $d['icon'], $d['style'], $d['emoji_id']]);
    unset($BTN_CACHE[$key]);
}
// Rang (style) + premium emoji (icon_custom_emoji_id) + oddiy emoji (_p, premium o'chiq bo'lsa ishlatiladi)
function decorate(array $b, ?string $style, ?string $emoji, ?string $icon = ''): array
{
    if ($style) $b['style'] = $style;
    if ($emoji) $b['icon_custom_emoji_id'] = (string)$emoji;
    if ($icon !== null && $icon !== '') $b['_p'] = $icon;
    return $b;
}
function kb(string $key, array $extra = []): array
{
    $c = btn_cfg($key);
    return decorate(['text' => btn_text($key)] + $extra, $c['style'], $c['emoji'], $c['icon']);
}
function ikb(string $key, string $cb): array { return kb($key, ['callback_data' => $cb]); }
function ib(string $text, string $cb, ?string $style = '', ?string $emoji = '', ?string $icon = ''): array
{
    return decorate(['text' => $text, 'callback_data' => $cb], $style, $emoji, $icon);
}
function ub(string $text, string $url, ?string $style = '', ?string $emoji = '', ?string $icon = ''): array
{
    return decorate(['text' => $text, 'url' => $url], $style, $emoji, $icon);
}
// Bazadagi qator (bo'lim, xizmat, kanal...) uchun tugma
function rb(array $r, string $cb, ?string $text = null): array
{
    return ib($text ?? $r['name'], $cb, $r['style'] ?? '', $r['emoji_id'] ?? '', $r['icon'] ?? '');
}
function rub(array $r, string $url, ?string $text = null): array
{
    return ub($text ?? $r['name'], $url, $r['style'] ?? '', $r['emoji_id'] ?? '', $r['icon'] ?? '');
}
function inline(array $rows): array { return ['inline_keyboard' => array_values($rows)]; }
function reply(array $rows): array { return ['keyboard' => array_values($rows), 'resize_keyboard' => true]; }
function grid(array $btns, int $n = 2): array { return array_chunk($btns, $n); }

// Kelgan matn qaysi tugmaga tegishli (barcha tillar, premium yoqilgan/o'chiq holatlarda)
function match_btn(string $text, array $keys): ?string
{
    foreach ($keys as $k) {
        $c = btn_cfg($k);
        foreach (['uz', 'ru', 'en'] as $l) {
            if ($c[$l] === $text || ($c['icon'] !== '' && $c['icon'] . ' ' . $c[$l] === $text)) return $k;
        }
    }
    return null;
}

// ================= Entities -> HTML =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function entities_to_html(string $text, array $entities = []): string
{
    if (!$entities) return h($text);
    $u = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
    $len = intdiv(strlen($u), 2);
    $open = $close = [];
    $bounds = [0 => true, $len => true];
    foreach ($entities as $i => $e) {
        [$o, $c] = entity_tags($e);
        if ($o === '') continue;
        $s = (int)$e['offset'];
        $end = $s + (int)$e['length'];
        $open[$s][] = [(int)$e['length'], $i, $o];
        $close[$end][] = [(int)$e['length'], $i, $c];
        $bounds[$s] = $bounds[$end] = true;
    }
    ksort($bounds);
    $pos = array_keys($bounds);
    $out = '';
    foreach ($pos as $idx => $p) {
        if (isset($close[$p])) {
            usort($close[$p], fn($a, $b) => $a[0] <=> $b[0] ?: $b[1] <=> $a[1]);
            foreach ($close[$p] as $x) $out .= $x[2];
        }
        if (isset($open[$p])) {
            usort($open[$p], fn($a, $b) => $b[0] <=> $a[0] ?: $a[1] <=> $b[1]);
            foreach ($open[$p] as $x) $out .= $x[2];
        }
        if (isset($pos[$idx + 1])) $out .= h(mb_convert_encoding(substr($u, $p * 2, ($pos[$idx + 1] - $p) * 2), 'UTF-8', 'UTF-16LE'));
    }
    return $out;
}
function entity_tags(array $e): array
{
    switch ($e['type']) {
        case 'bold': return ['<b>', '</b>'];
        case 'italic': return ['<i>', '</i>'];
        case 'underline': return ['<u>', '</u>'];
        case 'strikethrough': return ['<s>', '</s>'];
        case 'spoiler': return ['<tg-spoiler>', '</tg-spoiler>'];
        case 'code': return ['<code>', '</code>'];
        case 'pre': return [isset($e['language']) ? '<pre><code class="language-' . h($e['language']) . '">' : '<pre>', isset($e['language']) ? '</code></pre>' : '</pre>'];
        case 'text_link': return ['<a href="' . h($e['url']) . '">', '</a>'];
        case 'custom_emoji': return ['<tg-emoji emoji-id="' . h($e['custom_emoji_id']) . '">', '</tg-emoji>'];
        case 'blockquote': return ['<blockquote>', '</blockquote>'];
        case 'expandable_blockquote': return ['<blockquote expandable>', '</blockquote>'];
    }
    return ['', ''];
}
function msg_html(array $m): string
{
    if (isset($m['text'])) return entities_to_html($m['text'], $m['entities'] ?? []);
    if (isset($m['caption'])) return entities_to_html($m['caption'], $m['caption_entities'] ?? []);
    return '';
}
// Xabardagi birinchi premium emoji: [id, oddiy ko'rinishi]
function first_custom_emoji(array $m): ?array
{
    $text = $m['text'] ?? $m['caption'] ?? '';
    foreach (array_merge($m['entities'] ?? [], $m['caption_entities'] ?? []) as $e) {
        if ($e['type'] === 'custom_emoji') {
            $u = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
            $plain = mb_convert_encoding(substr($u, $e['offset'] * 2, $e['length'] * 2), 'UTF-8', 'UTF-16LE');
            return [(string)$e['custom_emoji_id'], $plain];
        }
    }
    if (isset($m['sticker']['custom_emoji_id'])) return [(string)$m['sticker']['custom_emoji_id'], $m['sticker']['emoji'] ?? ''];
    if (preg_match('~^(\d{10,25})(?:\s+(\S+))?$~u', trim($text), $mm)) return [$mm[1], $mm[2] ?? ''];
    return null;
}

// ================= Foydalanuvchi =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function admin_ids(): array
{
    $ids = array_map('intval', ADMINS);
    foreach (preg_split('~[\s,]+~', setting('extra_admins'), -1, PREG_SPLIT_NO_EMPTY) as $x) $ids[] = (int)$x;
    return array_values(array_unique($ids));
}
function is_admin($id = null): bool
{
    global $U;
    return in_array((int)($id ?? $U['tg_id'] ?? 0), admin_ids(), true);
}
function notify_admins(string $text, $markup = null): void { foreach (admin_ids() as $a) send($a, $text, $markup); }
function mask_buyer_name(string $name): string
{
    $name = trim($name);
    if ($name === '') return 'M*****';
    return mb_substr($name, 0, 1) . '*****';
}
function post_order_to_channel(string $title, float $price, string $orderId, string $buyerName, string $status = 'Qabul qilindi'): void
{
    $ch = trim((string)setting('orders_channel'));
    if ($ch === '') return;
    $oidStr = (string)$orderId;
    $maskedId = strlen($oidStr) > 2 ? '***' . substr($oidStr, -2) : '***' . $oidStr;
    $txt = "🎉 <b>Yangi buyurtma!</b>\n\n"
        . "🛒 " . h($title) . "\n"
        . "💳 Narx: <b>" . fmt($price) . " so‘m</b>\n"
        . "🕒 Sana: " . date('d.m.Y H:i') . "\n"
        . "✅ Holat: " . h($status) . "\n\n"
        . "👤 Xaridor (anonim): <code>" . h(mask_buyer_name($buyerName)) . "</code>\n"
        . "📌 Buyurtma ID: <code>" . h($maskedId) . "</code>";
    tg('sendMessage', ['chat_id' => $ch, 'text' => $txt, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true], false);
}
function set_step(string $step, array $data = []): void
{
    global $U;
    $j = json_encode($data, JSON_UNESCAPED_UNICODE);
    q('UPDATE users SET step = ?, data = ? WHERE tg_id = ?', [$step, $j, $U['tg_id']]);
    $U['step'] = $step;
    $U['data'] = $j;
}
function step_data(): array { global $U; return json_decode($U['data'] ?? '[]', true) ?: []; }
function reload_user(): void { global $U; $U = row('SELECT * FROM users WHERE tg_id = ?', [$U['tg_id']]); }
function add_balance($tg, float $amount, bool $deposit = false): void
{
    if ($amount <= 0) return;
    q('UPDATE users SET balance = balance + ?' . ($deposit ? ', deposited = deposited + ?' : '') . ' WHERE tg_id = ?',
        $deposit ? [$amount, $amount, $tg] : [$amount, $tg]);
}
function take_balance($tg, float $amount): bool
{
    if ($amount < 0) return false;
    if ($amount == 0.0) return (bool)val('SELECT 1 FROM users WHERE tg_id = ? AND balance >= 0', [$tg]);
    return q('UPDATE users SET balance = balance - ? WHERE tg_id = ? AND balance >= ?', [$amount, $tg, $amount])->rowCount() === 1;
}
function bot_username(): string
{
    $u = setting('bot_username');
    if ($u === '') {
        $u = tg('getMe')['result']['username'] ?? '';
        if ($u) set_setting('bot_username', $u);
    }
    return ltrim($u, '@');
}
function bot_id(): int { return (int)explode(':', BOT_TOKEN)[0]; }

// ================= SMM API provayderlar (standart v2 API) =================
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function provider(int $id): ?array { return $id ? row('SELECT * FROM providers WHERE id = ?', [$id]) : null; }
function smm(array $prov, array $params): ?array
{
    $params['key'] = $prov['api_key'];
    $ch = curl_init($prov['url']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params),
        CURLOPT_TIMEOUT => 60,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ]);
    $r = curl_exec($ch);
    curl_close($ch);
    $j = json_decode((string)$r, true);
    if (!is_array($j)) error_log('SMM API ' . $prov['name'] . ': ' . substr((string)$r, 0, 500));
    return is_array($j) ? $j : null;
}
// Provayder xizmatlari ro'yxati (10 daqiqa keshlanadi)
function provider_services(array $prov, bool $fresh = false): ?array
{
    $c = row('SELECT data, updated_at FROM provider_cache WHERE provider_id = ?', [$prov['id']]);
    if (!$fresh && $c && strtotime($c['updated_at']) > time() - 600) return json_decode($c['data'], true);
    $list = smm($prov, ['action' => 'services', 'lang' => 'uz']);
    if (!is_array($list) || isset($list['error'])) return null;
    $list = array_values(array_filter($list, fn($s) => is_array($s) && isset($s['service'])));
    q('REPLACE INTO provider_cache (provider_id, data, updated_at) VALUES (?, ?, NOW())', [$prov['id'], json_encode($list, JSON_UNESCAPED_UNICODE)]);
    return $list;
}
function provider_categories(array $list): array
{
    $cats = [];
    foreach ($list as $s) $cats[(string)($s['category'] ?? 'Boshqa')] = true;
    return array_keys($cats);
}
function calc_price(array $prov, float $rate): float
{
    return round($rate * (float)$prov['usd_rate'] * (1 + (float)$prov['markup'] / 100));
}
// Provayder xizmatini bo'limga qo'shadi (allaqachon bo'lsa — o'tkazib yuboradi)
function import_service(array $prov, array $s, int $sectionId): bool
{
    if (val('SELECT id FROM services WHERE api_id = ? AND provider_id = ? AND section_id = ?', [$prov['id'], (string)$s['service'], $sectionId])) return false;
    $desc = h(trim((string)($s['description'] ?? $s['desc'] ?? '')));
    q('INSERT INTO services (section_id, name, api_id, provider_id, api_rate, price, min, max, refill, cancel_txt, description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        $sectionId, mb_substr((string)$s['name'], 0, 120), $prov['id'], (string)$s['service'], (float)$s['rate'],
        calc_price($prov, (float)$s['rate']), (int)$s['min'], (int)$s['max'],
        !empty($s['refill']) ? '✅ Mavjud' : '', !empty($s['cancel']) ? '✅ Mavjud' : '',
        $desc,
    ]);
    return true;
}
// Narx, min/max ni provayderdan yangilaydi; provayderda yo'qolgan xizmatlarni o'chiradi
function sync_prices(array $prov): array
{
    $list = provider_services($prov, true);
    if ($list === null) return ['error' => true];
    $by = [];
    foreach ($list as $s) $by[(string)$s['service']] = $s;
    $upd = $off = 0;
    foreach (rows('SELECT * FROM services WHERE api_id = ?', [$prov['id']]) as $l) {
        $s = $by[(string)$l['provider_id']] ?? null;
        if (!$s) {
            if ($l['active']) { q('UPDATE services SET active = 0 WHERE id = ?', [$l['id']]); $off++; }
            continue;
        }
        $price = $l['auto_price'] ? calc_price($prov, (float)$s['rate']) : (float)$l['price'];
        $desc = ($l['description'] === '' || $l['description'] === null) ? h(trim((string)($s['description'] ?? $s['desc'] ?? ''))) : $l['description'];
        q('UPDATE services SET api_rate = ?, price = ?, min = ?, max = ?, description = ? WHERE id = ?', [(float)$s['rate'], $price, (int)$s['min'], (int)$s['max'], $desc, $l['id']]);
        $upd++;
    }
    return ['updated' => $upd, 'disabled' => $off];
}

function status_label(string $s): string
{
    $map = ['Pending' => '⏳ Kutilmoqda', 'Processing' => '🔄 Jarayonda', 'In progress' => '🔄 Bajarilmoqda',
        'Completed' => '✅ Bajarildi', 'Partial' => '⚠️ Qisman', 'Canceled' => '❌ Bekor qilindi', 'Error' => '❌ Xato'];
    return $map[$s] ?? h($s);
}
const FINAL_STATUSES = ['Completed', 'Canceled', 'Partial', 'Error'];

// Buyurtmani yakuniy statusga o'tkazadi va kerak bo'lsa pulni qaytaradi
function apply_order_status(array $o, string $new, int $remains = 0): void
{
    if ($new === $o['status']) return;
    if (!q('UPDATE orders SET status = ?, remains = ? WHERE id = ? AND status = ?', [$new, $remains, $o['id'], $o['status']])->rowCount()) return;
    $refund = 0;
    if ($new === 'Canceled' || $new === 'Error') $refund = (float)$o['price'];
    if ($new === 'Partial' && $o['quantity'] > 0) $refund = round((float)$o['price'] * $remains / (int)$o['quantity'], 2);
    if ($refund > 0) {
        add_balance($o['user_id'], $refund);
        send($o['user_id'], "♻️ <b>#{$o['id']}</b> — " . status_label($new) . "\n💰 +" . fmt($refund) . " so‘m balansingizga qaytarildi");
    }
}
function sync_orders(array $orders): void
{
    $groups = [];
    foreach ($orders as $o) {
        if ($o['provider_order'] !== '' && $o['api_id'] && !in_array($o['status'], FINAL_STATUSES, true)) $groups[$o['api_id']][$o['provider_order']] = $o;
    }
    foreach ($groups as $pid => $map) {
        $prov = provider((int)$pid);
        if (!$prov) continue;
        foreach (array_chunk(array_keys($map), 100) as $chunk) {
            $r = smm($prov, ['action' => 'status', 'orders' => implode(',', $chunk)]);
            if (!$r) continue;
            foreach ($chunk as $po) {
                $st = $r[$po] ?? null;
                if (!is_array($st) || empty($st['status'])) continue;
                apply_order_status($map[$po], (string)$st['status'], (int)($st['remains'] ?? 0));
            }
        }
    }
}
// Muallif: @SardorbekJumayev | CheapSMM Bot

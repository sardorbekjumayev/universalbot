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
require __DIR__ . '/core.php';
require __DIR__ . '/admin.php';

// --- Webhook himoyasi ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
if (($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403);
    exit;
}
$update = json_decode(file_get_contents('php://input'), true);
if (!$update) exit;

// Telegramga darhol 200 qaytaramiz (uzoq ishlar qayta yuborilmasligi uchun)
ignore_user_abort(true);
set_time_limit(0);
header('Content-Length: 0');
header('Connection: close');
http_response_code(200);
flush();
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();

// --- Stars to'lovi ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
if (isset($update['pre_checkout_query'])) {
    tg('answerPreCheckoutQuery', ['pre_checkout_query_id' => $update['pre_checkout_query']['id'], 'ok' => true]);
    exit;
}
// --- Yopiq kanalga qo'shilish so'rovi — obuna hisoblanadi ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
if (isset($update['chat_join_request'])) {
    $jr = $update['chat_join_request'];
    q('INSERT IGNORE INTO join_requests (chat_id, user_id) VALUES (?, ?)', [(string)$jr['chat']['id'], $jr['from']['id']]);
    exit;
}

$MSG = $update['message'] ?? null;
$CBQ = $update['callback_query'] ?? null;
if ($MSG && ($MSG['chat']['type'] ?? '') !== 'private') exit;
if ($CBQ && ($CBQ['message']['chat']['type'] ?? 'private') !== 'private') exit;
$FROM = $MSG['from'] ?? $CBQ['from'] ?? null;
if (!$FROM) exit;

// --- Foydalanuvchi ---
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
$U = row('SELECT * FROM users WHERE tg_id = ?', [$FROM['id']]);
$fullName = trim(($FROM['first_name'] ?? '') . ' ' . ($FROM['last_name'] ?? ''));
if (!$U) {
    $ref = null;
    if ($MSG && preg_match('~^/start\s+cS(\d+)~', $MSG['text'] ?? '', $m)) {
        $ref = val('SELECT tg_id FROM users WHERE uid = ?', [(int)$m[1]]);
        if ($ref == $FROM['id']) $ref = null;
    }
    q('INSERT IGNORE INTO users (tg_id, name, username, referrer, data) VALUES (?, ?, ?, ?, ?)', [$FROM['id'], $fullName, $FROM['username'] ?? '', $ref, '[]']);
    $U = row('SELECT * FROM users WHERE tg_id = ?', [$FROM['id']]);
} elseif ($U['name'] !== $fullName || $U['username'] !== ($FROM['username'] ?? '')) {
    q('UPDATE users SET name = ?, username = ? WHERE tg_id = ?', [$fullName, $FROM['username'] ?? '', $FROM['id']]);
}
$LANG = $U['lang'] ?: 'uz';
$CHAT = $U['tg_id'];

try {
    // Texnik ishlar rejimi
    if (setting('bot_active') !== '1' && !is_admin()) {
        if ($CBQ) answer(strip_tags(t('maintenance')), true); else send($CHAT, t('maintenance'));
    } elseif ($MSG) handle_message($MSG);
    elseif ($CBQ) handle_callback($CBQ);
} catch (Throwable $e) {
    error_log('BOT ERROR: ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
}
answer();
exit;

// =====================================================================
//                         FOYDALANUVCHI QISMI
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// =====================================================================

function main_kb(): array
{
    $rows = [
        [kb('m_number'), kb('m_services')],
        [kb('m_subs')],
        [kb('m_orders'), kb('m_cabinet')],
        [kb('m_earn'), kb('m_deposit')],
        [kb('m_support'), kb('m_info')],
    ];
    if (is_admin()) $rows[] = [kb('m_admin')];
    return reply($rows);
}
function back_kb(): array { return reply([[kb('back')]]); }

function main_menu(): void
{
    global $CHAT;
    set_step('');
    send($CHAT, t('main_menu'), main_kb());
}

function show_lang(): void
{
    show(t('choose_lang'), inline([
        [ib('O‘zbekcha', 'lang:uz', 'primary', '', '🇺🇿')],
        [ib('English', 'lang:en', 'primary', '', '🇬🇧')],
        [ib('Русский', 'lang:ru', 'primary', '', '🇷🇺')],
    ]));
}

// ---------------- Majburiy obuna ----------------
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function channel_states(): array
{
    global $CHAT;
    if (setting('sub_enabled') !== '1') return [];
    $res = [];
    foreach (rows('SELECT * FROM channels WHERE active = 1 ORDER BY sort, id') as $c) {
        $c['joined'] = true;
        if ($c['check_sub'] && $c['chat_id'] !== '') {
            $r = tg('getChatMember', ['chat_id' => $c['chat_id'], 'user_id' => $CHAT]);
            if ($r['ok']) {
                $st = $r['result']['status'] ?? 'left';
                $c['joined'] = in_array($st, ['member', 'administrator', 'creator'], true) || ($st === 'restricted' && !empty($r['result']['is_member']));
                if (!$c['joined']) $c['joined'] = (bool)val('SELECT 1 FROM join_requests WHERE chat_id = ? AND user_id = ?', [$c['chat_id'], $CHAT]);
            }
            // Bot kanalda admin bo'lmasa — foydalanuvchini to'smaymiz (adminga panelda ogohlantirish chiqadi)
        }
        $res[] = $c;
    }
    return $res;
}
function missing_channels(array $chs): array { return array_values(array_filter($chs, fn($c) => !$c['joined'] && $c['check_sub'])); }
function sub_markup(array $chs): array
{
    $rows = [];
    foreach ($chs as $c) {
        $mark = $c['check_sub'] ? ($c['joined'] ? '✅ ' : '❌ ') : '';
        $rows[] = [rub($c, $c['url'], $mark . $c['name'])];
    }
    $rows[] = [ikb('check_sub', 'chk')];
    return inline($rows);
}
function show_sub(array $chs): void
{
    set_step('sub', ['miss' => array_map(fn($c) => (int)$c['id'], missing_channels($chs))]);
    show(t('sub_required', ['rules' => h(setting('rules_url'))]), sub_markup($chs));
}

// Ro'yxatdan o'tish bosqichlari: til -> obuna -> telefon
function gate(bool $silent = false): bool
{
    global $U, $CHAT;
    if ($U['banned']) { if (!$silent) send($CHAT, t('banned')); else answer(strip_tags(t('banned')), true); return false; }
    if (!$U['lang']) { show_lang(); return false; }
    if (!is_admin()) {
        $chs = channel_states();
        if (missing_channels($chs)) { show_sub($chs); return false; }
    }
    if (setting('require_phone') === '1' && !$U['phone']) {
        set_step('phone');
        send($CHAT, t('ask_phone'), reply([[kb('send_phone', ['request_contact' => true])]]));
        return false;
    }
    finish_registration();
    return true;
}

function finish_registration(): void
{
    global $U;
    if ($U['referrer'] && !$U['ref_paid']) {
        if (q('UPDATE users SET ref_paid = 1 WHERE tg_id = ? AND ref_paid = 0', [$U['tg_id']])->rowCount()) {
            $bonus = (float)setting('ref_bonus');
            q('UPDATE users SET balance = balance + ?, ref_count = ref_count + 1 WHERE tg_id = ?', [$bonus, $U['referrer']]);
            $rl = val('SELECT lang FROM users WHERE tg_id = ?', [$U['referrer']]) ?: 'uz';
            send($U['referrer'], t('ref_new', ['bonus' => fmt($bonus)], $rl));
        }
        $U['ref_paid'] = 1;
    }
}

function handle_message(array $m): void
{
    global $U, $CHAT;
    $text = $m['text'] ?? '';

    if (isset($m['successful_payment'])) {
        $sp = $m['successful_payment'];
        if (preg_match('~^dep:(\d+):([\d.]+)$~', $sp['invoice_payload'], $mm) && (int)$mm[1] === (int)$CHAT) {
            $amount = (float)$mm[2];
            add_balance($CHAT, $amount, true);
            q("INSERT INTO payments (user_id, method, amount, status) VALUES (?, 'Stars', ?, 'approved')", [$CHAT, $amount]);
            send($CHAT, t('pay_approved', ['amount' => fmt($amount)]), main_kb());
            notify_admins("⭐️ Stars orqali to‘lov: <b>" . fmt($amount) . "</b> so‘m (" . (int)$sp['total_amount'] . " ⭐️)\n👤 <code>$CHAT</code>");
        }
        return;
    }

    if (preg_match('~^/start~', $text)) {
        set_step('');
        if (gate()) main_menu();
        return;
    }

    if (isset($m['contact'])) {
        if ((int)($m['contact']['user_id'] ?? 0) !== (int)$CHAT) { send($CHAT, t('phone_wrong')); return; }
        q('UPDATE users SET phone = ? WHERE tg_id = ?', [$m['contact']['phone_number'], $CHAT]);
        $U['phone'] = $m['contact']['phone_number'];
        set_step('');
        send($CHAT, t('phone_ok'));
        if (gate()) main_menu();
        return;
    }

    if (is_admin()) {
        if ($text === '/admin' || match_btn($text, ['m_admin'])) { set_step(''); admin_panel(); return; }
        if (strpos($U['step'], 'adm:') === 0) {
            if ($text === '/cancel' || match_btn($text, ['back'])) { set_step(''); send($CHAT, '❌ Bekor qilindi', main_kb()); admin_panel(); return; }
            admin_step($m);
            return;
        }
    }

    if (!gate()) return;

    if ($text === '/qollanma') { send($CHAT, t('guide')); return; }
    if ($text === '/muallif' || $text === '/dev') { send($CHAT, '👨‍💻 Bot dasturchisi: ' . BOT_AUTHOR); return; }
    if (match_btn($text, ['back', 'back2'])) { main_menu(); return; }

    switch ($U['step']) {
        case 'order_qty':   step_order_qty($text); return;
        case 'order_link':  step_order_link($text); return;
        case 'dep_amount':  step_dep_amount($text); return;
        case 'dep_receipt': step_dep_receipt($m); return;
        case 'sub_act':     step_sub_activation($text); return;
    }

    switch (match_btn($text, ['m_number', 'm_services', 'm_subs', 'm_orders', 'm_cabinet', 'm_earn', 'm_deposit', 'm_support', 'm_info'])) {
        case 'm_number':   numbers_intro(); break;
        case 'm_services': set_step(''); show_section(0); break;
        case 'm_subs':     set_step(''); sub_services(); break;
        case 'm_orders':   show_orders(); break;
        case 'm_cabinet':  show_cabinet(); break;
        case 'm_earn':     show_earn(); break;
        case 'm_deposit':  show_deposit(); break;
        case 'm_support':  show_support(); break;
        case 'm_info':     show_info(); break;
        default:           main_menu();
    }
}

function handle_callback(array $c): void
{
    global $U, $CHAT, $LANG;
    $d = $c['data'] ?? '';

    if (strpos($d, 'lang:') === 0) {
        $l = substr($d, 5);
        if (!in_array($l, ['uz', 'ru', 'en'], true)) return;
        q('UPDATE users SET lang = ? WHERE tg_id = ?', [$l, $CHAT]);
        $U['lang'] = $LANG = $l;
        answer();
        del_cb_msg();
        $GLOBALS['CBQ'] = null;
        if (gate()) main_menu();
        return;
    }
    if ($d === 'chk') {
        $chs = channel_states();
        if (missing_channels($chs)) {
            answer(strip_tags(t('not_subscribed')), true);
            show_sub($chs);
            return;
        }
        // Bot orqali obuna bo'lganlar statistikasi
        if ($U['step'] === 'sub') {
            $miss = array_map('intval', step_data()['miss'] ?? []);
            if ($miss) q('UPDATE channels SET joined_count = joined_count + 1 WHERE id IN (' . implode(',', $miss) . ')');
            set_step('');
        }
        answer();
        del_cb_msg();
        $GLOBALS['CBQ'] = null;
        if (gate()) main_menu();
        return;
    }

    if (strpos($d, 'a:') === 0) {
        if (is_admin()) admin_callback($d);
        return;
    }

    if (!gate(true)) return;

    $p = explode(':', $d);
    $id = (int)($p[1] ?? 0);
    switch ($p[0]) {
        case 'menu':  del_cb_msg(); break;
        case 'sec':   show_section($id); break;
        case 'svc':   show_service($id); break;
        case 'buy':   start_order($id); break;
        case 'ocf':   confirm_order(); break;
        case 'occ':   set_step(''); del_cb_msg(); main_menu(); break;
        case 'ordr':  show_orders(true); break;
        case 'dep':   show_deposit(); break;
        case 'pm':    choose_method($id); break;
        case 'earn':  show_earn(); break;
        case 'chlang': show_lang(); break;
        case 'faq':   send($CHAT, t('faq')); break;
        case 'lnk':
            $l = row('SELECT * FROM links WHERE id = ?', [$id]);
            if ($l) send($CHAT, (string)$l['body']);
            break;
        case 'num':   show_servers(); break;
        case 'nums':  show_products($id); break;
        case 'nump':  show_product($id); break;
        case 'numb':  buy_number($id); break;
        case 'mynum': my_numbers(); break;
        case 'sub':   sub_services((int)($p[1] ?? 0)); break;
        case 'subs':  sub_products((string)($p[1] ?? ''), (int)($p[2] ?? 0)); break;
        case 'subp':  sub_product($id); break;
        case 'subna': answer('Mavjud emas hozircha', true); break;
        case 'subq':  sub_quote($id); break;
        case 'subc':  sub_confirm(); break;
        case 'subo':  sub_order_view($id); break;
        case 'subd':  sub_delivery_view($id); break;
        case 'suba':  sub_activation_prompt($id); break;
        case 'subx':  sub_cancel_view($id); break;
        case 'submy': sub_my_orders(); break;
    }
}

// ---------------- Xizmatlar ----------------
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function show_section(int $id): void
{
    $sec = $id ? row('SELECT id, parent_id FROM sections WHERE id = ? AND active = 1', [$id]) : null;
    if ($id && !$sec) { answer(strip_tags(t('no_items')), true); return; }
    $btns = [];
    foreach (rows('SELECT * FROM sections WHERE parent_id = ? AND active = 1 ORDER BY sort, id', [$id]) as $s) $btns[] = rb($s, 'sec:' . $s['id']);
    $rows = grid($btns, 2);
    $services = rows('SELECT * FROM services WHERE section_id = ? AND active = 1 ORDER BY sort, id', [$id]);
    foreach ($services as $s) $rows[] = [rb($s, 'svc:' . $s['id'], $s['name'] . ' - ' . fmt($s['price']))];
    if ($id) $rows[] = [ikb('back', 'sec:' . (int)$sec['parent_id'])];
    if ($services) $text = t('choose_service');
    elseif ($btns) $text = $id ? t('choose_section2') : t('choose_section');
    else $text = t('empty_section');
    show($text, inline($rows));
}

function show_service(int $id): void
{
    $s = row('SELECT * FROM services WHERE id = ? AND active = 1', [$id]);
    if (!$s) { answer(strip_tags(t('no_items')), true); return; }
    $na = t('not_available');
    show(t('service_info', [
        'name' => h($s['name']), 'id' => $s['id'], 'price' => fmt($s['price']),
        'refill' => $s['refill'] !== '' ? h($s['refill']) : $na,
        'cancel' => $s['cancel_txt'] !== '' ? h($s['cancel_txt']) : $na,
        'time' => $s['avg_time'] !== '' ? h($s['avg_time']) : '—',
        'desc' => trim((string)$s['description']) !== '' ? (string)$s['description'] : '—', 'min' => $s['min'], 'max' => $s['max'],
    ]), inline([[ikb('order', 'buy:' . $s['id'])], [ikb('back', 'sec:' . $s['section_id'])]]));
}

function start_order(int $id): void
{
    global $CHAT;
    $s = row('SELECT * FROM services WHERE id = ? AND active = 1', [$id]);
    if (!$s) return;
    del_cb_msg();
    set_step('order_qty', ['sid' => $id]);
    send($CHAT, t('enter_qty', ['min' => $s['min'], 'max' => $s['max']]), back_kb());
}

function step_order_qty(string $text): void
{
    global $CHAT;
    $d = step_data();
    $s = row('SELECT * FROM services WHERE id = ?', [$d['sid'] ?? 0]);
    if (!$s) { main_menu(); return; }
    $qty = (int)preg_replace('~\D~', '', $text);
    if (!preg_match('~^\s*\d[\d\s]*$~', $text) || $qty < $s['min'] || $qty > $s['max']) {
        send($CHAT, t('bad_qty', ['min' => $s['min'], 'max' => $s['max']]));
        return;
    }
    $d['qty'] = $qty;
    set_step('order_link', $d);
    send($CHAT, t('enter_link'), back_kb());
}

function step_order_link(string $text): void
{
    global $CHAT, $U;
    $d = step_data();
    $s = row('SELECT * FROM services WHERE id = ?', [$d['sid'] ?? 0]);
    if (!$s) { main_menu(); return; }
    $link = trim($text);
    if (!preg_match('~^(https?://\S+|@[A-Za-z0-9_]{4,})$~', $link)) { send($CHAT, t('bad_link')); return; }
    $price = round((float)$s['price'] * $d['qty'] / 1000, 2);
    $d['link'] = $link;
    $d['price'] = $price;
    set_step('order_confirm', $d);
    send($CHAT, t('order_confirm', [
        'name' => h($s['name']), 'qty' => $d['qty'], 'link' => h($link), 'price' => fmt($price), 'balance' => fmt($U['balance']),
    ]), inline([[ikb('confirm', 'ocf'), ikb('cancel', 'occ')]]));
}

// Buyurtmani provayderga yuboradi. Muvaffaqiyatli bo'lsa provayder buyurtma ID sini qaytaradi.
function place_provider_order(array $s, string $link, int $qty, ?string &$err = null): ?string
{
    $prov = provider((int)$s['api_id']);
    if (!$prov || !$prov['active']) { $err = 'Provayder topilmadi yoki o‘chirilgan'; return null; }
    $r = smm($prov, ['action' => 'add', 'service' => $s['provider_id'], 'link' => $link, 'quantity' => $qty]);
    if (!$r || empty($r['order'])) { $err = json_encode($r, JSON_UNESCAPED_UNICODE); return null; }
    return (string)$r['order'];
}

function confirm_order(): void
{
    global $U, $CHAT;
    if ($U['step'] !== 'order_confirm') { del_cb_msg(); return; }
    $d = step_data();
    $s = row('SELECT * FROM services WHERE id = ?', [$d['sid'] ?? 0]);
    if (!$s) { main_menu(); return; }
    $price = (float)$d['price'];
    if (!take_balance($CHAT, $price)) {
        reload_user();
        answer(strip_tags(t('no_balance', ['price' => fmt($price), 'balance' => fmt($U['balance'])])), true);
        return;
    }
    set_step('');
    $po = '';
    $isApi = $s['api_id'] && $s['provider_id'] !== '';
    if ($isApi) {
        $po = place_provider_order($s, $d['link'], (int)$d['qty'], $err);
        if ($po === null) {
            add_balance($CHAT, $price);
            del_cb_msg();
            send($CHAT, t('order_fail'), main_kb());
            notify_admins("⚠️ <b>API xato</b> (xizmat #{$s['id']} " . h($s['name']) . "):\n<code>" . h(mb_substr((string)$err, 0, 800)) . '</code>');
            return;
        }
    }
    q('INSERT INTO orders (user_id, service_id, service_name, api_id, provider_order, link, quantity, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$CHAT, $s['id'], $s['name'], $isApi ? (int)$s['api_id'] : 0, $po, $d['link'], $d['qty'], $price, 'Pending']);
    $oid = db()->lastInsertId();
    del_cb_msg();
    send($CHAT, t('order_ok', ['id' => $oid, 'price' => fmt($price)]), main_kb());
    if (!$isApi) {
        notify_admins("🆕 <b>Qo‘lda bajariladigan buyurtma #$oid</b>\n📦 " . h($s['name']) . "\n🔢 {$d['qty']}\n🔗 " . h($d['link']) . "\n👤 <code>$CHAT</code>",
            inline([[ib('📦 Ochish', "a:ord:$oid", 'primary')]]));
    }
}

function show_orders(bool $refresh = false): void
{
    global $CHAT;
    $orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$CHAT]);
    if (!$orders) { show(t('orders_empty')); return; }
    if ($refresh) {
        sync_orders($orders);
        $orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 10', [$CHAT]);
        answer('✅');
    }
    $txt = t('orders_head') . "\n";
    foreach ($orders as $o) {
        $txt .= "\n🆔 <b>#{$o['id']}</b> | " . h($o['service_name']) . "\n🔗 " . h($o['link'])
            . "\n🔢 {$o['quantity']} ta | 💰 " . fmt($o['price']) . "\n📊 " . status_label($o['status']) . "\n";
    }
    show($txt, inline([[ikb('refresh', 'ordr')]]));
}

// ---------------- Kabinet / pul ----------------
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function show_cabinet(): void
{
    global $U;
    show(t('cabinet', ['uid' => $U['uid'], 'balance' => fmt($U['balance']), 'deposited' => fmt($U['deposited']), 'refs' => $U['ref_count']]),
        inline([[ikb('m_deposit', 'dep'), ikb('m_earn', 'earn')], [ikb('lang_change', 'chlang')]]));
}

function show_earn(): void
{
    global $U, $CBQ, $CHAT;
    $link = 'https://t.me/' . bot_username() . '?start=cS' . $U['uid'];
    $text = t('earn', ['link' => h($link), 'bonus' => fmt(setting('ref_bonus')), 'uid' => $U['uid'], 'refs' => $U['ref_count']]);
    $mk = inline([[kb('copy_ref', ['copy_text' => ['text' => $link]])]]);
    if ($CBQ) send($CHAT, $text, $mk); else show($text, $mk);
}

function show_deposit(): void
{
    global $CBQ, $CHAT;
    $rows = [];
    foreach (rows('SELECT * FROM pay_methods WHERE active = 1 ORDER BY sort, id') as $p) $rows[] = [rb($p, 'pm:' . $p['id'])];
    if (setting('admin_url')) $rows[] = [kb('admin_contact', ['url' => setting('admin_url')])];
    if ($CBQ) send($CHAT, t('choose_pay'), inline($rows)); else show(t('choose_pay'), inline($rows));
}

function choose_method(int $id): void
{
    global $CHAT;
    if (!row('SELECT id FROM pay_methods WHERE id = ? AND active = 1', [$id])) return;
    del_cb_msg();
    set_step('dep_amount', ['pm' => $id]);
    send($CHAT, t('enter_amount', ['min' => fmt(setting('min_deposit'))]), back_kb());
}

function step_dep_amount(string $text): void
{
    global $CHAT;
    $d = step_data();
    $p = row('SELECT * FROM pay_methods WHERE id = ?', [$d['pm'] ?? 0]);
    if (!$p) { main_menu(); return; }
    $amount = (int)preg_replace('~\D~', '', $text);
    $min = (float)setting('min_deposit');
    if (!preg_match('~^\s*\d[\d\s]*$~', $text) || $amount < $min || $amount > (float)setting('max_deposit')) {
        send($CHAT, t('bad_amount', ['min' => fmt($min)]));
        return;
    }
    if ($p['type'] === 'stars') {
        $stars = (int)ceil($amount / max(1, (float)$p['rate']));
        set_step('');
        send($CHAT, t('main_menu'), main_kb());
        tg('sendInvoice', [
            'chat_id' => $CHAT, 'title' => strip_tags(t('stars_title')),
            'description' => strip_tags(t('stars_desc', ['amount' => fmt($amount), 'stars' => $stars])),
            'payload' => "dep:$CHAT:$amount", 'currency' => 'XTR',
            'prices' => [['label' => fmt($amount), 'amount' => $stars]],
        ]);
        return;
    }
    $d['amount'] = $amount;
    set_step('dep_receipt', $d);
    send($CHAT, t('pay_info', ['amount' => fmt($amount), 'info' => (string)$p['info']]), back_kb());
}

function step_dep_receipt(array $m): void
{
    global $CHAT, $U;
    if (empty($m['photo'])) { send($CHAT, t('send_photo')); return; }
    $d = step_data();
    $p = row('SELECT * FROM pay_methods WHERE id = ?', [$d['pm'] ?? 0]);
    q('INSERT INTO payments (user_id, method, amount) VALUES (?, ?, ?)', [$CHAT, $p['name'] ?? '', $d['amount']]);
    $pid = db()->lastInsertId();
    $photo = end($m['photo'])['file_id'];
    $cap = "💳 <b>Yangi to‘lov #$pid</b>\n\n👤 " . h($U['name']) . ($U['username'] ? ' @' . h($U['username']) : '')
        . "\n🆔 <code>$CHAT</code> | Kabinet: <code>{$U['uid']}</code>\n🏦 " . h($p['name'] ?? '') . "\n💰 <b>" . fmt($d['amount']) . ' so‘m</b>';
    foreach (admin_ids() as $a) {
        tg('sendPhoto', ['chat_id' => $a, 'photo' => $photo, 'caption' => $cap, 'parse_mode' => 'HTML',
            'reply_markup' => inline([[ib('Tasdiqlash', "a:pok:$pid", 'success', '', '✅'), ib('Rad etish', "a:pno:$pid", 'danger', '', '❌')]])]);
    }
    set_step('');
    send($CHAT, t('receipt_sent'), main_kb());
}

// ---------------- Support / ma'lumotnoma ----------------
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function link_buttons(string $place): array
{
    $btns = [];
    foreach (rows('SELECT * FROM links WHERE place = ? ORDER BY sort, id', [$place]) as $l) {
        $btns[] = $l['url'] !== '' ? rub($l, $l['url']) : rb($l, 'lnk:' . $l['id']);
    }
    return grid($btns, 2);
}
function show_support(): void { show(t('support'), inline(array_merge([[ikb('faq', 'faq')]], link_buttons('support')))); }
function show_info(): void
{
    $rows = link_buttons('info');
    show(t('info'), $rows ? inline($rows) : null);
}

// ---------------- Nomer olish ----------------
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
function numbers_intro(): void
{
    set_step('');
    show(t('number_rules'), inline([[ikb('understood', 'num')], [ikb('back2', 'menu')]]));
}
function show_servers(): void
{
    $rows = [];
    $btns = [];
    foreach (rows('SELECT * FROM num_servers WHERE active = 1 ORDER BY sort, id') as $s) $btns[] = rb($s, 'nums:' . $s['id']);
    $rows = grid($btns, 2);
    $rows[] = [ikb('my_numbers', 'mynum')];
    $rows[] = [ikb('back2', 'menu')];
    show(t('choose_server'), inline($rows));
}
function show_products(int $sid): void
{
    $rows = [];
    $list = rows('SELECT p.*, (SELECT COUNT(*) FROM num_stock s WHERE s.product_id = p.id AND s.sold_to IS NULL) AS stock
                  FROM num_products p WHERE p.server_id = ? AND p.active = 1 ORDER BY p.sort, p.id', [$sid]);
    foreach ($list as $p) $rows[] = [rb($p, 'nump:' . $p['id'], $p['name'] . ' - ' . fmt($p['price']) . ' (' . $p['stock'] . ')')];
    $rows[] = [ikb('back2', 'num')];
    show($list ? t('choose_product') : t('no_items'), inline($rows));
}
function show_product(int $pid): void
{
    global $U;
    $p = row('SELECT * FROM num_products WHERE id = ? AND active = 1', [$pid]);
    if (!$p) return;
    $stock = (int)val('SELECT COUNT(*) FROM num_stock WHERE product_id = ? AND sold_to IS NULL', [$pid]);
    show(t('number_confirm', ['name' => h($p['name']), 'price' => fmt($p['price']), 'stock' => $stock, 'balance' => fmt($U['balance'])]),
        inline([[ikb('buy_number', 'numb:' . $pid)], [ikb('back2', 'nums:' . $p['server_id'])]]));
}
function buy_number(int $pid): void
{
    global $CHAT, $U;
    $p = row('SELECT * FROM num_products WHERE id = ? AND active = 1', [$pid]);
    if (!$p) return;
    $price = (float)$p['price'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $item = row('SELECT * FROM num_stock WHERE product_id = ? AND sold_to IS NULL LIMIT 1 FOR UPDATE', [$pid]);
        if (!$item) { $pdo->rollBack(); answer(strip_tags(t('out_of_stock')), true); return; }
        if (!take_balance($CHAT, $price)) {
            $pdo->rollBack();
            answer(strip_tags(t('no_balance', ['price' => fmt($price), 'balance' => fmt($U['balance'])])), true);
            return;
        }
        q('UPDATE num_stock SET sold_to = ?, price = ?, sold_at = NOW() WHERE id = ?', [$CHAT, $price, $item['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    show(t('number_bought', ['name' => h($p['name']), 'content' => h($item['content'])]), inline([[ikb('my_numbers', 'mynum')]]));
    notify_admins("📱 Raqam sotildi: " . h($p['name']) . " — " . fmt($price) . " so‘m\n👤 <code>$CHAT</code>");
}
function my_numbers(): void
{
    global $CHAT;
    $list = rows('SELECT s.*, p.name FROM num_stock s LEFT JOIN num_products p ON p.id = s.product_id WHERE s.sold_to = ? ORDER BY s.sold_at DESC LIMIT 10', [$CHAT]);
    if (!$list) { show(t('my_numbers_empty'), inline([[ikb('back2', 'num')]])); return; }
    $txt = t('my_numbers_head') . "\n";
    foreach ($list as $i) $txt .= "\n📱 <b>" . h($i['name']) . "</b> — " . h($i['sold_at']) . "\n<code>" . h($i['content']) . "</code>\n";
    show($txt, inline([[ikb('back2', 'num')]]));
}

// ---------------- Arzon obunalar (Savdolar API v1) ----------------
function sub_api_err(array $res): string
{
    $e = $res['error'] ?? [];
    $title = h((string)($e['title'] ?? 'Xatolik'));
    $desc = h((string)($e['description'] ?? 'So‘rovni bajarib bo‘lmadi.'));
    return "❌ <b>$title</b>\n\n$desc";
}

function sub_services(int $page = 0): void
{
    if (setting('savdolar_active') !== '1') {
        show("🛠 <b>Arzon obunalar</b> bo‘limi vaqtincha texnik tanaffusda.", inline([[ib('Mening obunalarim', 'submy', 'primary', '', '📦')]]));
        return;
    }
    $res = savdolar_req('GET', '/services');
    if (!$res['ok'] || !is_array($res['data'])) {
        show(sub_api_err($res), inline([[ib('Mening obunalarim', 'submy', 'primary', '', '📦')]]));
        return;
    }
    $btns = [];
    $hidden = array_flip(savdolar_hidden_services());
    foreach ($res['data'] as $s) {
        $sid = (string)($s['id'] ?? '');
        if (isset($hidden[$sid])) continue;
        $title = (string)($s['title'] ?? $sid);
        $avail = !empty($s['available']);
        $minP = isset($s['min_price']['amount']) ? fmt(savdolar_resale_price((int)$s['min_price']['amount'])) . ' so‘m' : '';
        $label = ($avail ? '💎 ' : '🚫 ') . $title . ($minP ? " ($minP+)" : '');
        $btns[] = ib($label, 'subs:' . $sid . ':0', $avail ? 'primary' : '');
    }
    $per = 14;
    $totalPages = max(1, (int)ceil(count($btns) / $per));
    $page = max(0, min($page, $totalPages - 1));
    $rows = grid(array_slice($btns, $page * $per, $per), 2);
    if ($totalPages > 1) {
        $nav = [];
        if ($page > 0) $nav[] = ib('◀️', 'sub:' . ($page - 1));
        $nav[] = ib(($page + 1) . '/' . $totalPages, 'a:noop');
        if ($page + 1 < $totalPages) $nav[] = ib('▶️', 'sub:' . ($page + 1));
        $rows[] = $nav;
    }
    $rows[] = [ib('Mening obunalarim', 'submy', 'success', '', '📦')];
    show("💎 <b>Arzon obunalar</b>\n\nKerakli xizmat turini tanlang:", inline($rows));
}

function sub_products(string $serviceId, int $cursor = 0): void
{
    $q = '/products?service_id=' . rawurlencode($serviceId) . '&limit=30' . ($cursor > 0 ? '&cursor=' . $cursor : '');
    $res = savdolar_req('GET', $q);
    if (!$res['ok'] || !is_array($res['data'])) {
        answer(strip_tags(sub_api_err($res)), true);
        return;
    }
    $rows = [];
    foreach ($res['data'] as $p) {
        $pid = (int)($p['id'] ?? 0);
        $avail = !empty($p['available']) && empty($p['catalogue_stale']);
        $price = savdolar_resale_price((int)($p['price']['amount'] ?? 0));
        $label = mb_substr((string)($p['title'] ?? ''), 0, 38) . ' — ' . fmt($price) . ' so‘m';
        $rows[] = [ib($label, $avail ? 'subp:' . $pid : 'subna', $avail ? 'primary' : 'danger')];
    }
    $next = $res['meta']['next_cursor'] ?? null;
    if ($next !== null) $rows[] = [ib('Keyingi sahifa ▶️', 'subs:' . $serviceId . ':' . (int)$next)];
    $rows[] = [bk('sub')];
    show("💎 <b>Tariflar ro‘yxati</b>", inline($rows));
}

function sub_product(int $pid): void
{
    $res = savdolar_req('GET', '/products/' . $pid);
    if (!$res['ok'] || !is_array($res['data'])) {
        answer(strip_tags(sub_api_err($res)), true);
        return;
    }
    $p = $res['data'];
    $avail = !empty($p['available']) && empty($p['catalogue_stale']);
    $price = savdolar_resale_price((int)($p['price']['amount'] ?? 0));
    $txt = "💎 <b>" . h((string)($p['title'] ?? '')) . "</b>"
        . "\n\n💵 <b>Narxi:</b> " . fmt($price) . " so‘m"
        . "\n📦 <b>Yetkazish turi:</b> " . savdolar_delivery_label((string)($p['delivery_type'] ?? ''))
        . "\n🛡 <b>Kafolat:</b> " . savdolar_warranty_label((string)($p['warranty'] ?? 'none'));
    if (!empty($p['description'])) $txt .= "\n\n📄 <b>Tavsif:</b>\n" . h((string)$p['description']);
    if (!empty($p['delivery_description'])) $txt .= "\n\n📬 <b>Yetkazish haqida:</b>\n" . h((string)$p['delivery_description']);
    if (!empty($p['guide'])) $txt .= "\n\n📖 <b>Qo‘llanma:</b>\n" . h((string)$p['guide']);
    if (!$avail) $txt .= "\n\n⚠️ <i>Bu tarif hozirda mavjud emas.</i>";

    $rows = [];
    if ($avail) $rows[] = [ib('✅ Sotib olish', 'subq:' . $pid, 'success')];
    $rows[] = [bk('subs:' . (string)($p['service_id'] ?? '') . ':0')];
    show($txt, inline($rows));
}

function sub_quote(int $pid): void
{
    global $U;
    if (setting('savdolar_active') !== '1') { answer('Bo‘lim vaqtincha yopiq', true); return; }
    $pRes = savdolar_req('GET', '/products/' . $pid);
    if (!$pRes['ok'] || !is_array($pRes['data'])) { answer(strip_tags(sub_api_err($pRes)), true); return; }
    $p = $pRes['data'];
    if (empty($p['available']) || !empty($p['catalogue_stale'])) {
        answer('❗️ Bu tarif hozirda mavjud emas', true);
        return;
    }
    $qRes = savdolar_req('POST', '/quotes', ['product_id' => $pid, 'quantity' => 1]);
    if (!$qRes['ok'] || !is_array($qRes['data'])) {
        answer(strip_tags(sub_api_err($qRes)), true);
        return;
    }
    $q = $qRes['data'];
    $apiPrice = (int)($q['price']['amount'] ?? 0);
    $resalePrice = savdolar_resale_price($apiPrice);

    set_step('sub_confirm', [
        'product' => [
            'id' => (int)$p['id'],
            'title' => (string)($p['title'] ?? ''),
            'delivery_type' => (string)($p['delivery_type'] ?? ''),
            'warranty' => (string)($p['warranty'] ?? 'none'),
        ],
        'quote' => [
            'id' => (string)$q['id'],
            'price' => ['amount' => $apiPrice, 'currency' => 'UZS'],
            'expires_at' => (int)($q['expires_at'] ?? 0),
        ],
    ]);

    $txt = "📝 <b>Xaridni tasdiqlash</b>\n\n"
        . "💎 <b>Tarif:</b> " . h((string)($p['title'] ?? '')) . "\n"
        . "💵 <b>Narxi:</b> <b>" . fmt($resalePrice) . " so‘m</b>\n"
        . "💳 <b>Balansingiz:</b> " . fmt($U['balance']) . " so‘m\n"
        . "🛡 <b>Kafolat:</b> " . savdolar_warranty_label((string)($p['warranty'] ?? 'none')) . "\n"
        . "📦 <b>Yetkazish:</b> " . savdolar_delivery_label((string)($p['delivery_type'] ?? '')) . "\n\n"
        . "⏳ <i>Narx taklifi 5 daqiqa amal qiladi.</i>";
    show($txt, inline([
        [ikb('confirm', 'subc'), ikb('cancel', 'occ')],
    ]));
}

function sub_confirm(): void
{
    global $U, $CHAT;
    if ($U['step'] !== 'sub_confirm') { del_cb_msg(); return; }
    $d = step_data();
    $product = $d['product'] ?? null;
    $quote = $d['quote'] ?? null;
    set_step('');
    if (!$product || !$quote) { main_menu(); return; }

    $res = savdolar_create_and_submit($CHAT, $product, $quote);
    if (($res['code'] ?? '') === 'LOCAL_INSUFFICIENT_BALANCE') {
        reload_user();
        answer(strip_tags(t('no_balance', ['price' => fmt($res['accepted_price'] ?? 0), 'balance' => fmt($U['balance'])])), true);
        return;
    }

    if (!empty($res['order'])) {
        sub_order_render($res['order'], !empty($res['uncertain']) ? "\n\n⏳ <i>So‘rov natijasi tekshirilmoqda. Yangi xarid qilmang — «Yangilash» tugmasini bosing.</i>" : '');
        return;
    }

    del_cb_msg();
    send($CHAT, sub_api_err($res) . "\n\n💰 Mablag‘ yechilgan bo‘lsa balansingizga qaytarildi.", main_kb());
}

function sub_order_render(array $ord, string $extra = ''): void
{
    $txt = "💎 <b>Obuna buyurtmasi</b>\n\n"
        . "📦 <b>Tarif:</b> " . h((string)$ord['product_title']) . "\n"
        . "🆔 <b>Buyurtma:</b> <code>" . h((string)$ord['merchant_order_id']) . "</code>\n"
        . "💵 <b>Narxi:</b> " . fmt((int)$ord['accepted_price_uzs']) . " so‘m\n"
        . "📊 <b>Holati:</b> " . savdolar_status_label((string)$ord['status']);
    if (!empty($ord['last_error']) && in_array($ord['status'], ['failed', 'cancelled'], true)) {
        $txt .= "\nℹ️ <i>" . h((string)$ord['last_error']) . "</i>";
    }
    if (!empty($ord['user_refunded'])) {
        $txt .= "\n💰 <i>Mablag‘ balansingizga qaytarilgan.</i>";
    }
    $txt .= $extra;

    $rows = [];
    if ($ord['status'] === 'completed') {
        $rows[] = [ib('📦 Mahsulotni olish', 'subd:' . $ord['id'], 'success')];
    } elseif ($ord['status'] === 'activation_required' && empty($ord['activation_sent'])) {
        $rows[] = [ib('🔑 Aktivatsiya ma’lumotini yuborish', 'suba:' . $ord['id'], 'primary')];
    } elseif ($ord['status'] === 'queued') {
        $rows[] = [ib('❌ Bekor qilish', 'subx:' . $ord['id'], 'danger')];
    }
    if (!in_array($ord['status'], ['completed', 'failed', 'cancelled'], true)) {
        $rows[] = [ib('🔄 Holatni yangilash', 'subo:' . $ord['id'], 'primary')];
    }
    $rows[] = [bk('submy')];
    show($txt, inline($rows));
}

function sub_order_view(int $localId): void
{
    global $CHAT;
    $ord = row('SELECT * FROM savdolar_orders WHERE id = ? AND user_id = ?', [$localId, $CHAT]);
    if (!$ord) { answer('Buyurtma topilmadi', true); return; }
    $res = savdolar_recover_order($localId);
    $ord = $res['order'] ?? $ord;
    sub_order_render($ord);
}

function sub_delivery_view(int $localId): void
{
    global $CHAT;
    $res = savdolar_fetch_delivery($localId, $CHAT);
    if (!$res['ok']) {
        answer(strip_tags(sub_api_err($res)), true);
        return;
    }
    $del = $res['delivery'];
    $ord = $res['order'];
    $txt = "📦 <b>Buyurtma ma’lumotlari</b>\n\n"
        . "💎 <b>Tarif:</b> " . h((string)$ord['product_title']) . "\n"
        . "🆔 <b>Buyurtma:</b> <code>" . h((string)$ord['merchant_order_id']) . "</code>\n";
    if (!empty($del['text'])) {
        $txt .= "\n📄 <b>Ma’lumot:</b>\n<pre>" . h((string)$del['text']) . "</pre>";
    }
    if (!empty($del['links']) && is_array($del['links'])) {
        $txt .= "\n🔗 <b>Havolalar:</b>";
        foreach ($del['links'] as $lnk) {
            if (is_string($lnk) && $lnk !== '') $txt .= "\n• " . h($lnk);
            elseif (is_array($lnk)) $txt .= "\n• " . h(json_encode($lnk, JSON_UNESCAPED_UNICODE));
        }
    }
    if (empty($del['text']) && empty($del['links'])) {
        $txt .= !empty($del['activation_completed'])
            ? "\n✅ <i>Akkauntingizga aktivatsiya muvaffaqiyatli bajarildi.</i>"
            : "\n✅ <i>Buyurtma yakunlandi.</i>";
    }
    show($txt, inline([[bk('subo:' . $localId)]]));
}

function sub_activation_prompt(int $localId): void
{
    global $CHAT;
    $ord = row('SELECT * FROM savdolar_orders WHERE id = ? AND user_id = ?', [$localId, $CHAT]);
    if (!$ord || $ord['status'] !== 'activation_required' || !empty($ord['activation_sent'])) {
        answer('Aktivatsiya talab qilinmayapti', true);
        return;
    }
    del_cb_msg();
    set_step('sub_act', ['local_id' => $localId]);
    send($CHAT, "🔑 <b>Aktivatsiya ma’lumotini yuboring</b> (tarif shartida ko‘rsatilgan email / username / havola):\n\n<i>⚠️ Asosiy Telegram parolingizni hech qachon yubormang!</i>", back_kb());
}

function step_sub_activation(string $text): void
{
    global $CHAT;
    $d = step_data();
    $localId = (int)($d['local_id'] ?? 0);
    $ident = trim($text);
    if ($ident === '' || mb_strlen($ident) > 250) {
        send($CHAT, '❗️ To‘g‘ri ma’lumot yuboring');
        return;
    }
    set_step('');
    $res = savdolar_send_activation($localId, $CHAT, $ident);
    if (!empty($res['ok']) && !empty($res['order'])) {
        send($CHAT, "✅ Aktivatsiya ma’lumoti yuborildi!", main_kb());
        sub_order_render($res['order']);
        return;
    }
    send($CHAT, sub_api_err($res), main_kb());
}

function sub_cancel_view(int $localId): void
{
    global $CHAT;
    $res = savdolar_cancel_order($localId, $CHAT);
    if (!empty($res['ok']) && !empty($res['order'])) {
        answer('✅ Buyurtma bekor qilindi');
        sub_order_render($res['order']);
        return;
    }
    answer(strip_tags(sub_api_err($res)), true);
}

function sub_my_orders(): void
{
    global $CHAT;
    savdolar_ensure_table();
    $list = rows('SELECT * FROM savdolar_orders WHERE user_id = ? ORDER BY id DESC LIMIT 15', [$CHAT]);
    if (!$list) {
        show("📦 <b>Mening obunalarim</b>\n\nHali buyurtmalar yo‘q.", inline([[bk('sub')]]));
        return;
    }
    $rows = [];
    foreach ($list as $o) {
        $rows[] = [ib(mb_substr((string)$o['product_title'], 0, 28) . ' — ' . strip_tags(savdolar_status_label((string)$o['status'])), 'subo:' . $o['id'])];
    }
    $rows[] = [bk('sub')];
    show("📦 <b>Mening obunalarim</b> (oxirgi 15 ta):", inline($rows));
}
// Muallif: @SardorbekJumayev | CheapSMM Bot

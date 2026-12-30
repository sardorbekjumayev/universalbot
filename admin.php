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
// =====================================================================
//                            ADMIN PANEL
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// =====================================================================

const STYLE_CODES = ['p' => 'primary', 's' => 'success', 'd' => 'danger', 'n' => ''];
const STYLE_NAMES = ['primary' => '🔵 Ko‘k', 'success' => '🟢 Yashil', 'danger' => '🔴 Qizil', '' => '⚪️ Oddiy'];

// Jadvallar tuzilmasi. Maydon turlari: text, int, num, html, bool, enum:a,b, secret, provider, readonly
function adm_schema(): array
{
    $sort = ['Tartib raqami', 'int'];
    $icon = ['Oddiy emoji', 'icon'];
    return [
        'sections' => ['title' => '🗂 Bo‘lim', 'parent' => 'parent_id', 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'sort' => $sort, 'active' => ['Faol', 'bool'],
        ]],
        'services' => ['title' => '📦 Xizmat', 'parent' => 'section_id', 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'price' => ['Narx (1000 ta)', 'num'], 'auto_price' => ['Narx avto (API)', 'bool'],
            'min' => ['Minimal', 'int'], 'max' => ['Maksimal', 'int'],
            'api_id' => ['API provayder', 'provider'], 'provider_id' => ['Provayderdagi xizmat ID', 'text'], 'api_rate' => ['API narxi (rate)', 'readonly'],
            'refill' => ['Qayta tiklash', 'text'], 'cancel_txt' => ['Bekor qilish', 'text'], 'avg_time' => ['O‘rtacha vaqt', 'text'],
            'description' => ['Ma’lumot', 'html'], 'sort' => $sort, 'active' => ['Faol', 'bool'],
        ]],
        'providers' => ['title' => '🔌 API provayder', 'parent' => null, 'styled' => false, 'fields' => [
            'name' => ['Nomi', 'text'], 'url' => ['API URL', 'text'], 'api_key' => ['API kalit', 'secret'],
            'usd_rate' => ['Valyuta kursi (UZS=1)', 'num'], 'markup' => ['Ustama %', 'num'], 'active' => ['Faol', 'bool'],
        ]],
        'pay_methods' => ['title' => '🏦 To‘lov tizimi', 'parent' => null, 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'type' => ['Turi', 'enum:manual,stars'],
            'info' => ['Rekvizit matni', 'html'], 'rate' => ['Stars kursi (1 ⭐️ = ? so‘m)', 'num'], 'sort' => $sort, 'active' => ['Faol', 'bool'],
        ]],
        'links' => ['title' => '🔗 Havola', 'parent' => 'place', 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'url' => ['URL (- = o‘chirish)', 'text'], 'body' => ['Matn (URL bo‘lmasa)', 'html'],
            'place' => ['Joyi', 'enum:support,info'], 'sort' => $sort,
        ]],
        'channels' => ['title' => '📣 Majburiy obuna', 'parent' => null, 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'url' => ['Havola', 'text'], 'chat_id' => ['Chat ID / @username', 'text'],
            'check_sub' => ['Obunani tekshirish', 'bool'], 'active' => ['Faol', 'bool'], 'joined_count' => ['Bot orqali qo‘shilgan', 'readonly'], 'sort' => $sort,
        ]],
        'num_servers' => ['title' => '🌐 Server', 'parent' => null, 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'sort' => $sort, 'active' => ['Faol', 'bool'],
        ]],
        'num_products' => ['title' => '📱 Raqam turi', 'parent' => 'server_id', 'styled' => true, 'fields' => [
            'name' => ['Nomi', 'text'], 'icon' => $icon, 'price' => ['Narx (so‘m)', 'num'], 'sort' => $sort, 'active' => ['Faol', 'bool'],
        ]],
    ];
}
function adm_back(string $table, array $r): string
{
    switch ($table) {
        case 'sections': return 'a:sec:' . $r['parent_id'];
        case 'services': return 'a:sec:' . $r['section_id'];
        case 'providers': return 'a:pv';
        case 'pay_methods': return 'a:pms';
        case 'links': return 'a:links';
        case 'channels': return 'a:chs';
        case 'num_servers': return 'a:ns';
        case 'num_products': return 'a:np:' . $r['server_id'];
    }
    return 'a:home';
}
function bk(string $cb): array { return ib('Orqaga', $cb, 'danger', '', '⬅️'); }
function onoff(string $k): string { return setting($k) === '1' ? '✅' : '❌'; }
function prompt(string $text): void
{
    global $CHAT;
    send($CHAT, $text . "\n\n<i>Bekor qilish: /cancel</i>", reply([[kb('back')]]));
}
function done(string $text = '✅ Saqlandi'): void
{
    global $CHAT, $CBQ;
    set_step('');
    $CBQ = null;
    send($CHAT, $text, main_kb());
}

// =====================================================================
//                            BOSH SAHIFA
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// =====================================================================
function admin_panel(): void
{
    $users = (int)val('SELECT COUNT(*) FROM users');
    $pending = (int)val("SELECT COUNT(*) FROM payments WHERE status = 'pending'");
    $manual = (int)val("SELECT COUNT(*) FROM orders WHERE api_id = 0 AND status IN ('Pending','In progress','Processing')");
    show("🛠 <b>Admin panel</b>\n\n👥 Foydalanuvchilar: <b>$users</b>\n⏳ Kutilayotgan to‘lovlar: <b>$pending</b>\n✋ Qo‘lda bajariladigan buyurtmalar: <b>$manual</b>"
        . "\n\n✨ Premium emoji: <b>" . (premium_on() ? 'yoqilgan' : 'o‘chirilgan (oddiy emoji)') . "</b>"
        . "\n🤖 Bot: <b>" . (setting('bot_active') === '1' ? 'faol' : 'texnik ishlar rejimida') . "</b>"
        . "\n\n👨‍💻 <i>Dasturchi: " . BOT_AUTHOR . " | v" . BOT_VERSION . "</i>", inline([
        [ib('Statistika', 'a:stat', 'primary', '', '📊'), ib('Xabar yuborish', 'a:bc', 'primary', '', '📢')],
        [ib('Tugmalar', 'a:btns', 'success', '', '🎨'), ib('Matnlar', 'a:texts', 'success', '', '📝')],
        [ib('Xizmatlar', 'a:sec:0', '', '', '🗂'), ib('Bo‘limlar', 'a:secm:0', '', '', '📂')],
        [ib('Arzon obunalar', 'a:savdolar', 'primary', '', '💎'), ib('API provayderlar', 'a:pv', '', '', '🔌')],
        [ib('Buyurtmalar', 'a:ords:0', '', '', '📦'), ib("To‘lovlar ($pending)", 'a:pays', '', '', '💳')],
        [ib('Majburiy obuna', 'a:chs', '', '', '📣'), ib('To‘lov tizimlari', 'a:pms', '', '', '🏦')],
        [ib('Raqamlar', 'a:ns', '', '', '📱'), ib('Havolalar', 'a:links', '', '', '🔗')],
        [ib('Foydalanuvchi', 'a:user', '', '', '👤'), ib('Sozlamalar', 'a:set', '', '', '⚙️')],
        [ib('Premium emoji: ' . onoff('premium_emoji'), 'a:tgs:premium_emoji:home', premium_on() ? 'success' : 'danger', '', '✨')],
        [ib('Bot faol: ' . onoff('bot_active'), 'a:tgs:bot_active:home', setting('bot_active') === '1' ? 'success' : 'danger', '', '🤖')],
    ]));
}

// Premium emoji: yoqishdan oldin haqiqatan ishlashini sinab ko'ramiz
function toggle_setting(string $k): bool
{
    global $CHAT;
    if (!isset(BOOL_SETTINGS[$k])) return false;
    $on = setting($k) !== '1';
    if ($k === 'premium_emoji' && $on) {
        $test = tg('sendMessage', [
            'chat_id' => $CHAT, 'parse_mode' => 'HTML',
            'text' => pe('5985596818912712352', '✅') . ' Premium emoji tekshiruvi',
            'reply_markup' => inline([[ib('Test', 'a:noop', 'success', '5985596818912712352', '✅')]]),
        ], true, false);
        if (!$test['ok']) {
            answer("❌ Yoqib bo‘lmadi: bot egasida Telegram Premium yo‘q (yoki bot Fragment'da qo‘shimcha username sotib olmagan). Oddiy emoji qoladi.\n\n" . ($test['description'] ?? ''), true);
            return false;
        }
        tg('deleteMessage', ['chat_id' => $CHAT, 'message_id' => $test['result']['message_id']]);
    }
    set_setting($k, $on ? '1' : '0');
    answer(BOOL_SETTINGS[$k] . ': ' . ($on ? '✅ yoqildi' : '❌ o‘chirildi'), $k === 'premium_emoji');
    return true;
}

function admin_callback(string $d): void
{
    global $CHAT, $CBQ;
    $p = explode(':', $d);
    $a = $p[1] ?? '';
    switch ($a) {
        case 'home': set_step(''); admin_panel(); return;
        case 'noop': answer('👁'); return;

        case 'tgs': // sozlamani yoqish/o'chirish
            toggle_setting($p[2]);
            $ret = $p[3] ?? 'home';
            if ($ret === 'set') admin_callback('a:set'); elseif ($ret === 'chs') admin_callback('a:chs'); elseif ($ret === 'sav') admin_savdolar(); else admin_panel();
            return;

        // ------------------ Statistika ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'stat':
            $s = row("SELECT COUNT(*) users, SUM(DATE(created_at) = CURDATE()) today, SUM(created_at > NOW() - INTERVAL 7 DAY) week,
                      SUM(balance) bal, SUM(deposited) dep, SUM(banned) ban FROM users");
            $o = row("SELECT COUNT(*) cnt, SUM(price) sum, SUM(DATE(created_at) = CURDATE()) today,
                      SUM(CASE WHEN DATE(created_at) = CURDATE() THEN price ELSE 0 END) tsum FROM orders WHERE status <> 'Canceled'");
            $pt = val("SELECT SUM(amount) FROM payments WHERE status = 'approved' AND DATE(created_at) = CURDATE()");
            $txt = "📊 <b>Statistika</b>\n\n👥 Jami: <b>{$s['users']}</b>\n🆕 Bugun: <b>" . (int)$s['today'] . "</b> | 7 kun: <b>" . (int)$s['week'] . "</b>\n🚫 Bloklangan: <b>" . (int)$s['ban'] . "</b>"
                . "\n\n📦 Buyurtmalar: <b>{$o['cnt']}</b> (bugun " . (int)$o['today'] . ")\n💵 Aylanma: <b>" . fmt($o['sum']) . "</b> (bugun " . fmt($o['tsum']) . ")"
                . "\n\n💰 Jami kiritilgan: <b>" . fmt($s['dep']) . "</b>\n📅 Bugun kiritilgan: <b>" . fmt($pt) . "</b>\n💳 Foydalanuvchilar balansi: <b>" . fmt($s['bal']) . "</b>";
            foreach (rows('SELECT * FROM providers WHERE active = 1') as $pv) {
                $b = smm($pv, ['action' => 'balance']);
                $txt .= "\n🔌 " . h($pv['name']) . ': <b>' . (isset($b['balance']) ? h($b['balance']) . ' ' . h($b['currency'] ?? '') : '—') . '</b>';
            }
            show($txt, inline([[ib('Yangilash', 'a:stat', 'primary', '', '🔄')], [bk('a:home')]]));
            return;

        // ------------------ Statik tugmalar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'btns':
            $btns = [];
            foreach (array_keys(BUTTONS) as $k) $btns[] = kb($k, ['callback_data' => 'a:b:' . $k]);
            $rows = grid($btns, 2);
            $rows[] = [ib('Hammasini asl holatga qaytarish', 'a:brall', 'danger', '', '♻️')];
            $rows[] = [bk('a:home')];
            show("🎨 <b>Tugmalar</b>\n\nTugmalar hozirgi rangi va emojisi bilan ko‘rsatilgan. Tahrirlash uchun bosing.\n✨ Premium emoji: <b>" . (premium_on() ? 'yoqilgan' : 'o‘chiq — oddiy emoji ko‘rinadi') . "</b>\n\n<i>Bo‘lim, xizmat, kanal, to‘lov tizimi tugmalari o‘z bo‘limida tahrirlanadi.</i>", inline($rows));
            return;
        case 'b':  admin_btn_view($p[2]); return;
        case 'bt':
            set_step('adm:bt', ['key' => $p[2], 'lang' => $p[3]]);
            prompt("✏️ <b>" . h($p[2]) . "</b> tugmasining <b>" . strtoupper(h($p[3])) . "</b> matnini yuboring (emojisiz).\n\nHozirgi: <code>" . h(btn_text($p[2], $p[3])) . "</code>");
            return;
        case 'bs':
            save_btn($p[2], ['style' => STYLE_CODES[$p[3]] ?? '']);
            answer('✅');
            admin_btn_view($p[2]);
            return;
        case 'be':
            set_step('adm:emoji', ['kind' => 'btn', 'key' => $p[2]]);
            prompt("😀 Tugma uchun <b>premium emoji</b> yuboring (bitta emoji) yoki ID raqamini yozing.\n<i>Oddiy emoji ham avtomatik shu emojiga moslanadi.</i>");
            return;
        case 'bn':
            save_btn($p[2], ['emoji_id' => '']);
            answer('✅');
            admin_btn_view($p[2]);
            return;
        case 'bi':
            set_step('adm:bi', ['key' => $p[2]]);
            prompt("🙂 Premium o‘chiq bo‘lganda ko‘rinadigan <b>oddiy emoji</b>ni yuboring (<code>-</code> = olib tashlash).");
            return;
        case 'br':
            q('DELETE FROM buttons WHERE bkey = ?', [$p[2]]);
            $GLOBALS['BTN_CACHE'] = [];
            answer('♻️ Asl holatga qaytarildi');
            admin_btn_view($p[2]);
            return;
        case 'brall':
            show('♻️ Barcha tugmalar (matn, rang, emoji) asl holatga qaytarilsinmi?', inline([[ib('Ha', 'a:brally', 'danger', '', '✅'), ib('Yo‘q', 'a:btns', 'success', '', '❌')]]));
            return;
        case 'brally':
            q('DELETE FROM buttons');
            $GLOBALS['BTN_CACHE'] = [];
            answer('♻️ Tayyor');
            admin_callback('a:btns');
            return;

        // ------------------ Matnlar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'texts':
            $btns = [];
            foreach (array_keys(TEXTS) as $k) {
                $mod = val('SELECT COUNT(*) FROM texts WHERE tkey = ?', [$k]) ? '✏️ ' : '';
                $btns[] = ib($mod . (TEXT_LABELS[$k] ?? $k), 'a:t:' . $k);
            }
            $rows = grid($btns, 2);
            $rows[] = [bk('a:home')];
            show("📝 <b>Matnlar</b>\n\n✏️ — o‘zgartirilganlar. Matnlarda premium emoji, <b>qalin</b>, <i>kursiv</i>, havola, iqtiboslardan foydalaning.", inline($rows));
            return;
        case 't':  admin_text_view($p[2], $p[3] ?? 'uz'); return;
        case 'tt':
            set_step('adm:text', ['key' => $p[2], 'lang' => $p[3]]);
            preg_match_all('~\{(\w+)\}~', TEXTS[$p[2]]['uz'] ?? '', $mm);
            $vars = array_unique($mm[0]);
            prompt("✏️ <b>" . h(TEXT_LABELS[$p[2]] ?? $p[2]) . "</b> (" . strtoupper(h($p[3])) . ") uchun yangi matnni yuboring.\n\n✨ Premium emoji va formatlash saqlanadi."
                . ($vars ? "\n\n🔣 O‘zgaruvchilar: <code>" . h(implode(' ', $vars)) . "</code>" : ''));
            return;
        case 'tr':
            q('DELETE FROM texts WHERE tkey = ?', [$p[2]]);
            answer('♻️ Standart holatga qaytarildi', true);
            admin_text_view($p[2]);
            return;

        // ------------------ Generic tahrirlovchi ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'e':  admin_edit_view($p[2], (int)$p[3]); return;
        case 'f':
            [$table, $id, $field] = [$p[2], (int)$p[3], $p[4]];
            $sch = adm_schema()[$table] ?? null;
            if (!$sch || !isset($sch['fields'][$field])) return;
            [$label, $type] = $sch['fields'][$field];
            if ($type === 'readonly') { answer('Bu maydon avtomatik'); return; }
            if ($type === 'bool') {
                q("UPDATE `$table` SET `$field` = 1 - `$field` WHERE id = ?", [$id]);
                answer('✅');
                admin_edit_view($table, $id);
                return;
            }
            if (strpos($type, 'enum:') === 0) {
                $opts = explode(',', substr($type, 5));
                $cur = val("SELECT `$field` FROM `$table` WHERE id = ?", [$id]);
                $next = $opts[((int)array_search($cur, $opts, true) + 1) % count($opts)];
                q("UPDATE `$table` SET `$field` = ? WHERE id = ?", [$next, $id]);
                answer("✅ $next");
                admin_edit_view($table, $id);
                return;
            }
            if ($type === 'provider') {
                $rows = [[ib('Qo‘lda bajariladi (API yo‘q)', "a:sp:$id:0", '', '', '✋')]];
                foreach (rows('SELECT * FROM providers ORDER BY id') as $pv) $rows[] = [ib($pv['name'], "a:sp:$id:" . $pv['id'], 'primary', '', '🔌')];
                $rows[] = [bk("a:e:services:$id")];
                show('🔌 Xizmat uchun provayderni tanlang:', inline($rows));
                return;
            }
            set_step('adm:field', ['table' => $table, 'id' => $id, 'field' => $field]);
            prompt("✏️ <b>" . h($label) . "</b> uchun yangi qiymat yuboring." . ($type === 'html' ? "\n\n✨ Premium emoji va formatlash saqlanadi." : ''));
            return;
        case 'sp':
            q('UPDATE services SET api_id = ? WHERE id = ?', [(int)$p[3], (int)$p[2]]);
            answer('✅');
            admin_edit_view('services', (int)$p[2]);
            return;
        case 'st':
            if (empty(adm_schema()[$p[2]]['styled'])) return;
            q("UPDATE `{$p[2]}` SET style = ? WHERE id = ?", [STYLE_CODES[$p[4]] ?? '', (int)$p[3]]);
            answer('✅');
            admin_edit_view($p[2], (int)$p[3]);
            return;
        case 'em':
            if (empty(adm_schema()[$p[2]]['styled'])) return;
            set_step('adm:emoji', ['kind' => 'row', 'table' => $p[2], 'id' => (int)$p[3]]);
            prompt("😀 Tugma uchun <b>premium emoji</b> yuboring (bitta emoji) yoki ID raqamini yozing.");
            return;
        case 'en':
            if (empty(adm_schema()[$p[2]]['styled'])) return;
            q("UPDATE `{$p[2]}` SET emoji_id = '' WHERE id = ?", [(int)$p[3]]);
            answer('✅');
            admin_edit_view($p[2], (int)$p[3]);
            return;
        case 'del':
            $ret = $p[4] ?? '';
            $cancelCb = ($ret === 'secm' && $p[2] === 'sections')
                ? 'a:secm:' . (int)val('SELECT parent_id FROM sections WHERE id = ?', [(int)$p[3]])
                : "a:e:{$p[2]}:{$p[3]}";
            show('🗑 Rostdan ham o‘chirilsinmi?', inline([[ib('Ha, o‘chirish', "a:dely:{$p[2]}:{$p[3]}" . ($ret ? ":$ret" : ''), 'danger', '', '✅'), ib('Yo‘q', $cancelCb, 'success', '', '❌')]]));
            return;
        case 'dely': admin_delete($p[2], (int)$p[3], $p[4] ?? ''); return;
        case 'new':
            if (!isset(adm_schema()[$p[2]])) return;
            set_step('adm:new', ['table' => $p[2], 'parent' => $p[3] ?? '', 'ret' => $p[4] ?? '']);
            prompt('➕ Yangi ' . adm_schema()[$p[2]]['title'] . " nomini yuboring:\n<i>Boshida oddiy emoji bo‘lsa, u avtomatik «Oddiy emoji» maydoniga o‘tadi.</i>");
            return;

        // ------------------ Xizmatlar daraxti ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'sec': admin_sections((int)$p[2]); return;
        case 'secm': admin_sections_manage((int)$p[2]); return;
        case 'secact':
            $sid = (int)$p[2];
            $parentId = (int)($p[3] ?? 0);
            q('UPDATE sections SET active = 1 - active WHERE id = ?', [$sid]);
            $act = (int)val('SELECT active FROM sections WHERE id = ?', [$sid]);
            answer($act ? '✅ Bo‘lim yoqildi' : '🚫 Bo‘lim o‘chirildi');
            admin_sections_manage($parentId);
            return;
        case 'pct':
            set_step('adm:pct', ['sec' => (int)$p[2]]);
            prompt("💹 Bu bo‘lim (va ichidagi barcha bo‘limlar) xizmatlari narxini necha foizga o‘zgartiraylik?\nMasalan: <code>10</code> (qimmatlash) yoki <code>-5</code> (arzonlash).\n\n<i>O‘zgartirilgan xizmatlarda «Narx avto» o‘chiriladi.</i>");
            return;
        case 'sact': // bo'limdagi barcha xizmatlarni yoqish/o'chirish
            q('UPDATE services SET active = ? WHERE section_id = ?', [(int)$p[3], (int)$p[2]]);
            answer('✅');
            admin_sections((int)$p[2]);
            return;

        // ------------------ API import ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'imp': // bo'limga import: provayder tanlash
            $sec = (int)$p[2];
            $rows = [];
            foreach (rows('SELECT * FROM providers WHERE active = 1 ORDER BY id') as $pv) $rows[] = [ib($pv['name'], "a:ip:$sec:{$pv['id']}", 'primary', '', '🔌')];
            if (!$rows) { answer('❗️ Avval «API provayderlar» bo‘limida provayder qo‘shing', true); return; }
            $rows[] = [bk("a:sec:$sec")];
            show('📥 <b>Import</b> — provayderni tanlang:', inline($rows));
            return;
        case 'ip':
            [$sec, $pid] = [(int)$p[2], (int)$p[3]];
            set_step('');
            show('📥 <b>Import usuli</b>', inline([
                [ib('Kategoriya bo‘yicha', "a:icl:$sec:$pid:0:1", 'success', '', '📂')],
                [ib('Xizmat ID bo‘yicha', "a:api:$sec:$pid", 'primary', '', '🔢')],
                [bk("a:imp:$sec")],
            ]));
            return;
        case 'icl': // kategoriyalar ro'yxati (ko'p tanlovli)
            admin_import_cats((int)$p[2], (int)$p[3], (int)($p[4] ?? 0), !empty($p[5]));
            return;
        case 'ict': // kategoriyani tanlash/bekor qilish
            [$sec, $pid, $idx, $page] = [(int)$p[2], (int)$p[3], (int)$p[4], (int)$p[5]];
            $sel = imp_sel_get($sec, $pid);
            if (in_array($idx, $sel, true)) {
                $sel = array_values(array_diff($sel, [$idx]));
                $msg = '⬜️ Tanlovdan olindi';
            } else {
                $sel[] = $idx;
                $msg = '☑️ Tanlandi';
            }
            imp_sel_save($sec, $pid, $sel);
            answer($msg);
            admin_import_cats($sec, $pid, $page);
            return;
        case 'icsa': // joriy sahifadagi barcha kategoriyalarni tanlash
            [$sec, $pid, $page] = [(int)$p[2], (int)$p[3], (int)$p[4]];
            $prov = provider($pid);
            $list = $prov ? provider_services($prov) : null;
            if ($list === null) { answer('❌ Provayderdan ro‘yxat olinmadi', true); return; }
            $cats = provider_categories($list);
            $sel = imp_sel_get($sec, $pid);
            foreach (array_keys(array_slice($cats, $page * 15, 15, true)) as $i) $sel[] = (int)$i;
            imp_sel_save($sec, $pid, $sel);
            answer('☑️ Sahifadagi kategoriyalar tanlandi');
            admin_import_cats($sec, $pid, $page);
            return;
        case 'icsc': // barcha tanlovni tozalash
            [$sec, $pid, $page] = [(int)$p[2], (int)$p[3], (int)$p[4]];
            imp_sel_save($sec, $pid, []);
            answer('🗑 Tanlov tozalandi');
            admin_import_cats($sec, $pid, $page);
            return;
        case 'iam': // tanlangan kategoriyalarni birdaniga import qilish
            [$sec, $pid, $newSec] = [(int)$p[2], (int)$p[3], (int)$p[4]];
            $sel = imp_sel_get($sec, $pid);
            if (!$sel) { answer('❗️ Avval kamida bitta kategoriya tanlang', true); return; }
            $prov = provider($pid);
            $list = $prov ? provider_services($prov) : null;
            if ($list === null) { answer('❌ Provayderdan ro‘yxat olinmadi', true); return; }
            $cats = provider_categories($list);
            $byCat = [];
            foreach ($list as $s) $byCat[(string)($s['category'] ?? 'Boshqa')][] = $s;
            $svcCount = 0;
            $secCount = 0;
            $pdo = db();
            $pdo->beginTransaction();
            try {
                foreach ($sel as $idx) {
                    $cat = $cats[$idx] ?? null;
                    if ($cat === null) continue;
                    $target = $sec;
                    if ($newSec) {
                        $catName = mb_substr($cat, 0, 120);
                        $target = (int)val('SELECT id FROM sections WHERE parent_id = ? AND name = ?', [$sec, $catName]);
                        if (!$target) {
                            q("INSERT INTO sections (parent_id, name, style) VALUES (?, ?, 'primary')", [$sec, $catName]);
                            $target = (int)$pdo->lastInsertId();
                        }
                    }
                    $secCount++;
                    foreach ($byCat[$cat] ?? [] as $s) {
                        if (import_service($prov, $s, $target)) $svcCount++;
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            set_step('');
            answer("✅ $secCount ta bo‘limdan $svcCount ta xizmat import qilindi", true);
            admin_sections($sec);
            return;
        case 'ic':
            [$sec, $pid, $idx] = [(int)$p[2], (int)$p[3], (int)$p[4]];
            $prov = provider($pid);
            $list = $prov ? provider_services($prov) : null;
            if ($list === null) { answer('❌ Provayderdan ro‘yxat olinmadi', true); return; }
            $cat = provider_categories($list)[$idx] ?? null;
            if ($cat === null) return;
            $items = array_values(array_filter($list, fn($s) => (string)($s['category'] ?? 'Boshqa') === $cat));
            $txt = "📂 <b>" . h($cat) . "</b>\n" . count($items) . " ta xizmat. Bizdagi narx (1000 ta):\n";
            foreach (array_slice($items, 0, 25) as $s) {
                $txt .= "\n<code>{$s['service']}</code> " . h(mb_substr($s['name'], 0, 60)) . " — <b>" . fmt(calc_price($prov, (float)$s['rate'])) . "</b>";
            }
            if (count($items) > 25) $txt .= "\n…";
            show($txt, inline([
                [ib('Shu bo‘limga import', "a:ia:$sec:$pid:$idx:0", 'success', '', '📥')],
                [ib('Yangi bo‘lim qilib import', "a:ia:$sec:$pid:$idx:1", 'primary', '', '📂')],
                [bk("a:icl:$sec:$pid:" . intdiv($idx, 15))],
            ]));
            return;
        case 'ia':
            [$sec, $pid, $idx, $newSec] = [(int)$p[2], (int)$p[3], (int)$p[4], (int)$p[5]];
            $prov = provider($pid);
            $list = $prov ? provider_services($prov) : null;
            if ($list === null) { answer('❌ Provayderdan ro‘yxat olinmadi', true); return; }
            $cat = provider_categories($list)[$idx] ?? null;
            if ($cat === null) return;
            $target = $sec;
            if ($newSec) {
                q("INSERT INTO sections (parent_id, name, style) VALUES (?, ?, 'primary')", [$sec, mb_substr($cat, 0, 120)]);
                $target = (int)db()->lastInsertId();
            }
            $n = 0;
            foreach ($list as $s) if ((string)($s['category'] ?? 'Boshqa') === $cat && import_service($prov, $s, $target)) $n++;
            answer("✅ $n ta xizmat import qilindi", true);
            admin_sections($target);
            return;
        case 'api':
            set_step('adm:api', ['sec' => (int)$p[2], 'pid' => (int)$p[3]]);
            prompt("🔢 Provayderdagi <b>xizmat ID</b> larini yuboring (probel yoki vergul bilan).\nOraliq ham mumkin: <code>100-120</code>");
            return;

        // ------------------ API provayderlar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'pv':
            $rows = [];
            foreach (rows('SELECT p.*, (SELECT COUNT(*) FROM services s WHERE s.api_id = p.id) cnt FROM providers p ORDER BY id') as $pv) {
                $rows[] = [ib(($pv['active'] ? '' : '🚫 ') . $pv['name'] . ' (' . $pv['cnt'] . ' xizmat)', 'a:e:providers:' . $pv['id'], 'primary', '', '🔌')];
            }
            $rows[] = [ib('Provayder qo‘shish', 'a:pvn', 'success', '', '➕')];
            $rows[] = [ib('Barcha narxlarni sinxronlash', 'a:pvs:0', '', '', '🔄')];
            $rows[] = [bk('a:home')];
            show("🔌 <b>API provayderlar</b> (SMM panellar)\n\nIstalgan standart SMM panel API v2 (<code>action=add/status/services/balance</code>) ulanadi. Bir nechta panel ulash mumkin.", inline($rows));
            return;
        case 'pvn':
            show("➕ <b>Yangi API provayder</b>\n\nProvayder valyutasini tanlang:", inline([
                [ib('🇺🇿 O‘zbek provayder (narxlar so‘mda)', 'a:pvn_t:uz', 'success')],
                [ib('🌍 Boshqa valyutali (kurs kiritiladi)', 'a:pvn_t:fx', 'primary')],
                [bk('a:pv')],
            ]));
            return;
        case 'pvn_t':
            $uz = ($p[2] ?? '') === 'uz' ? 1 : 0;
            set_step('adm:pvn', ['uz' => $uz]);
            prompt("➕ Provayder ma’lumotlarini <b>3 qatorda</b> yuboring:\n\n<code>Panel nomi\nhttps://panel.com/api/v2\nAPI_KALIT</code>");
            return;
        case 'pvb':
            $prov = provider((int)$p[2]);
            $b = $prov ? smm($prov, ['action' => 'balance']) : null;
            answer(isset($b['balance']) ? '💰 Balans: ' . $b['balance'] . ' ' . ($b['currency'] ?? '') : '❌ Javob: ' . mb_substr(json_encode($b, JSON_UNESCAPED_UNICODE), 0, 150), true);
            return;
        case 'pvs':
            $provs = (int)$p[2] ? [provider((int)$p[2])] : rows('SELECT * FROM providers WHERE active = 1');
            $msg = [];
            foreach (array_filter($provs) as $pv) {
                $r = sync_prices($pv);
                $msg[] = $pv['name'] . ': ' . (isset($r['error']) ? 'xato' : "{$r['updated']} yangilandi, {$r['disabled']} o‘chirildi");
            }
            answer("🔄 Sinxronlandi\n" . implode("\n", $msg), true);
            if ((int)$p[2]) admin_edit_view('providers', (int)$p[2]); else admin_callback('a:pv');
            return;
        case 'pvd':
            $pid = (int)$p[2];
            $cnt = (int)val('SELECT COUNT(*) FROM services WHERE api_id = ?', [$pid]);
            if (!$cnt) { answer('Bu provayderga ulangan xizmatlar yo‘q', true); return; }
            show("🧹 Rostdan ham bu provayderga ulangan barcha <b>$cnt ta</b> xizmatni o‘chirmoqchimisiz?", inline([
                [ib('Ha, hammasini o‘chirish', "a:pvdy:$pid", 'danger', '', '✅'), ib('Yo‘q', "a:e:providers:$pid", 'success', '', '❌')],
            ]));
            return;
        case 'pvdy':
            $pid = (int)$p[2];
            $deleted = q('DELETE FROM services WHERE api_id = ?', [$pid])->rowCount();
            answer("🧹 $deleted ta xizmat o‘chirildi", true);
            admin_edit_view('providers', $pid);
            return;

        // ------------------ Arzon obunalar (Savdolar API) ------------------
        case 'savdolar': admin_savdolar(); return;
        case 'savt':
            set_step('adm:savt');
            prompt("🔑 <b>Savdolar API token</b> ni yuboring:\n\n<i>Token @Savdolar_Robot → API bo‘limidan olinadi (<code>sav_live_...</code>).\nO‘chirish uchun <code>-</code> yuboring.</i>");
            return;
        case 'savs': admin_savdolar_services(); return;
        case 'savst':
            $sid = (string)($p[2] ?? '');
            if ($sid === '') return;
            $hidden = savdolar_hidden_services();
            if (in_array($sid, $hidden, true)) {
                $hidden = array_values(array_diff($hidden, [$sid]));
                $msg = '✅ Xizmat botda ko‘rsatiladi';
            } else {
                $hidden[] = $sid;
                $msg = '🚫 Xizmat botdan yashirildi';
            }
            set_setting('savdolar_hidden', json_encode($hidden, JSON_UNESCAPED_UNICODE));
            answer($msg);
            admin_savdolar_services();
            return;
        case 'savsp':
            admin_savdolar_products((string)($p[2] ?? ''), (int)($p[3] ?? 0));
            return;
        case 'savm':
            set_step('adm:savm');
            prompt("💹 <b>Arzon obunalar ustama (%)</b> ni kiriting:\nMasalan: <code>10</code> (10% ustama) yoki <code>0</code> (API narxida).");
            return;
        case 'savo':
            savdolar_ensure_table();
            $page = (int)($p[2] ?? 0);
            $list = rows('SELECT * FROM savdolar_orders ORDER BY id DESC LIMIT 15 OFFSET ' . ($page * 15));
            $rows = [];
            foreach ($list as $o) {
                $rows[] = [ib("#{$o['id']} " . mb_substr((string)$o['product_title'], 0, 24) . ' — ' . strip_tags(savdolar_status_label((string)$o['status'])), 'a:savor:' . $o['id'])];
            }
            $nav = [];
            if ($page > 0) $nav[] = ib('◀️', 'a:savo:' . ($page - 1));
            if (count($list) === 15) $nav[] = ib('▶️', 'a:savo:' . ($page + 1));
            if ($nav) $rows[] = $nav;
            $rows[] = [bk('a:savdolar')];
            show("💎 <b>Arzon obunalar — buyurtmalar</b>", inline($rows));
            return;
        case 'savor':
            $lid = (int)($p[2] ?? 0);
            $res = savdolar_recover_order($lid);
            $o = $res['order'] ?? row('SELECT * FROM savdolar_orders WHERE id = ?', [$lid]);
            if (!$o) { answer('Topilmadi', true); return; }
            show("💎 <b>Obuna buyurtma #{$o['id']}</b>\n\n"
                . "👤 User: <code>{$o['user_id']}</code>\n"
                . "📦 Tarif: " . h((string)$o['product_title']) . "\n"
                . "🆔 Merchant ID: <code>{$o['merchant_order_id']}</code>\n"
                . "🔌 Savdolar ID: <code>" . h((string)($o['savdolar_order_id'] ?: '—')) . "</code>\n"
                . "💵 API narx: " . fmt((int)$o['quoted_price_uzs']) . " | Sotuv: " . fmt((int)$o['accepted_price_uzs']) . " so‘m\n"
                . "📊 Holati: " . savdolar_status_label((string)$o['status']) . "\n"
                . ($o['last_error'] ? "⚠️ Xato: <code>" . h((string)$o['last_error']) . "</code>\n" : ''),
                inline([
                    [ib('🔄 Holatni tiklash / yangilash', 'a:savor:' . $lid, 'primary')],
                    [bk('a:savo:0')],
                ]));
            return;

        // ------------------ Buyurtmalar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'ords':
            $page = (int)$p[2];
            $filter = $p[3] ?? '';
            $where = $filter === 'm' ? "WHERE api_id = 0 AND status IN ('Pending','In progress','Processing')" : '';
            $list = rows("SELECT * FROM orders $where ORDER BY id DESC LIMIT 15 OFFSET " . ($page * 15));
            $rows = [];
            foreach ($list as $o) $rows[] = [ib("#{$o['id']} " . mb_substr($o['service_name'], 0, 25) . ' — ' . strip_tags(status_label($o['status'])), "a:ord:{$o['id']}")];
            $nav = [];
            if ($page > 0) $nav[] = ib('◀️', 'a:ords:' . ($page - 1) . ":$filter");
            if (count($list) === 15) $nav[] = ib('▶️', 'a:ords:' . ($page + 1) . ":$filter");
            if ($nav) $rows[] = $nav;
            $rows[] = [ib($filter === 'm' ? 'Barchasi' : 'Qo‘lda bajariladiganlar', 'a:ords:0:' . ($filter === 'm' ? '' : 'm'), 'primary', '', '✋'), ib('Qidirish', 'a:ordf', 'primary', '', '🔎')];
            $rows[] = [bk('a:home')];
            show('📦 <b>Buyurtmalar</b>' . ($filter === 'm' ? ' (qo‘lda bajariladigan)' : ''), inline($rows));
            return;
        case 'ordf':
            set_step('adm:ordf');
            prompt('🔎 Buyurtma ID sini yuboring:');
            return;
        case 'ord': admin_order_view((int)$p[2]); return;
        case 'ors':
            $o = row('SELECT * FROM orders WHERE id = ?', [(int)$p[2]]);
            if ($o) sync_orders([$o]);
            answer('🔄');
            admin_order_view((int)$p[2]);
            return;
        case 'orc':
        case 'orr':
            $o = row('SELECT * FROM orders WHERE id = ?', [(int)$p[2]]);
            if (!$o || in_array($o['status'], FINAL_STATUSES, true)) { answer('Buyurtma allaqachon yakunlangan', true); return; }
            apply_order_status($o, $a === 'orc' ? 'Completed' : 'Canceled');
            if ($a === 'orc') send($o['user_id'], "✅ <b>#{$o['id']}</b> — " . status_label('Completed'));
            answer('✅');
            admin_order_view((int)$p[2]);
            return;
        case 'ory': // API ga qayta yuborish
            $o = row('SELECT * FROM orders WHERE id = ?', [(int)$p[2]]);
            $s = $o ? row('SELECT * FROM services WHERE id = ?', [$o['service_id']]) : null;
            if (!$o || !$s || !$s['api_id'] || $o['provider_order'] !== '') { answer('Mumkin emas', true); return; }
            $prov = provider((int)$s['api_id']);
            $r = $prov ? smm($prov, ['action' => 'add', 'service' => $s['provider_id'], 'link' => $o['link'], 'quantity' => $o['quantity']]) : null;
            if (empty($r['order'])) { answer('❌ ' . mb_substr(json_encode($r, JSON_UNESCAPED_UNICODE), 0, 180), true); return; }
            q("UPDATE orders SET api_id = ?, provider_order = ?, status = 'Pending' WHERE id = ?", [$prov['id'], (string)$r['order'], $o['id']]);
            answer('✅ Yuborildi');
            admin_order_view((int)$p[2]);
            return;

        // ------------------ To'lovlar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'pays':
            $rows = [];
            foreach (rows("SELECT p.*, u.name FROM payments p LEFT JOIN users u ON u.tg_id = p.user_id WHERE p.status = 'pending' ORDER BY p.id LIMIT 20") as $py) {
                $rows[] = [ib("#{$py['id']} " . fmt($py['amount']) . ' — ' . mb_substr((string)$py['name'], 0, 20), "a:pay:{$py['id']}")];
            }
            $rows[] = [bk('a:home')];
            show($rows ? '💳 <b>Kutilayotgan to‘lovlar</b>' : '💳 Kutilayotgan to‘lov yo‘q', inline($rows));
            return;
        case 'pay':
            $py = row('SELECT p.*, u.name, u.username, u.uid FROM payments p LEFT JOIN users u ON u.tg_id = p.user_id WHERE p.id = ?', [(int)$p[2]]);
            if (!$py) return;
            show("💳 <b>To‘lov #{$py['id']}</b>\n\n👤 " . h($py['name']) . ($py['username'] ? ' @' . h($py['username']) : '') . "\n🆔 <code>{$py['user_id']}</code>\n🏦 " . h($py['method'])
                . "\n💰 <b>" . fmt($py['amount']) . "</b>\n📅 " . h($py['created_at']) . "\n📊 " . h($py['status']) . "\n\n<i>Chek rasmi sizga alohida xabarda yuborilgan.</i>",
                inline([[ib('Tasdiqlash', "a:pok:{$py['id']}", 'success', '', '✅'), ib('Rad etish', "a:pno:{$py['id']}", 'danger', '', '❌')], [bk('a:pays')]]));
            return;
        case 'pok':
        case 'pno':
            admin_payment((int)$p[2], $a === 'pok');
            return;

        // ------------------ To'lov tizimlari / havolalar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'pms':
            admin_list('pay_methods', "🏦 <b>To‘lov tizimlari</b>\n\n• <b>manual</b> — foydalanuvchi chek yuboradi, admin tasdiqlaydi\n• <b>stars</b> — Telegram Stars, avtomatik", 'a:new:pay_methods:0');
            return;
        case 'links':
            $rows = [];
            foreach (['support' => 'Support', 'info' => 'Ma’lumotnoma'] as $pl => $title) {
                $rows[] = [ib("— $title —", 'a:noop')];
                foreach (rows('SELECT * FROM links WHERE place = ? ORDER BY sort, id', [$pl]) as $l) $rows[] = [rb($l, 'a:e:links:' . $l['id'])];
                $rows[] = [ib("$title ga qo‘shish", 'a:new:links:' . $pl, 'success', '', '➕')];
            }
            $rows[] = [bk('a:home')];
            show("🔗 <b>Havolalar</b>\n\nURL bo‘lsa — havola tugmasi, URL bo‘lmasa — bosilganda matn chiqaradi.", inline($rows));
            return;

        // ------------------ Majburiy obuna ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'chs':
            $rows = [[ib('Majburiy obuna: ' . onoff('sub_enabled'), 'a:tgs:sub_enabled:chs', setting('sub_enabled') === '1' ? 'success' : 'danger', '', '📣')]];
            foreach (rows('SELECT * FROM channels ORDER BY sort, id') as $c) {
                $flag = (!$c['active'] ? '🚫 ' : '') . ($c['check_sub'] ? '🔍 ' : '🔗 ');
                $rows[] = [rb($c, 'a:e:channels:' . $c['id'], $flag . $c['name'] . ' (+' . $c['joined_count'] . ')')];
            }
            $rows[] = [ib('Kanal / guruh (tekshiriladi)', 'a:addch', 'success', '', '➕')];
            $rows[] = [ib('Oddiy havola (tekshirilmaydi)', 'a:addlnk', 'primary', '', '➕')];
            $rows[] = [ib('Bot adminligini tekshirish', 'a:chkall', '', '', '🛡')];
            $rows[] = [bk('a:home')];
            show("📣 <b>Majburiy obuna</b>\n\n🔍 — obuna tekshiriladi (bot kanalda admin bo‘lishi shart)\n🔗 — faqat havola (Instagram, bot, sayt va h.k.)\n🚫 — vaqtincha o‘chirilgan\n(+N) — bot orqali qo‘shilganlar\n\n<i>Yopiq kanal uchun «so‘rov bilan qo‘shilish» havolasini qo‘ysangiz, so‘rov yuborgan foydalanuvchi ham obuna bo‘lgan hisoblanadi.</i>", inline($rows));
            return;
        case 'addch':
            set_step('adm:ch');
            prompt("📣 Kanal/guruh qo‘shish:\n\n• <code>@username</code> yuboring, yoki\n• kanaldan istalgan postni <b>forward</b> qiling, yoki\n• <code>-1001234567890 https://t.me/+taklif_havola</code>\n\n❗️ Avval botni kanalga <b>admin</b> qiling.");
            return;
        case 'addlnk':
            set_step('adm:lnk');
            prompt("🔗 Havolani quyidagi ko‘rinishda yuboring:\n<code>Nomi | https://instagram.com/...</code>");
            return;
        case 'chkall':
            $txt = "🛡 <b>Bot adminligi:</b>\n";
            foreach (rows("SELECT * FROM channels WHERE check_sub = 1 AND chat_id <> '' ORDER BY sort, id") as $c) {
                $txt .= "\n" . channel_bot_status($c) . ' — ' . h($c['name']);
            }
            show($txt, inline([[bk('a:chs')]]));
            return;

        // ------------------ Raqamlar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'ns':
            admin_list('num_servers', '🌐 <b>Raqam serverlari</b>', 'a:new:num_servers:0');
            return;
        case 'np':
            $sid = (int)$p[2];
            $srv = row('SELECT * FROM num_servers WHERE id = ?', [$sid]);
            $rows = [];
            foreach (rows('SELECT p.*, (SELECT COUNT(*) FROM num_stock s WHERE s.product_id = p.id AND s.sold_to IS NULL) stock FROM num_products p WHERE server_id = ? ORDER BY sort, id', [$sid]) as $r) {
                $rows[] = [rb($r, 'a:e:num_products:' . $r['id'], $r['name'] . ' - ' . fmt($r['price']) . ' (' . $r['stock'] . ')')];
            }
            $rows[] = [ib('Raqam turi qo‘shish', 'a:new:num_products:' . $sid, 'success', '', '➕')];
            $rows[] = [bk('a:e:num_servers:' . $sid)];
            show("📱 <b>" . h($srv['name'] ?? '') . "</b> — raqam turlari\n<i>(qavs ichida — sotuvdagi soni)</i>", inline($rows));
            return;
        case 'stk':
            set_step('adm:stock', ['pid' => (int)$p[2]]);
            prompt("📥 Raqamlarni yuboring — <b>har bir qator alohida</b>.\nMasalan:\n<code>+998901234567 | parol: 1234</code>");
            return;
        case 'stkc':
            $n = q('DELETE FROM num_stock WHERE product_id = ? AND sold_to IS NULL', [(int)$p[2]])->rowCount();
            answer("🗑 $n ta o‘chirildi", true);
            admin_edit_view('num_products', (int)$p[2]);
            return;

        // ------------------ Foydalanuvchi ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'user':
            set_step('adm:user');
            prompt('👤 Foydalanuvchining <b>Telegram ID</b>, <b>Kabinet ID</b> yoki <b>@username</b> ini yuboring:');
            return;
        case 'u': admin_user_card((int)$p[2]); return;
        case 'bal':
            set_step('adm:bal', ['tg' => $p[2], 'sign' => $p[3]]);
            prompt(($p[3] === '+' ? '➕ Qo‘shiladigan' : '➖ Ayiriladigan') . ' summani yuboring:');
            return;
        case 'ban':
            q('UPDATE users SET banned = 1 - banned WHERE tg_id = ?', [$p[2]]);
            answer('✅');
            admin_user_card((int)$p[2]);
            return;
        case 'umsg':
            set_step('adm:umsg', ['tg' => $p[2]]);
            prompt('💬 Foydalanuvchiga yuboriladigan xabarni yuboring:');
            return;

        // ------------------ Xabar yuborish ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'bc':
            set_step('adm:bc');
            prompt('📢 Barcha foydalanuvchilarga yuboriladigan xabarni yuboring (matn, rasm, video — premium emoji bilan ham).');
            return;

        // ------------------ Sozlamalar ------------------
        // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
        case 'set':
            $txt = "⚙️ <b>Sozlamalar</b>\n";
            $rows = [];
            foreach (BOOL_SETTINGS as $k => $label) $rows[] = [ib($label . ': ' . onoff($k), "a:tgs:$k:set", setting($k) === '1' ? 'success' : 'danger')];
            $btns = [];
            foreach (SETTING_LABELS as $k => $label) {
                $txt .= "\n• <b>" . h($label) . ":</b> <code>" . h(setting($k) === '' ? '—' : setting($k)) . "</code>";
                $btns[] = ib($label, 'a:s:' . $k);
            }
            $rows = array_merge($rows, grid($btns, 2));
            $rows[] = [bk('a:home')];
            show($txt . "\n\n<i>✨ Premium emoji yoqilganda bot buni avtomatik sinab ko‘radi: bot egasida Telegram Premium bo‘lmasa yoqilmaydi va oddiy emoji qoladi.</i>", inline($rows));
            return;
        case 's':
            if (!isset(SETTING_LABELS[$p[2]])) return;
            set_step('adm:set', ['k' => $p[2]]);
            prompt('⚙️ <b>' . h(SETTING_LABELS[$p[2]]) . '</b> uchun yangi qiymat yuboring:');
            return;
    }
}

// =====================================================================
//                            KO'RINISHLAR
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// =====================================================================
function style_row(string $prefix): array
{
    $r = [];
    foreach (['p', 's', 'd', 'n'] as $c) {
        [$e, $name] = explode(' ', STYLE_NAMES[STYLE_CODES[$c]]);
        $r[] = ib($name, $prefix . $c, STYLE_CODES[$c], '', $e);
    }
    return $r;
}
function emoji_line(string $id, string $icon): string
{
    return ($id ? pe($id, $icon ?: '⭐️') . ' <code>' . h($id) . '</code>' : '—') . ' | oddiy: ' . ($icon !== '' ? h($icon) : '—');
}

function admin_btn_view(string $key): void
{
    if (!isset(BUTTONS[$key])) return;
    $c = btn_cfg($key);
    $txt = "🎨 <b>Tugma:</b> <code>" . h($key) . "</code>" . (isset(BUTTON_LABELS[$key]) ? ' — ' . h(BUTTON_LABELS[$key]) : '')
        . "\n\n🇺🇿 <code>" . h($c['uz']) . "</code>\n🇷🇺 <code>" . h($c['ru']) . "</code>\n🇬🇧 <code>" . h($c['en']) . "</code>"
        . "\n\n🎨 Rang: <b>" . STYLE_NAMES[$c['style']] . "</b>\n😀 Premium emoji: " . emoji_line($c['emoji'], $c['icon'])
        . "\n\n👇 Birinchi tugma — hozirgi ko‘rinishi (premium " . (premium_on() ? 'yoqilgan' : 'o‘chiq') . ').';
    show($txt, inline([
        [kb($key, ['callback_data' => 'a:noop'])],
        [ib('UZ', "a:bt:$key:uz", '', '', '✏️'), ib('RU', "a:bt:$key:ru", '', '', '✏️'), ib('EN', "a:bt:$key:en", '', '', '✏️')],
        style_row("a:bs:$key:"),
        [ib('Premium emoji', "a:be:$key", 'primary', '', '😀'), ib('Oddiy emoji', "a:bi:$key", 'primary', '', '🙂')],
        [ib('Premiumni olib tashlash', "a:bn:$key", '', '', '🚫'), ib('Asl holat', "a:br:$key", 'danger', '', '♻️')],
        [bk('a:btns')],
    ]));
}

function admin_text_view(string $key, string $lang = 'uz'): void
{
    if (!isset(TEXTS[$key])) return;
    $flags = ['uz' => '🇺🇿', 'ru' => '🇷🇺', 'en' => '🇬🇧'];
    $txt = "📝 <b>" . h(TEXT_LABELS[$key] ?? $key) . "</b> (<code>" . h($key) . "</code>) — {$flags[$lang]}\n➖➖➖➖➖➖\n" . t($key, [], $lang);
    $view = [];
    foreach ($flags as $l => $f) if ($l !== $lang) $view[] = ib("$f ko‘rish", "a:t:$key:$l");
    show($txt, inline([
        [ib('UZ', "a:tt:$key:uz", 'primary', '', '✏️'), ib('RU', "a:tt:$key:ru", 'primary', '', '✏️'), ib('EN', "a:tt:$key:en", 'primary', '', '✏️')],
        $view,
        [ib('Standart holatga qaytarish', "a:tr:$key", 'danger', '', '♻️')],
        [bk('a:texts')],
    ]));
}

function channel_bot_status(array $c): string
{
    if ($c['chat_id'] === '') return '🔗 havola';
    $r = tg('getChatMember', ['chat_id' => $c['chat_id'], 'user_id' => bot_id()]);
    $st = $r['result']['status'] ?? null;
    if ($st === 'administrator') return '✅ admin';
    return '❌ admin emas' . ($r['ok'] ? '' : ' (' . h($r['description'] ?? '') . ')');
}

function admin_edit_view(string $table, int $id): void
{
    $sch = adm_schema()[$table] ?? null;
    if (!$sch) return;
    $r = row("SELECT * FROM `$table` WHERE id = ?", [$id]);
    if (!$r) { answer('Topilmadi', true); return; }
    $txt = $sch['title'] . " <b>#$id</b>\n";
    $fbtns = [];
    foreach ($sch['fields'] as $f => [$label, $type]) {
        $v = $r[$f];
        if ($type === 'bool') $v = $v ? '✅ Ha' : '❌ Yo‘q';
        elseif ($type === 'html') $v = ($v === '' || $v === null) ? '—' : "\n" . $v;
        elseif ($type === 'secret') $v = $v ? '<code>' . h(substr($v, 0, 4)) . '••••••</code>' : '—';
        elseif ($type === 'provider') $v = $v ? '🔌 ' . h(val('SELECT name FROM providers WHERE id = ?', [$v]) ?? '?') : '✋ Qo‘lda';
        else $v = ($v === '' || $v === null) ? '—' : '<code>' . h($v) . '</code>';
        $txt .= "\n• <b>" . h($label) . ":</b> " . $v;
        if ($type !== 'readonly') $fbtns[] = ib($label, "a:f:$table:$id:$f");
    }
    if ($table === 'services' && $r['api_id'] && $r['api_rate'] > 0 && ($pv = provider((int)$r['api_id']))) {
        $cost = (float)$r['api_rate'] * (float)$pv['usd_rate'];
        $txt .= "\n• <b>Tannarx:</b> " . fmt($cost) . " | <b>Foyda:</b> " . fmt((float)$r['price'] - $cost) . ' (1000 ta)';
    }
    if ($table === 'channels') $txt .= "\n• <b>Bot holati:</b> " . channel_bot_status($r);
    if ($table === 'num_products') $txt .= "\n• <b>Sotuvda:</b> " . (int)val('SELECT COUNT(*) FROM num_stock WHERE product_id = ? AND sold_to IS NULL', [$id]) . ' ta';
    if ($table === 'providers') {
        $svcCnt = (int)val('SELECT COUNT(*) FROM services WHERE api_id = ?', [$id]);
        $txt .= "\n• <b>Ulangan xizmatlar:</b> $svcCnt ta";
    }

    $rows = [];
    if (!empty($sch['styled'])) {
        $txt .= "\n• <b>Rang:</b> " . STYLE_NAMES[$r['style']] . "\n• <b>Premium emoji:</b> " . emoji_line((string)$r['emoji_id'], (string)$r['icon']);
        $rows[] = [rb($r, 'a:noop', $table === 'services' ? $r['name'] . ' - ' . fmt($r['price']) : $r['name'])];
    }
    $rows = array_merge($rows, grid($fbtns, 2));
    if (!empty($sch['styled'])) {
        $rows[] = style_row("a:st:$table:$id:");
        $rows[] = [ib('Premium emoji', "a:em:$table:$id", 'primary', '', '😀'), ib('Olib tashlash', "a:en:$table:$id", '', '', '🚫')];
    }
    if ($table === 'sections') $rows[] = [ib('Ichiga kirish', "a:sec:$id", 'success', '', '📂'), ib('Ichki bo‘limlar (CRUD)', "a:secm:$id", 'primary', '', '🛠')];
    if ($table === 'num_servers') $rows[] = [ib('Raqam turlari', "a:np:$id", 'success', '', '📱')];
    if ($table === 'num_products') $rows[] = [ib('Raqam qo‘shish', "a:stk:$id", 'success', '', '📥'), ib('Sotilmaganlarni tozalash', "a:stkc:$id", '', '', '🗑')];
    if ($table === 'providers') {
        $rows[] = [ib('Balans', "a:pvb:$id", 'success', '', '💰'), ib('Narxlarni sinxronlash', "a:pvs:$id", 'primary', '', '🔄')];
        if (!empty($svcCnt)) $rows[] = [ib("Xizmatlarni o‘chirish ($svcCnt ta)", "a:pvd:$id", 'danger', '', '🧹')];
    }
    $rows[] = [ib('O‘chirish', "a:del:$table:$id", 'danger', '', '🗑'), bk(adm_back($table, $r))];
    show($txt, inline($rows));
}

function admin_list(string $table, string $title, string $newCb): void
{
    $rows = [];
    foreach (rows("SELECT * FROM `$table` ORDER BY sort, id") as $r) $rows[] = [rb($r, "a:e:$table:" . $r['id'], ($r['active'] ? '' : '🚫 ') . $r['name'])];
    $rows[] = [ib('Qo‘shish', $newCb, 'success', '', '➕')];
    $rows[] = [bk('a:home')];
    show($title, inline($rows));
}

function imp_sel_get(int $sec, int $pid): array
{
    global $U;
    if (($U['step'] ?? '') !== 'adm:imp_sel') return [];
    $d = step_data();
    if ((int)($d['sec'] ?? -1) !== $sec || (int)($d['pid'] ?? -1) !== $pid) return [];
    return array_values(array_unique(array_map('intval', $d['sel'] ?? [])));
}

function imp_sel_save(int $sec, int $pid, array $sel): void
{
    set_step('adm:imp_sel', ['sec' => $sec, 'pid' => $pid, 'sel' => array_values(array_unique(array_map('intval', $sel)))]);
}

function admin_import_cats(int $sec, int $pid, int $page, bool $fresh = false): void
{
    $prov = provider($pid);
    $list = $prov ? provider_services($prov, $fresh) : null;
    if ($list === null) { answer('❌ Provayderdan ro‘yxat olinmadi. URL va kalitni tekshiring.', true); return; }
    $cats = provider_categories($list);
    $cnt = [];
    foreach ($list as $s) $cnt[(string)($s['category'] ?? 'Boshqa')] = ($cnt[(string)($s['category'] ?? 'Boshqa')] ?? 0) + 1;
    $sel = imp_sel_get($sec, $pid);
    $selMap = array_flip($sel);
    $per = 15;
    $rows = [];
    foreach (array_slice($cats, $page * $per, $per, true) as $i => $c) {
        $on = isset($selMap[$i]);
        $rows[] = [
            ib(($on ? '☑️ ' : '⬜️ ') . mb_substr($c, 0, 38) . ' (' . $cnt[$c] . ')', "a:ict:$sec:$pid:$i:$page", $on ? 'success' : ''),
            ib('👁', "a:ic:$sec:$pid:$i"),
        ];
    }
    $nav = [];
    if ($page > 0) $nav[] = ib('◀️', "a:icl:$sec:$pid:" . ($page - 1));
    $nav[] = ib(($page + 1) . '/' . max(1, ceil(count($cats) / $per)), 'a:noop');
    if (($page + 1) * $per < count($cats)) $nav[] = ib('▶️', "a:icl:$sec:$pid:" . ($page + 1));
    $rows[] = $nav;
    $rows[] = [ib('Sahifadagilarni tanlash', "a:icsa:$sec:$pid:$page", '', '', '☑️'), ib('Tozalash', "a:icsc:$sec:$pid:$page", '', '', '🗑')];
    if ($sel) {
        $n = count($sel);
        $rows[] = [ib("Shu bo‘limga import ($n ta)", "a:iam:$sec:$pid:0", 'success', '', '📥')];
        $rows[] = [ib("Alohida bo‘lim qilib import ($n ta)", "a:iam:$sec:$pid:1", 'primary', '', '📂')];
    }
    $rows[] = [ib('Yangilash', "a:icl:$sec:$pid:$page:1", '', '', '🔄'), bk("a:ip:$sec:$pid")];
    show("📂 <b>" . h($prov['name']) . "</b> kategoriyalari (" . count($cats) . " ta, " . count($list) . " xizmat)"
        . "\n☑️ Tanlangan: <b>" . count($sel) . " ta</b>"
        . "\n\n<i>Kategoriyalarni belgilab, hammasini birdan import qiling. 👁 — xizmatlarni ko‘rish.</i>", inline($rows));
}

function section_breadcrumb(?array $sec): string
{
    $path = [];
    $cur = $sec;
    while ($cur) {
        array_unshift($path, $cur['name']);
        $cur = $cur['parent_id'] ? row('SELECT * FROM sections WHERE id = ?', [$cur['parent_id']]) : null;
    }
    return h($path ? implode(' › ', $path) : 'Bosh bo‘lim');
}

function admin_savdolar(): void
{
    savdolar_ensure_table();
    $tok = savdolar_token();
    $hasTok = $tok !== '';
    $balTxt = '—';
    $masked = $hasTok ? h(substr($tok, 0, 9)) . '••••••' : '';
    $meTxt = $hasTok ? "✅ Ulangan (<code>$masked</code>)" : '❌ Token kiritilmagan';
    if ($hasTok) {
        $b = savdolar_req('GET', '/balance');
        if ($b['ok'] && is_array($b['data'])) {
            $balTxt = fmt((int)($b['data']['amount'] ?? 0)) . ' ' . h((string)($b['data']['currency'] ?? 'UZS'));
        } else {
            $balTxt = '⚠️ ' . h((string)($b['error']['title'] ?? 'Ulanish xatosi'));
        }
    }
    $tot = (int)val('SELECT COUNT(*) FROM savdolar_orders');
    $pend = (int)val("SELECT COUNT(*) FROM savdolar_orders WHERE status IN ('intent','pending_recovery','queued','processing','review_required','pending_delivery','activation_required','activating')");
    $markup = (float)setting('savdolar_markup');
    show("💎 <b>Arzon obunalar (Savdolar API v1)</b>\n\n"
        . "🔑 Token: $meTxt\n"
        . "💰 API hamyon balansi: <b>$balTxt</b>\n"
        . "💹 Ustama: <b>{$markup}%</b>\n"
        . "📦 Buyurtmalar: <b>$tot</b> ta (jarayonda: <b>$pend</b>)\n\n"
        . "📖 Hujjatlar: https://apishop.nexa.uz/docs\n"
        . "📜 Qoidalar: https://apishop.nexa.uz/terms",
        inline([
            [ib($hasTok ? 'Tokenni o‘zgartirish' : 'Token qo‘shish', 'a:savt', 'success', '', '🔑')],
            [ib('Xizmatlar katalogi', 'a:savs', 'primary', '', '📂'), ib("Buyurtmalar ($tot)", 'a:savo:0', 'primary', '', '📦')],
            [ib('Bo‘lim holati: ' . onoff('savdolar_active'), 'a:tgs:savdolar_active:sav', setting('savdolar_active') === '1' ? 'success' : 'danger'), ib("Ustama % ($markup%)", 'a:savm', '', '', '💹')],
            [bk('a:home')],
        ]));
}

function admin_savdolar_services(): void
{
    if (savdolar_token() === '') {
        answer('❗️ Avval Savdolar API tokenini kiriting', true);
        return;
    }
    $res = savdolar_req('GET', '/services');
    if (!$res['ok'] || !is_array($res['data'])) {
        answer('❌ ' . strip_tags((string)($res['error']['title'] ?? 'Xizmatlar olinmadi')), true);
        return;
    }
    $hidden = array_flip(savdolar_hidden_services());
    $rows = [];
    foreach ($res['data'] as $s) {
        $sid = (string)($s['id'] ?? '');
        $title = (string)($s['title'] ?? $sid);
        $cnt = (int)($s['product_count'] ?? 0);
        $isHid = isset($hidden[$sid]);
        $rows[] = [
            ib(($isHid ? '🚫 ' : '✅ ') . mb_substr($title, 0, 28) . " ($cnt)", "a:savst:$sid", $isHid ? 'danger' : 'success'),
            ib('👁', "a:savsp:$sid:0", 'primary'),
        ];
    }
    $rows[] = [bk('a:savdolar')];
    show("📂 <b>Savdolar — Xizmatlar katalogi</b>\n\n• ✅ / 🚫 — xizmatni botda ko‘rsatish yoki yashirish\n• 👁 — ichidagi tariflar va narxlarni ko‘rish", inline($rows));
}

function admin_savdolar_products(string $serviceId, int $cursor = 0): void
{
    $q = '/products?service_id=' . rawurlencode($serviceId) . '&limit=20' . ($cursor > 0 ? '&cursor=' . $cursor : '');
    $res = savdolar_req('GET', $q);
    if (!$res['ok'] || !is_array($res['data'])) {
        answer('❌ ' . strip_tags((string)($res['error']['title'] ?? 'Tariflar olinmadi')), true);
        return;
    }
    $txt = "💎 <b>Tariflar</b> (<code>" . h($serviceId) . "</code>):\n";
    foreach ($res['data'] as $p) {
        $avail = !empty($p['available']) && empty($p['catalogue_stale']);
        $apiP = (int)($p['price']['amount'] ?? 0);
        $saleP = savdolar_resale_price($apiP);
        $txt .= "\n" . ($avail ? '✅' : '🚫') . " <code>#{$p['id']}</code> " . h(mb_substr((string)($p['title'] ?? ''), 0, 45))
            . "\n   API: <b>" . fmt($apiP) . "</b> | Sotuv: <b>" . fmt($saleP) . "</b> so‘m";
    }
    $rows = [];
    $next = $res['meta']['next_cursor'] ?? null;
    if ($next !== null) $rows[] = [ib('Keyingi sahifa ▶️', "a:savsp:$serviceId:" . (int)$next)];
    $rows[] = [bk('a:savs')];
    show($txt, inline($rows));
}

function admin_sections(int $id): void
{
    $sec = $id ? row('SELECT * FROM sections WHERE id = ?', [$id]) : null;
    $btns = [];
    foreach (rows('SELECT * FROM sections WHERE parent_id = ? ORDER BY sort, id', [$id]) as $s) {
        $btns[] = rb($s, 'a:sec:' . $s['id'], ($s['active'] ? '' : '🚫 ') . $s['name']);
    }
    $rows = grid($btns, 2);
    $svc = rows('SELECT * FROM services WHERE section_id = ? ORDER BY sort, id', [$id]);
    foreach ($svc as $s) {
        $rows[] = [rb($s, 'a:e:services:' . $s['id'], ($s['active'] ? '' : '🚫 ') . ($s['api_id'] ? '' : '✋ ') . $s['name'] . ' - ' . fmt($s['price']))];
    }
    $rows[] = [ib('Bo‘lim', "a:new:sections:$id", 'success', '', '➕'), ib('Xizmat', "a:new:services:$id", 'success', '', '➕')];
    $rows[] = [ib('Bo‘limlarni boshqarish (CRUD)', "a:secm:$id", 'primary', '', '🛠')];
    if ($id) {
        $rows[] = [ib('API dan import', "a:imp:$id", 'primary', '', '📥'), ib('Narx %', "a:pct:$id", 'primary', '', '💹')];
        if ($svc) $rows[] = [ib('Hammasini yoqish', "a:sact:$id:1", '', '', '✅'), ib('Hammasini o‘chirish', "a:sact:$id:0", '', '', '🚫')];
        $rows[] = [ib('Bo‘limni tahrirlash', "a:e:sections:$id", '', '', '⚙️'), bk('a:sec:' . $sec['parent_id'])];
    } else {
        $rows[] = [bk('a:home')];
    }
    show("🗂 <b>Xizmatlar:</b> " . section_breadcrumb($sec)
        . "\n\nBo‘limga kirish uchun bosing, xizmatni tahrirlash uchun xizmatga bosing.\n✋ — API siz (qo‘lda bajariladi), 🚫 — o‘chirilgan", inline($rows));
}

function admin_sections_manage(int $id): void
{
    $sec = $id ? row('SELECT * FROM sections WHERE id = ?', [$id]) : null;
    $rows = [];
    foreach (rows('SELECT * FROM sections WHERE parent_id = ? ORDER BY sort, id', [$id]) as $s) {
        $rows[] = [
            rb($s, "a:e:sections:{$s['id']}", ($s['active'] ? '' : '🚫 ') . $s['name']),
            ib($s['active'] ? 'Faol' : 'Nofaol', "a:secact:{$s['id']}:$id", $s['active'] ? 'success' : 'danger', '', $s['active'] ? '✅' : '🚫'),
            ib('🗑', "a:del:sections:{$s['id']}:secm", 'danger'),
        ];
    }
    $rows[] = [ib('Yangi bo‘lim qo‘shish', "a:new:sections:$id:secm", 'success', '', '➕')];
    $rows[] = [ib('Xizmatlar daraxti', "a:sec:$id", '', '', '🗂'), bk($id && $sec ? 'a:secm:' . (int)$sec['parent_id'] : 'a:home')];
    show("📂 <b>Bo‘limlarni boshqarish:</b> " . section_breadcrumb($sec)
        . "\n\n• Bo‘lim nomini bosing — to‘liq tahrirlash (nom, emoji, tartib, rang, ichki bo‘limlar)"
        . "\n• ✅ / 🚫 — bir bosishda faollashtirish yoki o‘chirish"
        . "\n• 🗑 — bo‘limni o‘chirish", inline($rows));
}

function admin_delete(string $table, int $id, string $ret = ''): void
{
    if (!isset(adm_schema()[$table])) return;
    $r = row("SELECT * FROM `$table` WHERE id = ?", [$id]);
    if (!$r) return;
    if ($table === 'sections' && (val('SELECT COUNT(*) FROM sections WHERE parent_id = ?', [$id]) || val('SELECT COUNT(*) FROM services WHERE section_id = ?', [$id]))) {
        answer('❗️ Avval ichidagi bo‘lim va xizmatlarni o‘chiring', true);
        return;
    }
    if ($table === 'num_servers' && val('SELECT COUNT(*) FROM num_products WHERE server_id = ?', [$id])) { answer('❗️ Avval ichidagi raqam turlarini o‘chiring', true); return; }
    if ($table === 'providers' && val('SELECT COUNT(*) FROM services WHERE api_id = ?', [$id])) { answer('❗️ Bu provayderga ulangan xizmatlar bor. Avval ularni o‘chiring yoki boshqa provayderga o‘tkazing.', true); return; }
    if ($table === 'num_products') q('DELETE FROM num_stock WHERE product_id = ? AND sold_to IS NULL', [$id]);
    if ($table === 'providers') q('DELETE FROM provider_cache WHERE provider_id = ?', [$id]);
    q("DELETE FROM `$table` WHERE id = ?", [$id]);
    answer('🗑 O‘chirildi');
    if ($table === 'sections' && $ret === 'secm') {
        admin_sections_manage((int)$r['parent_id']);
        return;
    }
    admin_callback(adm_back($table, $r));
}

function admin_order_view(int $id): void
{
    $o = row('SELECT o.*, u.name, u.uid FROM orders o LEFT JOIN users u ON u.tg_id = o.user_id WHERE o.id = ?', [$id]);
    if (!$o) { answer('Topilmadi', true); return; }
    $prov = $o['api_id'] ? provider((int)$o['api_id']) : null;
    $final = in_array($o['status'], FINAL_STATUSES, true);
    $rows = [];
    if (!$final) {
        if ($o['provider_order'] !== '') $rows[] = [ib('Statusni yangilash', "a:ors:$id", 'primary', '', '🔄')];
        else $rows[] = [ib('API ga yuborish', "a:ory:$id", 'primary', '', '🔁')];
        $rows[] = [ib('Bajarildi', "a:orc:$id", 'success', '', '✅'), ib('Bekor + pulni qaytarish', "a:orr:$id", 'danger', '', '♻️')];
    }
    $rows[] = [ib('Foydalanuvchi', 'a:u:' . $o['user_id'], '', '', '👤'), bk('a:ords:0')];
    show("📦 <b>Buyurtma #{$o['id']}</b>\n\n👤 " . h($o['name']) . " (<code>{$o['user_id']}</code>)\n📦 " . h($o['service_name'])
        . "\n🔗 " . h($o['link']) . "\n🔢 {$o['quantity']} ta | 💰 " . fmt($o['price'])
        . "\n🔌 " . ($prov ? h($prov['name']) . ' — <code>' . h($o['provider_order'] ?: '—') . '</code>' : '✋ Qo‘lda')
        . "\n📊 " . status_label($o['status']) . ($o['remains'] ? " (qoldi: {$o['remains']})" : '') . "\n📅 " . h($o['created_at']), inline($rows));
}

function admin_user_card(int $tg): void
{
    $u = row('SELECT * FROM users WHERE tg_id = ?', [$tg]);
    if (!$u) return;
    $orders = row('SELECT COUNT(*) c, SUM(price) s FROM orders WHERE user_id = ?', [$tg]);
    show("👤 <b>" . h($u['name']) . "</b>" . ($u['username'] ? ' @' . h($u['username']) : '')
        . "\n🆔 TG: <code>{$u['tg_id']}</code> | Kabinet: <code>{$u['uid']}</code>\n📞 " . h($u['phone'] ?: '—') . ' | 🌐 ' . h($u['lang'] ?: '—')
        . "\n💳 Balans: <b>" . fmt($u['balance']) . "</b>\n💸 Kiritgan: <b>" . fmt($u['deposited']) . "</b>"
        . "\n👥 Referallar: {$u['ref_count']}" . ($u['referrer'] ? " | Taklif qilgan: <code>{$u['referrer']}</code>" : '')
        . "\n📦 Buyurtmalar: {$orders['c']} ta (" . fmt($orders['s']) . ")\n📅 " . h($u['created_at']) . "\n" . ($u['banned'] ? '🚫 <b>Bloklangan</b>' : '✅ Faol'),
        inline([
            [ib('Balans', "a:bal:$tg:+", 'success', '', '➕'), ib('Balans', "a:bal:$tg:-", 'danger', '', '➖')],
            [ib('Xabar yozish', "a:umsg:$tg", 'primary', '', '💬'), ib($u['banned'] ? 'Blokdan chiqarish' : 'Bloklash', "a:ban:$tg", $u['banned'] ? 'success' : 'danger', '', $u['banned'] ? '✅' : '🚫')],
            [bk('a:home')],
        ]));
}

function admin_payment(int $pid, bool $ok): void
{
    global $CBQ, $CHAT;
    $pay = row('SELECT * FROM payments WHERE id = ?', [$pid]);
    if (!$pay) return;
    if (!q("UPDATE payments SET status = ? WHERE id = ? AND status = 'pending'", [$ok ? 'approved' : 'rejected', $pid])->rowCount()) {
        answer('Bu to‘lov allaqachon ko‘rib chiqilgan', true);
        return;
    }
    $ul = val('SELECT lang FROM users WHERE tg_id = ?', [$pay['user_id']]) ?: 'uz';
    if ($ok) {
        add_balance($pay['user_id'], (float)$pay['amount'], true);
        send($pay['user_id'], t('pay_approved', ['amount' => fmt($pay['amount'])], $ul));
    } else {
        send($pay['user_id'], t('pay_rejected', [], $ul));
    }
    answer($ok ? '✅ Tasdiqlandi' : '❌ Rad etildi');
    if ($CBQ && isset($CBQ['message']['caption'])) {
        tg('editMessageCaption', ['chat_id' => $CHAT, 'message_id' => $CBQ['message']['message_id'],
            'caption' => $CBQ['message']['caption'] . "\n\n" . ($ok ? '✅ TASDIQLANDI' : '❌ RAD ETILDI')]);
    } else {
        admin_callback('a:pays');
    }
}

// Nom boshidagi oddiy emojini ajratadi: "👥 Obunachilar" -> ['👥', 'Obunachilar']
function split_icon(string $name): array
{
    if (preg_match('~^([\p{So}\p{Sk}\x{200D}\x{FE0F}\x{1F1E6}-\x{1F1FF}\x{1F3FB}-\x{1F3FF}\x{20E3}#*0-9]{1,12}?)\s+(.+)$~u', $name, $m) && preg_match('~[\p{So}\x{1F1E6}-\x{1F1FF}]~u', $m[1])) {
        return [$m[1], $m[2]];
    }
    return ['', $name];
}

// =====================================================================
//                    ADMIN YUBORGAN MA'LUMOTLAR (STEP)
// Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
// =====================================================================
function admin_step(array $m): void
{
    global $U, $CHAT;
    $d = step_data();
    $text = trim($m['text'] ?? '');
    switch ($U['step']) {
        case 'adm:bt':
            if ($text === '') { send($CHAT, '❗️ Matn yuboring'); return; }
            [$ic, $clean] = split_icon($text);
            $f = ['text_' . $d['lang'] => mb_substr($clean, 0, 120)];
            if ($ic !== '') $f['icon'] = $ic;
            save_btn($d['key'], $f);
            done();
            admin_btn_view($d['key']);
            return;

        case 'adm:bi':
            save_btn($d['key'], ['icon' => $text === '-' ? '' : mb_substr($text, 0, 8)]);
            done();
            admin_btn_view($d['key']);
            return;

        case 'adm:emoji':
            $e = first_custom_emoji($m);
            if (!$e) { send($CHAT, '❗️ Premium emoji topilmadi. Premium akkauntdan premium emoji yuboring yoki ID raqamini yozing (masalan: <code>5985596818912712352 ✅</code>).'); return; }
            [$eid, $plain] = $e;
            if ($d['kind'] === 'btn') {
                $f = ['emoji_id' => $eid];
                if ($plain !== '') $f['icon'] = $plain;
                save_btn($d['key'], $f);
                done("✅ Premium emoji qo‘yildi: <code>$eid</code>");
                admin_btn_view($d['key']);
            } else {
                if ($plain !== '') q("UPDATE `{$d['table']}` SET emoji_id = ?, icon = ? WHERE id = ?", [$eid, $plain, $d['id']]);
                else q("UPDATE `{$d['table']}` SET emoji_id = ? WHERE id = ?", [$eid, $d['id']]);
                done("✅ Premium emoji qo‘yildi: <code>$eid</code>");
                admin_edit_view($d['table'], $d['id']);
            }
            return;

        case 'adm:text':
            $html = msg_html($m);
            if ($html === '') { send($CHAT, '❗️ Matn yuboring'); return; }
            q('REPLACE INTO texts (tkey, lang, body) VALUES (?, ?, ?)', [$d['key'], $d['lang'], $html]);
            done();
            admin_text_view($d['key'], $d['lang']);
            return;

        case 'adm:field':
            $sch = adm_schema()[$d['table']] ?? null;
            if (!$sch) { done(); return; }
            [, $type] = $sch['fields'][$d['field']];
            if ($type === 'html') $v = msg_html($m);
            elseif ($type === 'int') { if (!preg_match('~^-?\d+$~', $text)) { send($CHAT, '❗️ Butun son yuboring'); return; } $v = (int)$text; }
            elseif ($type === 'num') { $text = str_replace([' ', ','], ['', '.'], $text); if (!is_numeric($text)) { send($CHAT, '❗️ Son yuboring'); return; } $v = (float)$text; }
            elseif ($type === 'icon') { $v = $text === '-' ? '' : mb_substr($text, 0, 8); }
            else { $v = $text === '-' ? '' : $text; }
            if ($d['field'] === 'url' && $v !== '' && !preg_match('~^(https?|tg)://~', $v)) { send($CHAT, '❗️ Havola https:// bilan boshlanishi kerak'); return; }
            q("UPDATE `{$d['table']}` SET `{$d['field']}` = ? WHERE id = ?", [$v, $d['id']]);
            // Narx qo'lda o'zgartirilsa — avto narxni o'chiramiz
            if ($d['table'] === 'services' && $d['field'] === 'price') q('UPDATE services SET auto_price = 0 WHERE id = ?', [$d['id']]);
            if ($d['table'] === 'providers') q('DELETE FROM provider_cache WHERE provider_id = ?', [$d['id']]);
            done();
            admin_edit_view($d['table'], $d['id']);
            return;

        case 'adm:new':
            if ($text === '') { send($CHAT, '❗️ Nom yuboring'); return; }
            $t = $d['table'];
            $sch = adm_schema()[$t];
            [$ic, $name] = !empty($sch['styled']) ? split_icon($text) : ['', $text];
            $cols = ['name' => $name];
            if (!empty($sch['styled'])) { $cols['icon'] = $ic; $cols['style'] = in_array($t, ['pay_methods'], true) ? 'success' : 'primary'; }
            if ($sch['parent']) $cols[$sch['parent']] = $d['parent'];
            if ($t === 'services') $cols['auto_price'] = 0;
            q("INSERT INTO `$t` (`" . implode('`,`', array_keys($cols)) . "`) VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")", array_values($cols));
            $id = (int)db()->lastInsertId();
            done('✅ Qo‘shildi. Qolgan ma’lumotlarni to‘ldiring 👇');
            if ($t === 'sections') {
                if (($d['ret'] ?? '') === 'secm') admin_sections_manage((int)$d['parent']);
                else admin_sections((int)$d['parent']);
            } else {
                admin_edit_view($t, $id);
            }
            return;

        case 'adm:pvn':
            $lines = array_values(array_filter(array_map('trim', explode("\n", $m['text'] ?? ''))));
            if (count($lines) < 3 || !preg_match('~^https?://~', $lines[1])) { send($CHAT, '❗️ 3 qator kerak: nom, URL, kalit'); return; }
            $prov = ['id' => 0, 'name' => $lines[0], 'url' => $lines[1], 'api_key' => $lines[2]];
            $b = smm($prov, ['action' => 'balance']);
            if (!isset($b['balance'])) { send($CHAT, "❌ Panel javob bermadi yoki kalit noto‘g‘ri:\n<code>" . h(mb_substr(json_encode($b, JSON_UNESCAPED_UNICODE), 0, 300)) . "</code>\n\nQayta yuboring yoki /cancel"); return; }
            $cur = (string)($b['currency'] ?? '');
            if (!empty($d['uz'])) {
                q('INSERT INTO providers (name, url, api_key, usd_rate) VALUES (?, ?, ?, 1)', [$lines[0], $lines[1], $lines[2]]);
                $id = (int)db()->lastInsertId();
                done("✅ O‘zbek provayder ulandi (narxlar so‘mda)!\n💰 Balans: <b>" . h($b['balance']) . ' ' . h($cur) . '</b>');
                admin_edit_view('providers', $id);
                return;
            }
            set_step('adm:pvn_rate', [
                'name' => $lines[0], 'url' => $lines[1], 'key' => $lines[2],
                'bal' => (string)$b['balance'], 'cur' => $cur,
            ]);
            prompt("💱 Provayder valyuta kursini kiriting (1 birlik = ? so‘m):\nMasalan: <code>12800</code>" . ($cur !== '' ? "\n\n<i>Panel valyutasi: " . h($cur) . "</i>" : ''));
            return;

        case 'adm:pvn_rate':
            $v = str_replace([' ', ','], ['', '.'], $text);
            if (!is_numeric($v) || (float)$v <= 0) { send($CHAT, '❗️ Musbat son yuboring (masalan: <code>12800</code>)'); return; }
            $rate = (float)$v;
            q('INSERT INTO providers (name, url, api_key, usd_rate) VALUES (?, ?, ?, ?)', [$d['name'], $d['url'], $d['key'], $rate]);
            $id = (int)db()->lastInsertId();
            done("✅ Provayder ulandi (kurs: <b>" . fmt($rate) . "</b>)!\n💰 Balans: <b>" . h($d['bal'] ?? '') . ' ' . h($d['cur'] ?? '') . '</b>');
            admin_edit_view('providers', $id);
            return;

        case 'adm:savt':
            if ($text === '-') {
                set_setting('savdolar_token', '');
                done('🗑 Token o‘chirildi');
                admin_savdolar();
                return;
            }
            if ($text === '' || strlen($text) < 10 || preg_match('~\s~', $text)) {
                send($CHAT, '❗️ To‘g‘ri API token yuboring (masalan: <code>sav_live_...</code>) yoki /cancel');
                return;
            }
            $prevTok = setting('savdolar_token');
            set_setting('savdolar_token', $text);
            $b = savdolar_req('GET', '/balance');
            if (empty($b['ok'])) {
                set_setting('savdolar_token', $prevTok);
                $errT = h((string)($b['error']['title'] ?? 'Token noto‘g‘ri'));
                $errD = h((string)($b['error']['description'] ?? 'Tekshirib qayta yuboring'));
                send($CHAT, "❌ <b>$errT</b>\n$errD\n\nQayta yuboring yoki /cancel");
                return;
            }
            if (!empty($m['message_id'])) tg('deleteMessage', ['chat_id' => $CHAT, 'message_id' => $m['message_id']]);
            done("✅ Savdolar API token saqlandi!\n💰 Balans: <b>" . fmt((int)($b['data']['amount'] ?? 0)) . " so‘m</b>");
            admin_savdolar();
            return;

        case 'adm:savm':
            $v = str_replace([' ', ','], ['', '.'], $text);
            if (!is_numeric($v) || (float)$v < 0) { send($CHAT, '❗️ 0 yoki musbat son yuboring (masalan: <code>10</code>)'); return; }
            set_setting('savdolar_markup', (string)(float)$v);
            done();
            admin_savdolar();
            return;

        case 'adm:api':
            $prov = provider((int)$d['pid']);
            $ids = [];
            foreach (preg_split('~[\s,]+~', $text, -1, PREG_SPLIT_NO_EMPTY) as $x) {
                if (preg_match('~^(\d+)-(\d+)$~', $x, $mm) && $mm[2] - $mm[1] <= 500) $ids = array_merge($ids, range((int)$mm[1], (int)$mm[2]));
                elseif (ctype_digit($x)) $ids[] = (int)$x;
            }
            if (!$ids || !$prov) { send($CHAT, '❗️ ID yuboring'); return; }
            $list = provider_services($prov, true);
            if ($list === null) { send($CHAT, '❌ API dan xizmatlar olinmadi'); return; }
            $by = [];
            foreach ($list as $s) $by[(string)$s['service']] = $s;
            $added = 0;
            $miss = [];
            foreach ($ids as $pid) {
                if (!isset($by[(string)$pid])) { $miss[] = $pid; continue; }
                if (import_service($prov, $by[(string)$pid], (int)$d['sec'])) $added++;
            }
            done("✅ Qo‘shildi: $added ta" . ($miss ? "\n❗️ Topilmadi: " . h(implode(', ', array_slice($miss, 0, 50))) : ''));
            admin_sections((int)$d['sec']);
            return;

        case 'adm:pct':
            $x = (float)str_replace(',', '.', $text);
            if (!is_numeric(str_replace(',', '.', $text)) || $x <= -100) { send($CHAT, '❗️ Son yuboring, masalan 10 yoki -5'); return; }
            $ids = [(int)$d['sec']];
            for ($i = 0; $i < count($ids); $i++) foreach (rows('SELECT id FROM sections WHERE parent_id = ?', [$ids[$i]]) as $c) $ids[] = (int)$c['id'];
            $n = q('UPDATE services SET price = ROUND(price * ?), auto_price = 0 WHERE section_id IN (' . implode(',', $ids) . ')', [1 + $x / 100])->rowCount();
            done("✅ $n ta xizmat narxi " . ($x > 0 ? '+' : '') . "$x% o‘zgartirildi");
            admin_sections((int)$d['sec']);
            return;

        case 'adm:stock':
            $lines = array_filter(array_map('trim', explode("\n", $m['text'] ?? '')));
            foreach ($lines as $l) q('INSERT INTO num_stock (product_id, content) VALUES (?, ?)', [$d['pid'], $l]);
            done('✅ ' . count($lines) . ' ta raqam qo‘shildi');
            admin_edit_view('num_products', $d['pid']);
            return;

        case 'adm:ch':
            $chatId = null;
            $url = '';
            if (isset($m['forward_origin']['chat']['id'])) $chatId = $m['forward_origin']['chat']['id'];
            elseif (isset($m['forward_from_chat']['id'])) $chatId = $m['forward_from_chat']['id'];
            elseif (preg_match('~^(?:https://t\.me/)?@?([A-Za-z][A-Za-z0-9_]{3,})$~', $text, $mm)) $chatId = '@' . $mm[1];
            elseif (preg_match('~^(-100\d+)\s+(https://\S+)$~', $text, $mm)) { $chatId = $mm[1]; $url = $mm[2]; }
            if (!$chatId) { send($CHAT, '❗️ Format noto‘g‘ri'); return; }
            $info = tg('getChat', ['chat_id' => $chatId]);
            if (!$info['ok']) { send($CHAT, '❌ Kanal topilmadi. Bot kanalga admin qilinganini tekshiring.'); return; }
            $c = $info['result'];
            if ($url === '') {
                if (!empty($c['username'])) $url = 'https://t.me/' . $c['username'];
                elseif (!empty($c['invite_link'])) $url = $c['invite_link'];
                else $url = tg('exportChatInviteLink', ['chat_id' => $c['id']])['result'] ?? '';
            }
            if ($url === '') { send($CHAT, '❌ Taklif havolasini olib bo‘lmadi. <code>-100... https://t.me/+...</code> ko‘rinishida yuboring.'); return; }
            q('INSERT INTO channels (chat_id, name, url, check_sub, style) VALUES (?, ?, ?, 1, ?)', [(string)$c['id'], $c['title'] ?? 'Kanal', $url, '']);
            $id = (int)db()->lastInsertId();
            done('✅ Qo‘shildi: ' . h($c['title'] ?? ''));
            admin_edit_view('channels', $id);
            return;

        case 'adm:lnk':
            if (!preg_match('~^(.+?)\s*\|\s*(https?://\S+)$~u', $text, $mm)) { send($CHAT, '❗️ Format: <code>Nomi | https://...</code>'); return; }
            [$ic, $name] = split_icon(trim($mm[1]));
            q("INSERT INTO channels (chat_id, name, icon, url, check_sub) VALUES ('', ?, ?, ?, 0)", [$name, $ic, $mm[2]]);
            $id = (int)db()->lastInsertId();
            done('✅ Havola qo‘shildi');
            admin_edit_view('channels', $id);
            return;

        case 'adm:ordf':
            $id = (int)preg_replace('~\D~', '', $text);
            if (!row('SELECT id FROM orders WHERE id = ?', [$id])) { send($CHAT, '❌ Topilmadi'); return; }
            done('🔎 Topildi');
            admin_order_view($id);
            return;

        case 'adm:user':
            $uname = ltrim($text, '@');
            $id = (int)preg_replace('~\D~', '', $text);
            $tg = val('SELECT tg_id FROM users WHERE tg_id = ? OR uid = ? OR (username <> \'\' AND username = ?) LIMIT 1', [$id, $id, $uname]);
            if (!$tg) { send($CHAT, '❌ Foydalanuvchi topilmadi'); return; }
            done('👤 Topildi');
            admin_user_card((int)$tg);
            return;

        case 'adm:bal':
            $text = str_replace([' ', ','], ['', '.'], $text);
            if (!is_numeric($text) || $text <= 0) { send($CHAT, '❗️ Musbat son yuboring'); return; }
            $amount = (float)$text * ($d['sign'] === '+' ? 1 : -1);
            add_balance($d['tg'], $amount);
            $ul = val('SELECT lang FROM users WHERE tg_id = ?', [$d['tg']]) ?: 'uz';
            if ($amount > 0) send($d['tg'], t('pay_approved', ['amount' => fmt($amount)], $ul));
            done('✅ Balans o‘zgartirildi: ' . ($amount > 0 ? '+' : '') . fmt($amount));
            admin_user_card((int)$d['tg']);
            return;

        case 'adm:umsg':
            $r = tg('copyMessage', ['chat_id' => $d['tg'], 'from_chat_id' => $CHAT, 'message_id' => $m['message_id']]);
            done($r['ok'] ? '✅ Yuborildi' : '❌ Yuborilmadi (botni bloklagan bo‘lishi mumkin)');
            admin_user_card((int)$d['tg']);
            return;

        case 'adm:bc':
            done('⏳ Yuborilmoqda...');
            $ok = $fail = 0;
            $last = 0;
            do {
                $batch = rows('SELECT uid, tg_id FROM users WHERE uid > ? AND banned = 0 ORDER BY uid LIMIT 500', [$last]);
                foreach ($batch as $r) {
                    $res = tg('copyMessage', ['chat_id' => $r['tg_id'], 'from_chat_id' => $CHAT, 'message_id' => $m['message_id']], null, false);
                    $res['ok'] ? $ok++ : $fail++;
                    usleep(40000);
                }
                if ($batch) $last = (int)end($batch)['uid'];
            } while (count($batch) === 500);
            send($CHAT, "📢 <b>Yuborildi!</b>\n\n✅ Muvaffaqiyatli: $ok\n❌ Xato (bloklagan): $fail");
            return;

        case 'adm:set':
            $k = $d['k'];
            if (in_array($k, ['ref_bonus', 'min_deposit', 'max_deposit'], true) && !is_numeric(str_replace(',', '.', $text))) { send($CHAT, '❗️ Son yuboring'); return; }
            if ($k === 'extra_admins' && $text !== '-' && !preg_match('~^[\d\s,]+$~', $text)) { send($CHAT, '❗️ Faqat ID raqamlar, vergul bilan'); return; }
            set_setting($k, $text === '-' ? '' : ($k === 'bot_username' ? ltrim($text, '@') : $text));
            done();
            admin_callback('a:set');
            return;
    }
    done();
}
// Muallif: @SardorbekJumayev | CheapSMM Bot

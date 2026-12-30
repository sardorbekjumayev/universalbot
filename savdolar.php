<?php
/**
 * Savdolar API v1 integratsiyasi ("Arzon obunalar")
 * Kontrakt: https://apishop.nexa.uz/docs | https://apishop.nexa.uz/terms
 */

const SAVDOLAR_BASE_URL = 'https://apishop.nexa.uz/v1';

function savdolar_token(): string
{
    $dbTok = trim((string)setting('savdolar_token'));
    if ($dbTok !== '') return $dbTok;
    $t = getenv('SAVDOLAR_API_TOKEN');
    if ($t === false || $t === '') $t = $_ENV['SAVDOLAR_API_TOKEN'] ?? ($_SERVER['SAVDOLAR_API_TOKEN'] ?? '');
    return trim((string)$t);
}

function savdolar_hidden_services(): array
{
    $j = json_decode((string)setting('savdolar_hidden'), true);
    return is_array($j) ? $j : [];
}

function savdolar_ensure_table(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    db()->exec("CREATE TABLE IF NOT EXISTS savdolar_orders (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function savdolar_resale_price(int $apiAmountUzs): int
{
    $markup = max(0.0, (float)setting('savdolar_markup'));
    return (int)round($apiAmountUzs * (1 + $markup / 100));
}

function savdolar_req(string $method, string $path, ?array $body = null, ?string $rawJson = null, ?string $idempotencyKey = null): array
{
    $token = savdolar_token();
    if ($token === '') {
        return [
            'ok' => false, 'http' => 0, 'timed_out' => false, 'retry_after' => 0,
            'data' => null, 'meta' => [], 'request_id' => '',
            'error' => ['code' => 'AUTH_REQUIRED', 'title' => 'API token sozlanmagan', 'description' => 'Serverda SAVDOLAR_API_TOKEN muhit o‘zgaruvchisi kiritilmagan.', 'retryable' => false],
        ];
    }

    $payload = $rawJson;
    if ($payload === null && $body !== null) {
        $payload = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    $headers = [
        'Authorization: Bearer ' . $token,
        'Accept: application/json',
    ];
    if ($payload !== null) $headers[] = 'Content-Type: application/json';
    if ($idempotencyKey !== null && $idempotencyKey !== '') $headers[] = 'Idempotency-Key: ' . $idempotencyKey;

    if (!empty($GLOBALS['SAVDOLAR_TRANSPORT']) && is_callable($GLOBALS['SAVDOLAR_TRANSPORT'])) {
        $resp = ($GLOBALS['SAVDOLAR_TRANSPORT'])($method, SAVDOLAR_BASE_URL . $path, $headers, $payload);
        $http = (int)($resp['http'] ?? 0);
        $raw = (string)($resp['body'] ?? '');
        $errno = (int)($resp['errno'] ?? 0);
        $cerr = (string)($resp['error'] ?? '');
        $retryAfter = (int)($resp['retry_after'] ?? 0);
    } else {
        $ch = curl_init(SAVDOLAR_BASE_URL . $path);
        $retryAfter = 0;
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'UniversalBot-Savdolar/1.0',
            CURLOPT_HEADERFUNCTION => function ($ch, string $hLine) use (&$retryAfter): int {
                if (stripos($hLine, 'Retry-After:') === 0) {
                    $retryAfter = max(0, (int)trim(substr($hLine, 12)));
                }
                return strlen($hLine);
            },
        ]);
        if ($payload !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        $raw = (string)curl_exec($ch);
        $errno = curl_errno($ch);
        $cerr = curl_error($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    }

    $timedOut = ($errno === CURLE_OPERATION_TIMEDOUT || $errno === CURLE_COULDNT_CONNECT || $http === 0);
    $json = $raw !== '' ? json_decode($raw, true) : null;

    if (!is_array($json)) {
        error_log("Savdolar API [$method $path] http=$http errno=$errno err=$cerr");
        return [
            'ok' => false, 'http' => $http, 'timed_out' => $timedOut, 'retry_after' => $retryAfter,
            'data' => null, 'meta' => [], 'request_id' => '',
            'error' => [
                'code' => $timedOut ? 'TIMEOUT' : 'UPSTREAM_UNAVAILABLE',
                'title' => 'Xizmat vaqtincha javob bermayapti',
                'description' => 'So‘rov natijasi aniqlanmadi. Qayta tekshirilmoqda.',
                'retryable' => true,
            ],
        ];
    }

    $reqId = (string)($json['request_id'] ?? '');
    if (empty($json['ok'])) {
        $err = is_array($json['error'] ?? null) ? $json['error'] : [];
        error_log("Savdolar API error [$method $path] http=$http code=" . ($err['code'] ?? '?') . " request_id=$reqId");
        return [
            'ok' => false, 'http' => $http, 'timed_out' => $timedOut, 'retry_after' => $retryAfter,
            'data' => null, 'meta' => $json['meta'] ?? [], 'request_id' => $reqId,
            'error' => $err,
        ];
    }

    return [
        'ok' => true, 'http' => $http, 'timed_out' => false, 'retry_after' => $retryAfter,
        'data' => $json['data'] ?? null, 'meta' => $json['meta'] ?? [], 'request_id' => $reqId,
        'error' => null,
    ];
}

function savdolar_status_label(string $status): string
{
    $map = [
        'intent' => '⏳ Tayyorlanmoqda',
        'pending_recovery' => '🔄 Holat aniqlanmoqda',
        'queued' => '⏳ Navbatda',
        'processing' => '🔄 Bajarilmoqda',
        'review_required' => '🔎 Tekshirilmoqda',
        'pending_delivery' => '📦 Yetkazish kutilmoqda',
        'activation_required' => '🔑 Aktivatsiya ma’lumoti kerak',
        'activating' => '⚙️ Aktivatsiya qilinmoqda',
        'completed' => '✅ Bajarildi',
        'failed' => '❌ Bajarilmadi',
        'cancelled' => '🚫 Bekor qilindi',
    ];
    return $map[$status] ?? $status;
}

function savdolar_warranty_label(string $w): string
{
    return $w === 'partial' ? 'Qisman kafolat' : 'Kafolatsiz';
}

function savdolar_delivery_label(string $t): string
{
    return $t === 'activation' ? 'Akkauntga aktivatsiya' : 'Tayyor ma’lumot (login/kalit/havola)';
}

function savdolar_refund_user_once(int $localId): bool
{
    savdolar_ensure_table();
    $ord = row('SELECT id, user_id, accepted_price_uzs, user_debited, user_refunded FROM savdolar_orders WHERE id = ?', [$localId]);
    if (!$ord || !$ord['user_debited'] || $ord['user_refunded']) return false;
    $updated = q('UPDATE savdolar_orders SET user_refunded = 1 WHERE id = ? AND user_debited = 1 AND user_refunded = 0', [$localId])->rowCount();
    if ($updated === 1) {
        add_balance($ord['user_id'], (int)$ord['accepted_price_uzs']);
        return true;
    }
    return false;
}

function savdolar_apply_order_payload(int $localId, array $data): array
{
    savdolar_ensure_table();
    $status = (string)($data['status'] ?? 'queued');
    $charged = !empty($data['charged']) ? 1 : 0;
    $refunded = !empty($data['refunded']) ? 1 : 0;
    $delivAvail = !empty($data['delivery_available']) ? 1 : 0;
    $svId = (string)($data['id'] ?? '');
    $errTxt = '';
    if (!empty($data['error']) && is_array($data['error'])) {
        $errTxt = (string)(($data['error']['title'] ?? '') . ': ' . ($data['error']['description'] ?? ''));
    }

    q('UPDATE savdolar_orders SET savdolar_order_id = ?, status = ?, charged = ?, refunded = ?, delivery_available = ?, last_error = ? WHERE id = ?', [
        $svId, $status, $charged, $refunded, $delivAvail, $errTxt, $localId,
    ]);

    // Faqat aniq tasdiqlangan qaytarish yoki yechilmagan terminal xatolikda foydalanuvchiga pul qaytariladi
    if (in_array($status, ['failed', 'cancelled'], true) && ($refunded === 1 || $charged === 0)) {
        savdolar_refund_user_once($localId);
    }

    return row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]);
}

function savdolar_is_uncertain(array $res): bool
{
    return !empty($res['timed_out']) || $res['http'] === 0 || $res['http'] >= 500 || $res['http'] === 429;
}

function savdolar_recover_order(int $localId): array
{
    savdolar_ensure_table();
    $ord = row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]);
    if (!$ord) return ['ok' => false, 'error' => ['title' => 'Topilmadi', 'description' => 'Buyurtma topilmadi']];

    if ($ord['savdolar_order_id'] !== '') {
        $res = savdolar_req('GET', '/orders/' . rawurlencode($ord['savdolar_order_id']));
        if ($res['ok'] && is_array($res['data'])) {
            $ord = savdolar_apply_order_payload($localId, $res['data']);
            return ['ok' => true, 'order' => $ord];
        }
        return ['ok' => false, 'order' => $ord, 'error' => $res['error'] ?? []];
    }

    // Avval ayni Idempotency-Key bilan lookup qilamiz — yangi kalit yaratmaymiz!
    $lkp = savdolar_req('GET', '/orders/lookup?idempotency_key=' . rawurlencode($ord['idempotency_key']));
    if ($lkp['ok'] && is_array($lkp['data']) && !empty($lkp['data']['id'])) {
        $ord = savdolar_apply_order_payload($localId, $lkp['data']);
        return ['ok' => true, 'order' => $ord];
    }

    $lkpCode = (string)($lkp['error']['code'] ?? '');
    if ($lkp['http'] === 404 || $lkpCode === 'NOT_FOUND') {
        // Hali qabul qilinmagan bo'lsa, AYNAN O'SHA kalit va JSON bilan qayta yuboramiz
        $retry = savdolar_req('POST', '/orders', null, $ord['order_request_json'], $ord['idempotency_key']);
        if ($retry['ok'] && is_array($retry['data'])) {
            $ord = savdolar_apply_order_payload($localId, $retry['data']);
            return ['ok' => true, 'order' => $ord];
        }
        if (savdolar_is_uncertain($retry)) {
            q("UPDATE savdolar_orders SET status = 'pending_recovery' WHERE id = ? AND status IN ('intent','pending_recovery')", [$localId]);
            return ['ok' => false, 'uncertain' => true, 'order' => row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]), 'error' => $retry['error'] ?? []];
        }
        $rcode = (string)($retry['error']['code'] ?? '');
        if ($rcode === 'ORDER_IN_PROGRESS' || $rcode === 'IDEMPOTENCY_CONFLICT') {
            q("UPDATE savdolar_orders SET status = 'pending_recovery', last_error = ? WHERE id = ?", [($retry['error']['description'] ?? $rcode), $localId]);
            return ['ok' => false, 'uncertain' => true, 'order' => row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]), 'error' => $retry['error'] ?? []];
        }
        // Aniq pre-order rad etish (QUOTE_EXPIRED, PRICE_CHANGED, PRODUCT_UNAVAILABLE, INSUFFICIENT_BALANCE, ...)
        $errMsg = (string)(($retry['error']['title'] ?? $rcode) . ': ' . ($retry['error']['description'] ?? ''));
        q("UPDATE savdolar_orders SET status = 'failed', last_error = ? WHERE id = ?", [$errMsg, $localId]);
        savdolar_refund_user_once($localId);
        return ['ok' => false, 'uncertain' => false, 'order' => row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]), 'error' => $retry['error'] ?? []];
    }

    // Lookup ham timeout/5xx bersa — noaniq holatda qoldiramiz, pul qaytarmaymiz
    q("UPDATE savdolar_orders SET status = 'pending_recovery' WHERE id = ? AND status = 'intent'", [$localId]);
    return ['ok' => false, 'uncertain' => true, 'order' => row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]), 'error' => $lkp['error'] ?? []];
}

function savdolar_create_and_submit(int $userId, array $product, array $quote): array
{
    savdolar_ensure_table();
    $quotedPrice = (int)($quote['price']['amount'] ?? 0);
    $acceptedPrice = savdolar_resale_price($quotedPrice);
    $merchantOrderId = 'mo-' . bin2hex(random_bytes(12));
    $idempotencyKey = 'ik-' . bin2hex(random_bytes(16));
    $orderJson = json_encode([
        'quote_id' => (string)$quote['id'],
        'customer_reference' => $merchantOrderId,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    // Tarmoq so'rovidan OLDIN bazaga yozamiz
    q('INSERT INTO savdolar_orders (merchant_order_id, user_id, product_id, product_title, delivery_type, quote_id, quoted_price_uzs, accepted_price_uzs, idempotency_key, order_request_json, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
        $merchantOrderId, $userId, (int)$product['id'], mb_substr((string)($product['title'] ?? ''), 0, 250),
        (string)($product['delivery_type'] ?? ''), (string)$quote['id'], $quotedPrice, $acceptedPrice,
        $idempotencyKey, $orderJson, 'intent',
    ]);
    $localId = (int)db()->lastInsertId();

    if (!take_balance($userId, $acceptedPrice)) {
        q("UPDATE savdolar_orders SET status = 'cancelled', last_error = 'LOCAL_INSUFFICIENT_BALANCE' WHERE id = ?", [$localId]);
        return ['ok' => false, 'code' => 'LOCAL_INSUFFICIENT_BALANCE', 'accepted_price' => $acceptedPrice];
    }
    q('UPDATE savdolar_orders SET user_debited = 1 WHERE id = ?', [$localId]);

    $res = savdolar_req('POST', '/orders', null, $orderJson, $idempotencyKey);
    if ($res['ok'] && is_array($res['data'])) {
        $ord = savdolar_apply_order_payload($localId, $res['data']);
        return ['ok' => true, 'order' => $ord];
    }

    $code = (string)($res['error']['code'] ?? '');
    if (savdolar_is_uncertain($res) || $code === 'ORDER_IN_PROGRESS' || $code === 'IDEMPOTENCY_CONFLICT') {
        return savdolar_recover_order($localId);
    }

    // Aniq pre-order rad etish (QUOTE_EXPIRED, PRICE_CHANGED, PRODUCT_UNAVAILABLE, INSUFFICIENT_BALANCE, MAINTENANCE, ...)
    $errMsg = (string)(($res['error']['title'] ?? $code) . ': ' . ($res['error']['description'] ?? ''));
    q("UPDATE savdolar_orders SET status = 'failed', last_error = ? WHERE id = ?", [$errMsg, $localId]);
    savdolar_refund_user_once($localId);
    return ['ok' => false, 'uncertain' => false, 'order' => row('SELECT * FROM savdolar_orders WHERE id = ?', [$localId]), 'error' => $res['error'] ?? []];
}

function savdolar_send_activation(int $localId, int $userId, string $identifier): array
{
    savdolar_ensure_table();
    $ord = row('SELECT * FROM savdolar_orders WHERE id = ? AND user_id = ?', [$localId, $userId]);
    if (!$ord) return ['ok' => false, 'error' => ['title' => 'Topilmadi', 'description' => 'Buyurtma topilmadi']];
    if ($ord['savdolar_order_id'] === '' || $ord['status'] !== 'activation_required') {
        return ['ok' => false, 'error' => ['title' => 'Aktivatsiya kutilmayapti', 'description' => 'Buyurtma holati: ' . savdolar_status_label($ord['status'])]];
    }
    $locked = q("UPDATE savdolar_orders SET activation_sent = 1, activation_identifier = ? WHERE id = ? AND user_id = ? AND activation_sent = 0", [$identifier, $localId, $userId])->rowCount();
    if ($locked !== 1) {
        return ['ok' => false, 'error' => ['title' => 'Allaqachon yuborilgan', 'description' => 'Aktivatsiya ma’lumoti avval yuborilgan. Holatni yangilang.']];
    }

    $res = savdolar_req('POST', '/orders/' . rawurlencode($ord['savdolar_order_id']) . '/activation', ['activation_identifier' => $identifier]);
    if ($res['ok'] && is_array($res['data'])) {
        $ord = savdolar_apply_order_payload($localId, $res['data']);
        return ['ok' => true, 'order' => $ord];
    }
    if (savdolar_is_uncertain($res)) {
        // Timeoutda qayta yubormaymiz — holatni yangilab ko'ramiz
        return ['ok' => false, 'uncertain' => true, 'order' => $ord, 'error' => ['title' => 'Tekshirilmoqda', 'description' => 'So‘rov timeout bo‘ldi. Qayta yubormang, buyurtma holatini yangilang.']];
    }
    return ['ok' => false, 'order' => $ord, 'error' => $res['error'] ?? []];
}

function savdolar_cancel_order(int $localId, int $userId): array
{
    savdolar_ensure_table();
    $ord = row('SELECT * FROM savdolar_orders WHERE id = ? AND user_id = ?', [$localId, $userId]);
    if (!$ord || $ord['savdolar_order_id'] === '') {
        return ['ok' => false, 'error' => ['title' => 'Bekor qilib bo‘lmaydi', 'description' => 'Buyurtma topilmadi']];
    }
    $res = savdolar_req('POST', '/orders/' . rawurlencode($ord['savdolar_order_id']) . '/cancel', []);
    if ($res['ok'] && is_array($res['data'])) {
        $ord = savdolar_apply_order_payload($localId, $res['data']);
        return ['ok' => true, 'order' => $ord];
    }
    return ['ok' => false, 'order' => $ord, 'error' => $res['error'] ?? []];
}

function savdolar_fetch_delivery(int $localId, int $userId): array
{
    savdolar_ensure_table();
    $ord = row('SELECT * FROM savdolar_orders WHERE id = ? AND user_id = ?', [$localId, $userId]);
    if (!$ord || $ord['savdolar_order_id'] === '') {
        return ['ok' => false, 'error' => ['title' => 'Topilmadi', 'description' => 'Buyurtma topilmadi']];
    }
    if ($ord['status'] !== 'completed') {
        $rec = savdolar_recover_order($localId);
        if (!empty($rec['order'])) $ord = $rec['order'];
    }
    if ($ord['status'] !== 'completed') {
        return ['ok' => false, 'error' => ['title' => 'Hali yakunlanmagan', 'description' => 'Yetkazish ma’lumotlari faqat bajarilgan buyurtmalar uchun ochiladi.']];
    }
    $res = savdolar_req('GET', '/orders/' . rawurlencode($ord['savdolar_order_id']) . '/delivery');
    if ($res['ok'] && is_array($res['data'])) {
        return ['ok' => true, 'delivery' => $res['data'], 'order' => $ord];
    }
    return ['ok' => false, 'order' => $ord, 'error' => $res['error'] ?? []];
}

function savdolar_sync_pending(bool $notify = true): int
{
    if (savdolar_token() === '') return 0;
    savdolar_ensure_table();
    $list = rows("SELECT * FROM savdolar_orders WHERE status IN ('intent','pending_recovery','queued','processing','review_required','pending_delivery','activation_required','activating') ORDER BY id LIMIT 100");
    $n = 0;
    foreach ($list as $ord) {
        $oldStatus = $ord['status'];
        $res = savdolar_recover_order((int)$ord['id']);
        $n++;
        if ($notify && !empty($res['ok']) && !empty($res['order'])) {
            $new = $res['order'];
            if ($new['status'] !== $oldStatus) {
                $uid = (int)$new['user_id'];
                if ($new['status'] === 'completed') {
                    send($uid, "✅ <b>Obuna buyurtmangiz bajarildi!</b>\n\n📦 " . h($new['product_title']) . "\n🆔 Buyurtma: <code>{$new['merchant_order_id']}</code>", inline([[ib('📦 Mahsulotni olish', 'subd:' . $new['id'], 'success')]]));
                } elseif ($new['status'] === 'activation_required' && !$new['activation_sent']) {
                    send($uid, "🔑 <b>Aktivatsiya ma’lumoti kerak!</b>\n\n📦 " . h($new['product_title']) . "\n🆔 Buyurtma: <code>{$new['merchant_order_id']}</code>", inline([[ib('🔑 Ma’lumot yuborish', 'suba:' . $new['id'], 'primary')]]));
                } elseif (in_array($new['status'], ['failed', 'cancelled'], true)) {
                    $refTxt = $new['user_refunded'] ? "\n💰 Pul balansingizga qaytarildi." : '';
                    send($uid, savdolar_status_label($new['status']) . "\n\n📦 " . h($new['product_title']) . "\n🆔 Buyurtma: <code>{$new['merchant_order_id']}</code>" . $refTxt);
                }
            }
        }
    }
    return $n;
}

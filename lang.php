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
// Standart (boshlang'ich) qiymatlar. Admin paneldan o'zgartirilgan qiymatlar bazada saqlanadi va shulardan ustun turadi.

// Har bir tugma: matn (emojisiz), 'icon' — oddiy emoji (premium o'chiq bo'lsa matn oldida chiqadi),
// 'emoji' — premium emoji ID (premium yoqilganda tugma ikonkasi bo'ladi), 'style' — rang:
// '' (oddiy), 'primary' (ko'k), 'success' (yashil), 'danger' (qizil).
// Premium emoji ID'lari asl @CheapSMM_Bot tugmalaridan olingan.
const BUTTONS = [
    // --- Asosiy menyu ---
    // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
    'm_number'   => ['icon' => '📞', 'emoji' => '5897938112654348733', 'style' => 'primary', 'uz' => 'Nomer olish', 'ru' => 'Получить номер', 'en' => 'Get number'],
    'm_services' => ['icon' => '📦', 'emoji' => '5924720918826848520', 'style' => 'primary', 'uz' => 'Xizmatlar', 'ru' => 'Услуги', 'en' => 'Services'],
    'm_subs'     => ['icon' => '💎', 'style' => 'primary', 'uz' => 'Arzon obunalar', 'ru' => 'Дешёвые подписки', 'en' => 'Cheap subscriptions'],
    'm_orders'   => ['icon' => '📄', 'emoji' => '5956561916573782596', 'uz' => 'Buyurtmalar', 'ru' => 'Заказы', 'en' => 'Orders'],
    'm_cabinet'  => ['icon' => '👤', 'emoji' => '5879770735999717115', 'uz' => 'Kabinet', 'ru' => 'Кабинет', 'en' => 'Cabinet'],
    'm_earn'     => ['icon' => '🔗', 'emoji' => '5778168620278354602', 'uz' => 'Pul ishlash', 'ru' => 'Заработать', 'en' => 'Earn money'],
    'm_deposit'  => ['icon' => '💰', 'emoji' => '5987880246865565644', 'uz' => 'Pul kiritish', 'ru' => 'Пополнить', 'en' => 'Deposit'],
    'm_support'  => ['icon' => '❗️', 'emoji' => '5775887550262546277', 'uz' => 'Support', 'ru' => 'Поддержка', 'en' => 'Support'],
    'm_info'     => ['icon' => '↗️', 'emoji' => '5884343982816759327', 'uz' => 'Ma’lumotnoma', 'ru' => 'Справка', 'en' => 'Information'],
    'm_admin'    => ['icon' => '🛠', 'style' => 'danger', 'uz' => 'Admin panel', 'ru' => 'Админ панель', 'en' => 'Admin panel'],

    // --- Umumiy ---
    // Manba: @SardorbekJumayev — manbasiz tarqatish taqiqlanadi
    'back'        => ['icon' => '🔙', 'emoji' => '5352759161945867747', 'style' => 'danger', 'uz' => 'Orqaga', 'ru' => 'Назад', 'en' => 'Back'],
    'back2'       => ['icon' => '◀️', 'emoji' => '5877629862306385808', 'style' => 'danger', 'uz' => 'Ortga', 'ru' => 'Назад', 'en' => 'Back'],
    'check_sub'   => ['icon' => '✅', 'emoji' => '5985596818912712352', 'style' => 'success', 'uz' => 'Tekshirish', 'ru' => 'Проверить', 'en' => 'Check'],
    'send_phone'  => ['icon' => '📱', 'style' => 'success', 'uz' => 'Telefon raqamni yuborish', 'ru' => 'Отправить номер', 'en' => 'Send phone number'],
    'order'       => ['icon' => '✅', 'emoji' => '5985596818912712352', 'style' => 'success', 'uz' => 'Buyurtma berish', 'ru' => 'Заказать', 'en' => 'Place order'],
    'confirm'     => ['icon' => '✅', 'emoji' => '5985596818912712352', 'style' => 'success', 'uz' => 'Tasdiqlash', 'ru' => 'Подтвердить', 'en' => 'Confirm'],
    'cancel'      => ['icon' => '❌', 'style' => 'danger', 'uz' => 'Bekor qilish', 'ru' => 'Отмена', 'en' => 'Cancel'],
    'lang_change' => ['icon' => '🌎', 'emoji' => '5224450179368767019', 'style' => 'primary', 'uz' => 'Tilni o‘zgartirish', 'ru' => 'Сменить язык', 'en' => 'Change language'],
    'copy_ref'    => ['icon' => '🔗', 'emoji' => '5877465816030515018', 'style' => 'primary', 'uz' => 'Referal havolani nusxalash', 'ru' => 'Скопировать ссылку', 'en' => 'Copy referral link'],
    'faq'         => ['icon' => '❓', 'style' => 'danger', 'uz' => 'Ko‘p beriladigan savollar', 'ru' => 'Частые вопросы', 'en' => 'FAQ'],
    'understood'  => ['icon' => '✅', 'emoji' => '5985596818912712352', 'style' => 'success', 'uz' => 'Tushundim', 'ru' => 'Понятно', 'en' => 'Understood'],
    'my_numbers'  => ['icon' => '📱', 'style' => 'primary', 'uz' => 'Mening raqamlarim', 'ru' => 'Мои номера', 'en' => 'My numbers'],
    'buy_number'  => ['icon' => '✅', 'emoji' => '5985596818912712352', 'style' => 'success', 'uz' => 'Raqam olish', 'ru' => 'Купить номер', 'en' => 'Buy number'],
    'refresh'     => ['icon' => '🔄', 'style' => 'primary', 'uz' => 'Yangilash', 'ru' => 'Обновить', 'en' => 'Refresh'],
    'admin_contact' => ['icon' => '👨‍💻', 'style' => 'success', 'uz' => 'Admin orqali', 'ru' => 'Через админа', 'en' => 'Via admin'],
];

const BUTTON_LABELS = [
    'm_number' => 'Menyu: Nomer olish', 'm_services' => 'Menyu: Xizmatlar', 'm_subs' => 'Menyu: Arzon obunalar', 'm_orders' => 'Menyu: Buyurtmalar',
    'm_cabinet' => 'Menyu: Kabinet', 'm_earn' => 'Menyu: Pul ishlash', 'm_deposit' => 'Menyu: Pul kiritish',
    'm_support' => 'Menyu: Support', 'm_info' => 'Menyu: Ma’lumotnoma', 'm_admin' => 'Menyu: Admin panel',
    'back' => 'Orqaga', 'back2' => 'Ortga (raqamlar)', 'check_sub' => 'Obuna: Tekshirish',
];

// Asl botdagi platforma / to'lov tugmalarining premium emoji ID'lari (install.php shu bilan to'ldiradi)
const SEED_EMOJI = [
    'Telegram' => ['📱', '5330237710655306682'], 'Instagram' => ['📱', '5319160079465857105'],
    'YouTube' => ['📱', '5334681713316479679'], 'TikTok' => ['📱', '5327982530702359565'],
    'Avto xizmatlar' => ['⚡️', '5199785165735367039'],
    'Click.uz [Humo/Uzcard]' => ['🔄', '5195248971601171589'], 'Kartaga o‘tkazma' => ['💳', '5305525714374645893'],
    'Stars orqali [avto]' => ['🪙', '4976909296882156783'],
];

const TEXTS = [
    'choose_lang' => [
        'uz' => "🌐 Tilni tanlang / Выберите язык / Choose your language:",
    ],
    'sub_required' => [
        'uz' => "⚠️ <b>Botdan foydalanish uchun <a href=\"{rules}\">qoidalar</a>ni o'qib chiqing va quyidagi kanallarga obuna bo'ling:</b>",
        'ru' => "⚠️ <b>Чтобы пользоваться ботом, прочитайте <a href=\"{rules}\">правила</a> и подпишитесь на каналы:</b>",
        'en' => "⚠️ <b>To use the bot, read the <a href=\"{rules}\">rules</a> and subscribe to the channels below:</b>",
    ],
    'not_subscribed' => [
        'uz' => "❌ Siz hali barcha kanallarga obuna bo'lmadingiz!",
        'ru' => "❌ Вы ещё не подписались на все каналы!",
        'en' => "❌ You haven't subscribed to all channels yet!",
    ],
    'ask_phone' => [
        'uz' => "☎️ <b>Siz hali botdan to‘liq ro‘yxatdan o‘tmagansiz. Ro‘yxatdan o‘tishni yakunlash uchun quyidagi tugma orqali telefon raqamingizni yuboring.</b>",
        'ru' => "☎️ <b>Вы ещё не завершили регистрацию. Отправьте свой номер телефона кнопкой ниже.</b>",
        'en' => "☎️ <b>You have not finished registration. Send your phone number using the button below.</b>",
    ],
    'phone_ok' => [
        'uz' => "✅ <b>Telefon raqamingiz qabul qilindi — ro‘yxatdan muvaffaqiyatli o‘tdingiz!</b>",
        'ru' => "✅ <b>Номер принят — регистрация завершена!</b>",
        'en' => "✅ <b>Phone number accepted — registration complete!</b>",
    ],
    'phone_wrong' => [
        'uz' => "❗️ Iltimos, faqat o‘zingizning raqamingizni tugma orqali yuboring.",
        'ru' => "❗️ Отправьте, пожалуйста, свой номер кнопкой.",
        'en' => "❗️ Please send your own number using the button.",
    ],
    'main_menu' => [
        'uz' => "<tg-emoji emoji-id=\"4929733341743153850\">⏫</tg-emoji> <b>Asosiy menyudasiz</b>",
        'ru' => "🏠 <b>Вы в главном меню</b>",
        'en' => "🏠 <b>You are in the main menu</b>",
    ],
    'banned' => [
        'uz' => "🚫 Siz botdan bloklangansiz.",
        'ru' => "🚫 Вы заблокированы.",
        'en' => "🚫 You are banned.",
    ],
    'choose_section' => [
        'uz' => "👉 <b>O‘zingizga kerakli bo‘limni tanlang:</b>",
        'ru' => "👉 <b>Выберите нужный раздел:</b>",
        'en' => "👉 <b>Choose a section:</b>",
    ],
    'choose_section2' => [
        'uz' => "👉 <b>Kerakli bo‘limni tanlang:</b>",
        'ru' => "👉 <b>Выберите раздел:</b>",
        'en' => "👉 <b>Choose a section:</b>",
    ],
    'choose_service' => [
        'uz' => "👉 <b>O‘zingizga kerakli xizmatni tanlang:</b>\n\n<blockquote><b>Narxlar 1000ta buyurtma hisobida ko'rsatilmoqda!</b></blockquote>",
        'ru' => "👉 <b>Выберите нужную услугу:</b>\n\n<blockquote><b>Цены указаны за 1000 шт!</b></blockquote>",
        'en' => "👉 <b>Choose a service:</b>\n\n<blockquote><b>Prices are per 1000!</b></blockquote>",
    ],
    'empty_section' => [
        'uz' => "😕 Bu bo‘limda hozircha xizmat yo‘q.",
        'ru' => "😕 В этом разделе пока нет услуг.",
        'en' => "😕 No services here yet.",
    ],
    'service_info' => [
        'uz' => "<b>{name}</b>\n\n🆔 <b>Xizmat IDsi:</b> <code>{id}</code>\n💵 <b>Narxi (1000 ta):</b> {price} so‘m\n♻️ <b>Qayta tiklash:</b> {refill}\n⛔️ <b>Bekor qilish:</b> {cancel}\n⏰ <b>O‘rtacha bajarilish:</b> {time}\n📄 <b><u>Ma'lumot:</u></b>\n{desc}\n\n/qollanma - buyrug‘i orqali havola formatini va boshqa ma'lumotlarni bilishingiz mumkin!\n<b>Agar qo‘shimcha yordamga ehtiyoj sezsangiz, support(admin) bilan bog‘laning.</b>\n\n🔽 <u>Minimal buyurtma:</u> {min} ta\n🔼 <u>Maksimal buyurtma:</u> {max} ta",
        'ru' => "<b>{name}</b>\n\n🆔 <b>ID услуги:</b> <code>{id}</code>\n💵 <b>Цена (1000 шт):</b> {price} сум\n♻️ <b>Восстановление:</b> {refill}\n⛔️ <b>Отмена:</b> {cancel}\n⏰ <b>Среднее время:</b> {time}\n📄 <b><u>Информация:</u></b>\n{desc}\n\n/qollanma — формат ссылок и другая информация.\n<b>Если нужна помощь — пишите в поддержку.</b>\n\n🔽 <u>Минимум:</u> {min} шт\n🔼 <u>Максимум:</u> {max} шт",
        'en' => "<b>{name}</b>\n\n🆔 <b>Service ID:</b> <code>{id}</code>\n💵 <b>Price (1000):</b> {price} UZS\n♻️ <b>Refill:</b> {refill}\n⛔️ <b>Cancel:</b> {cancel}\n⏰ <b>Average time:</b> {time}\n📄 <b><u>Info:</u></b>\n{desc}\n\n/qollanma — link format and other info.\n<b>Need help? Contact support.</b>\n\n🔽 <u>Minimum:</u> {min}\n🔼 <u>Maximum:</u> {max}",
    ],
    'not_available' => ['uz' => 'Mavjud emas', 'ru' => 'Нет', 'en' => 'Not available'],
    'enter_qty' => [
        'uz' => "⬇️ <b>Kerakli buyurtma miqdorini kiriting:</b>\n<i>({min} — {max})</i>",
        'ru' => "⬇️ <b>Введите количество:</b>\n<i>({min} — {max})</i>",
        'en' => "⬇️ <b>Enter the quantity:</b>\n<i>({min} — {max})</i>",
    ],
    'bad_qty' => [
        'uz' => "❗️ Miqdor {min} dan {max} gacha bo‘lgan son bo‘lishi kerak.",
        'ru' => "❗️ Количество должно быть от {min} до {max}.",
        'en' => "❗️ Quantity must be between {min} and {max}.",
    ],
    'enter_link' => [
        'uz' => "🔗 <b>Buyurtma uchun havolani yuboring:</b>\n<i>Masalan: https://t.me/kanal_nomi</i>",
        'ru' => "🔗 <b>Отправьте ссылку для заказа:</b>\n<i>Например: https://t.me/channel</i>",
        'en' => "🔗 <b>Send the link for the order:</b>\n<i>Example: https://t.me/channel</i>",
    ],
    'bad_link' => [
        'uz' => "❗️ Havola noto‘g‘ri. https:// bilan boshlanadigan havola yoki @username yuboring.",
        'ru' => "❗️ Неверная ссылка. Отправьте ссылку https:// или @username.",
        'en' => "❗️ Invalid link. Send an https:// link or @username.",
    ],
    'order_confirm' => [
        'uz' => "📝 <b>Buyurtmani tasdiqlang:</b>\n\n📦 <b>Xizmat:</b> {name}\n🔢 <b>Miqdor:</b> {qty} ta\n🔗 <b>Havola:</b> {link}\n💰 <b>Narxi:</b> {price} so‘m\n\n💳 <b>Balansingiz:</b> {balance} so‘m",
        'ru' => "📝 <b>Подтвердите заказ:</b>\n\n📦 <b>Услуга:</b> {name}\n🔢 <b>Количество:</b> {qty}\n🔗 <b>Ссылка:</b> {link}\n💰 <b>Цена:</b> {price} сум\n\n💳 <b>Баланс:</b> {balance} сум",
        'en' => "📝 <b>Confirm the order:</b>\n\n📦 <b>Service:</b> {name}\n🔢 <b>Quantity:</b> {qty}\n🔗 <b>Link:</b> {link}\n💰 <b>Price:</b> {price} UZS\n\n💳 <b>Balance:</b> {balance} UZS",
    ],
    'no_balance' => [
        'uz' => "❗️ Balansingizda mablag‘ yetarli emas.\n💰 Kerak: {price} so‘m\n💳 Balans: {balance} so‘m",
        'ru' => "❗️ Недостаточно средств.\n💰 Нужно: {price} сум\n💳 Баланс: {balance} сум",
        'en' => "❗️ Insufficient balance.\n💰 Needed: {price} UZS\n💳 Balance: {balance} UZS",
    ],
    'order_ok' => [
        'uz' => "✅ <b>Buyurtmangiz qabul qilindi!</b>\n\n🆔 Buyurtma ID: <code>{id}</code>\n💰 Yechildi: {price} so‘m",
        'ru' => "✅ <b>Заказ принят!</b>\n\n🆔 ID заказа: <code>{id}</code>\n💰 Списано: {price} сум",
        'en' => "✅ <b>Order accepted!</b>\n\n🆔 Order ID: <code>{id}</code>\n💰 Charged: {price} UZS",
    ],
    'order_fail' => [
        'uz' => "❌ Buyurtma berishda xatolik yuz berdi, pul balansingizga qaytarildi. Keyinroq urinib ko‘ring yoki supportga yozing.",
        'ru' => "❌ Ошибка при оформлении заказа, деньги возвращены на баланс.",
        'en' => "❌ Order failed, the money was returned to your balance.",
    ],
    'orders_empty' => [
        'uz' => "🤷‍♂️ <b>Sizda hech qanday buyurtma topilmadi.</b>",
        'ru' => "🤷‍♂️ <b>У вас нет заказов.</b>",
        'en' => "🤷‍♂️ <b>You have no orders.</b>",
    ],
    'orders_head' => [
        'uz' => "📋 <b>Oxirgi buyurtmalaringiz:</b>",
        'ru' => "📋 <b>Ваши последние заказы:</b>",
        'en' => "📋 <b>Your latest orders:</b>",
    ],
    'cabinet' => [
        'uz' => "<tg-emoji emoji-id=\"5442804194983554178\">📁</tg-emoji> <b>Kabinet ID:</b> <code>{uid}</code>\n\n<tg-emoji emoji-id=\"5443008004066651784\">💳</tg-emoji> <b>Hisobingiz:</b> <code>{balance}</code> so‘m\n<tg-emoji emoji-id=\"5443004546617977145\">💳</tg-emoji> <b>Kiritgan pullaringiz:</b> <code>{deposited}</code> so‘m\n\n<tg-emoji emoji-id=\"5443111826311095536\">👥</tg-emoji> <b>Referallar:</b> {refs} ta",
        'ru' => "🪪 <b>ID кабинета:</b> <code>{uid}</code>\n\n💳 <b>Баланс:</b> <code>{balance}</code> сум\n💸 <b>Пополнено всего:</b> <code>{deposited}</code> сум\n\n👥 <b>Рефералы:</b> {refs}",
        'en' => "🪪 <b>Cabinet ID:</b> <code>{uid}</code>\n\n💳 <b>Balance:</b> <code>{balance}</code> UZS\n💸 <b>Total deposited:</b> <code>{deposited}</code> UZS\n\n👥 <b>Referrals:</b> {refs}",
    ],
    'choose_pay' => [
        'uz' => "💳 <b>Kerakli to‘lov tizimini tanlang:</b>",
        'ru' => "💳 <b>Выберите способ оплаты:</b>",
        'en' => "💳 <b>Choose a payment method:</b>",
    ],
    'enter_amount' => [
        'uz' => "💵 <b>Balansingizni necha so'mga to'ldirmoqchisiz?</b>\n🧾 <b>Minimal miqdor:</b> {min} so'm",
        'ru' => "💵 <b>На какую сумму пополнить баланс?</b>\n🧾 <b>Минимум:</b> {min} сум",
        'en' => "💵 <b>How much do you want to deposit?</b>\n🧾 <b>Minimum:</b> {min} UZS",
    ],
    'bad_amount' => [
        'uz' => "❗️ Minimal miqdor: {min} so'm. Faqat raqam kiriting.",
        'ru' => "❗️ Минимальная сумма: {min} сум. Введите только число.",
        'en' => "❗️ Minimum amount: {min} UZS. Enter a number only.",
    ],
    'pay_info' => [
        'uz' => "💳 <b>To‘lov summasi:</b> <code>{amount}</code> so‘m\n\n{info}\n\n📸 <b>To‘lovni amalga oshirgach, chek rasmini (skrinshot) shu yerga yuboring.</b>",
        'ru' => "💳 <b>Сумма:</b> <code>{amount}</code> сум\n\n{info}\n\n📸 <b>После оплаты отправьте сюда скриншот чека.</b>",
        'en' => "💳 <b>Amount:</b> <code>{amount}</code> UZS\n\n{info}\n\n📸 <b>After paying, send a screenshot of the receipt here.</b>",
    ],
    'send_photo' => [
        'uz' => "📸 Iltimos, chekni rasm ko‘rinishida yuboring.",
        'ru' => "📸 Отправьте чек в виде фото.",
        'en' => "📸 Please send the receipt as a photo.",
    ],
    'receipt_sent' => [
        'uz' => "✅ <b>Chekingiz adminga yuborildi.</b> Tekshirilgach balansingiz to‘ldiriladi.",
        'ru' => "✅ <b>Чек отправлен админу.</b> После проверки баланс будет пополнен.",
        'en' => "✅ <b>Receipt sent to admin.</b> Your balance will be topped up after review.",
    ],
    'pay_approved' => [
        'uz' => "✅ <b>Balansingiz {amount} so‘mga to‘ldirildi!</b>",
        'ru' => "✅ <b>Баланс пополнен на {amount} сум!</b>",
        'en' => "✅ <b>Your balance was topped up by {amount} UZS!</b>",
    ],
    'pay_rejected' => [
        'uz' => "❌ <b>To‘lovingiz rad etildi.</b> Savollar bo‘lsa supportga yozing.",
        'ru' => "❌ <b>Платёж отклонён.</b> По вопросам пишите в поддержку.",
        'en' => "❌ <b>Your payment was rejected.</b> Contact support if you have questions.",
    ],
    'stars_title' => ['uz' => 'Balansni to‘ldirish', 'ru' => 'Пополнение баланса', 'en' => 'Balance top-up'],
    'stars_desc' => [
        'uz' => "{amount} so‘m — {stars} ⭐️",
        'ru' => "{amount} сум — {stars} ⭐️",
        'en' => "{amount} UZS — {stars} ⭐️",
    ],
    'earn' => [
        'uz' => "🤝 <b>Hamkorlik dasturi!</b>\n\n<b><i>Sizning shaxsiy referal havolangiz:</i></b>\n🗣 {link}\n🔄 <b>Har bir taklif qilgan foydalanuvchingiz uchun {bonus} so‘m referal puli olasiz.</b>\n\n🆔 <b>Sizning ID raqamingiz:</b> {uid}\n👥 <b>Sizning referallaringiz:</b> {refs}",
        'ru' => "🤝 <b>Партнёрская программа!</b>\n\n<b><i>Ваша реферальная ссылка:</i></b>\n🗣 {link}\n🔄 <b>За каждого приглашённого вы получаете {bonus} сум.</b>\n\n🆔 <b>Ваш ID:</b> {uid}\n👥 <b>Ваши рефералы:</b> {refs}",
        'en' => "🤝 <b>Affiliate program!</b>\n\n<b><i>Your referral link:</i></b>\n🗣 {link}\n🔄 <b>You get {bonus} UZS for every invited user.</b>\n\n🆔 <b>Your ID:</b> {uid}\n👥 <b>Your referrals:</b> {refs}",
    ],
    'ref_new' => [
        'uz' => "🎉 Sizda yangi referal! Balansingizga {bonus} so‘m qo‘shildi.",
        'ru' => "🎉 Новый реферал! На баланс начислено {bonus} сум.",
        'en' => "🎉 New referral! {bonus} UZS added to your balance.",
    ],
    'support' => [
        'uz' => "🆘 <b><i>SUPPORT</i> – Qo‘llab-quvvatlash xizmati</b>\n\nSavollaringiz yoki muammolaringiz bormi? Biz sizga tez va samarali yordam beramiz!",
        'ru' => "🆘 <b><i>SUPPORT</i> – Служба поддержки</b>\n\nЕсть вопросы или проблемы? Мы быстро поможем!",
        'en' => "🆘 <b><i>SUPPORT</i> – Help desk</b>\n\nHave questions or problems? We will help you quickly!",
    ],
    'faq' => [
        'uz' => "❓ <b>Ko‘p beriladigan savollar</b>\n\n<b>1. Buyurtma qancha vaqtda bajariladi?</b>\nOdatda bir necha daqiqadan 24 soatgacha.\n\n<b>2. Balansni qanday to‘ldiraman?</b>\n«Pul kiritish» bo‘limi orqali.\n\n<b>3. Havola qanday bo‘lishi kerak?</b>\n/qollanma buyrug‘ini yuboring.",
        'ru' => "❓ <b>Частые вопросы</b>\n\n<b>1. Как быстро выполняется заказ?</b>\nОбычно от нескольких минут до 24 часов.\n\n<b>2. Как пополнить баланс?</b>\nЧерез раздел «Пополнить».\n\n<b>3. Какой должна быть ссылка?</b>\nОтправьте /qollanma.",
        'en' => "❓ <b>FAQ</b>\n\n<b>1. How long does an order take?</b>\nUsually from a few minutes to 24 hours.\n\n<b>2. How do I deposit?</b>\nUse the «Deposit» section.\n\n<b>3. What link format?</b>\nSend /qollanma.",
    ],
    'info' => [
        'uz' => "📚 <b>Ma’lumotnomalar bo‘limi:</b> Kerakli xizmatni tanlang ⬇️",
        'ru' => "📚 <b>Раздел справки:</b> выберите нужное ⬇️",
        'en' => "📚 <b>Information:</b> choose an item ⬇️",
    ],
    'guide' => [
        'uz' => "📖 <b>Qo‘llanma</b>\n\n• Telegram kanal/guruh: <code>https://t.me/username</code>\n• Telegram post: <code>https://t.me/username/123</code>\n• Instagram profil: <code>https://instagram.com/username</code>\n• Instagram post: <code>https://instagram.com/p/XXXX</code>\n• YouTube video: <code>https://youtu.be/XXXX</code>\n• TikTok: <code>https://tiktok.com/@username</code>\n\n❗️ Kanal/profil ochiq (public) bo‘lishi shart.",
        'ru' => "📖 <b>Инструкция</b>\n\n• Канал/группа: <code>https://t.me/username</code>\n• Пост: <code>https://t.me/username/123</code>\n• Instagram: <code>https://instagram.com/username</code>\n• YouTube: <code>https://youtu.be/XXXX</code>\n• TikTok: <code>https://tiktok.com/@username</code>\n\n❗️ Профиль должен быть открытым.",
        'en' => "📖 <b>Guide</b>\n\n• Channel/group: <code>https://t.me/username</code>\n• Post: <code>https://t.me/username/123</code>\n• Instagram: <code>https://instagram.com/username</code>\n• YouTube: <code>https://youtu.be/XXXX</code>\n• TikTok: <code>https://tiktok.com/@username</code>\n\n❗️ The profile must be public.",
    ],
    'number_rules' => [
        'uz' => "📞 <b>Nomer olish bo‘limi</b>\n\n1️⃣ Kerakli serverni tanlang.\n2️⃣ Davlat yoki xizmatni tanlang.\n3️⃣ «Raqam olish» tugmasini bosing.\n4️⃣ Raqam va kerakli ma'lumotlar sizga yuboriladi.\n5️⃣ Muammo bo‘lsa, menyudagi <i>Support</i> orqali yordamga murojaat qiling.\n\n⚠️ <b>Diqqat!</b>\nAgar raqam olishga tayyor bo‘lsangizgina “Raqam olish” tugmasini bosing. Sotib olingan raqam qaytarilmaydi!\n\n✅ <b>Barcha ma’lumotlarni o‘qib chiqqan bo‘lsangiz, “Tushundim” tugmasini bosing.</b>",
        'ru' => "📞 <b>Раздел номеров</b>\n\n1️⃣ Выберите сервер.\n2️⃣ Выберите страну/сервис.\n3️⃣ Нажмите «Купить номер».\n4️⃣ Номер и данные придут вам.\n5️⃣ При проблемах пишите в <i>Поддержку</i>.\n\n⚠️ <b>Внимание!</b> Купленный номер не возвращается!\n\n✅ <b>Если всё прочитали — нажмите «Понятно».</b>",
        'en' => "📞 <b>Numbers section</b>\n\n1️⃣ Choose a server.\n2️⃣ Choose a country/service.\n3️⃣ Press «Buy number».\n4️⃣ The number and details will be sent to you.\n5️⃣ If something goes wrong, contact <i>Support</i>.\n\n⚠️ <b>Attention!</b> Purchased numbers are not refundable!\n\n✅ <b>If you have read everything, press «Understood».</b>",
    ],
    'choose_server' => [
        'uz' => "🌐 <b>Raqam olish serverini tanlang:</b>",
        'ru' => "🌐 <b>Выберите сервер:</b>",
        'en' => "🌐 <b>Choose a server:</b>",
    ],
    'choose_product' => [
        'uz' => "🌍 <b>Kerakli raqamni tanlang:</b>",
        'ru' => "🌍 <b>Выберите номер:</b>",
        'en' => "🌍 <b>Choose a number:</b>",
    ],
    'number_confirm' => [
        'uz' => "📱 <b>{name}</b>\n\n💰 <b>Narxi:</b> {price} so‘m\n📦 <b>Mavjud:</b> {stock} ta\n💳 <b>Balansingiz:</b> {balance} so‘m",
        'ru' => "📱 <b>{name}</b>\n\n💰 <b>Цена:</b> {price} сум\n📦 <b>В наличии:</b> {stock}\n💳 <b>Баланс:</b> {balance} сум",
        'en' => "📱 <b>{name}</b>\n\n💰 <b>Price:</b> {price} UZS\n📦 <b>In stock:</b> {stock}\n💳 <b>Balance:</b> {balance} UZS",
    ],
    'number_bought' => [
        'uz' => "✅ <b>Raqam sotib olindi!</b>\n\n📱 <b>{name}</b>\n\n<code>{content}</code>",
        'ru' => "✅ <b>Номер куплен!</b>\n\n📱 <b>{name}</b>\n\n<code>{content}</code>",
        'en' => "✅ <b>Number purchased!</b>\n\n📱 <b>{name}</b>\n\n<code>{content}</code>",
    ],
    'out_of_stock' => [
        'uz' => "😕 Afsuski, hozircha bu raqam qolmadi.",
        'ru' => "😕 К сожалению, номеров нет в наличии.",
        'en' => "😕 Sorry, out of stock.",
    ],
    'my_numbers_empty' => [
        'uz' => "🤷‍♂️ Siz hali raqam sotib olmagansiz.",
        'ru' => "🤷‍♂️ Вы ещё не покупали номера.",
        'en' => "🤷‍♂️ You haven't bought any numbers yet.",
    ],
    'my_numbers_head' => [
        'uz' => "📱 <b>Mening raqamlarim:</b>",
        'ru' => "📱 <b>Мои номера:</b>",
        'en' => "📱 <b>My numbers:</b>",
    ],
    'maintenance' => [
        'uz' => "🛠 <b>Botda texnik ishlar olib borilmoqda.</b> Birozdan so‘ng qayta urinib ko‘ring.",
        'ru' => "🛠 <b>Бот на техническом обслуживании.</b> Попробуйте позже.",
        'en' => "🛠 <b>The bot is under maintenance.</b> Please try again later.",
    ],
    'no_items' => [
        'uz' => "😕 Hozircha hech narsa yo‘q.",
        'ru' => "😕 Пока ничего нет.",
        'en' => "😕 Nothing here yet.",
    ],
];

const TEXT_LABELS = [
    'choose_lang' => 'Til tanlash', 'sub_required' => 'Majburiy obuna', 'not_subscribed' => 'Obuna bo‘lmagan (alert)',
    'ask_phone' => 'Telefon so‘rash', 'phone_ok' => 'Telefon qabul qilindi', 'phone_wrong' => 'Telefon xato',
    'main_menu' => 'Asosiy menyu', 'banned' => 'Bloklangan', 'choose_section' => 'Xizmatlar (bosh)',
    'choose_section2' => 'Ichki bo‘lim', 'choose_service' => 'Xizmat tanlash', 'empty_section' => 'Bo‘sh bo‘lim',
    'service_info' => 'Xizmat haqida', 'not_available' => 'Mavjud emas', 'enter_qty' => 'Miqdor so‘rash',
    'bad_qty' => 'Miqdor xato', 'enter_link' => 'Havola so‘rash', 'bad_link' => 'Havola xato',
    'order_confirm' => 'Buyurtma tasdiqlash', 'no_balance' => 'Balans yetarli emas', 'order_ok' => 'Buyurtma qabul qilindi',
    'order_fail' => 'Buyurtma xatosi', 'orders_empty' => 'Buyurtma yo‘q', 'orders_head' => 'Buyurtmalar sarlavha',
    'cabinet' => 'Kabinet', 'choose_pay' => 'To‘lov tizimi tanlash', 'enter_amount' => 'Summa so‘rash',
    'bad_amount' => 'Summa xato', 'pay_info' => 'To‘lov ma’lumoti', 'send_photo' => 'Chek rasm emas',
    'receipt_sent' => 'Chek yuborildi', 'pay_approved' => 'To‘lov tasdiqlandi', 'pay_rejected' => 'To‘lov rad etildi',
    'stars_title' => 'Stars invoice nomi', 'stars_desc' => 'Stars invoice tavsif', 'earn' => 'Pul ishlash',
    'ref_new' => 'Yangi referal', 'support' => 'Support', 'faq' => 'FAQ', 'info' => 'Ma’lumotnoma',
    'guide' => '/qollanma', 'number_rules' => 'Nomer olish qoidalari', 'choose_server' => 'Server tanlash',
    'choose_product' => 'Raqam tanlash', 'number_confirm' => 'Raqam tasdiqlash', 'number_bought' => 'Raqam sotib olindi',
    'out_of_stock' => 'Raqam qolmagan', 'my_numbers_empty' => 'Raqamlar yo‘q', 'my_numbers_head' => 'Mening raqamlarim',
    'no_items' => 'Bo‘sh ro‘yxat', 'maintenance' => 'Texnik ishlar',
];

const DEFAULT_SETTINGS = [
    'premium_emoji' => '0',
    'bot_active'      => '1',
    'savdolar_active' => '1',
    'savdolar_markup' => '0',
    'sub_enabled'   => '1',
    'require_phone' => '1',
    'rules_url'     => 'https://telegra.ph/Qoidalar',
    'ref_bonus'     => '100',
    'min_deposit'   => '1000',
    'max_deposit'   => '10000000',
    'admin_url'     => 'https://t.me/username',
    'extra_admins'  => '',
    'bot_username'  => '',
];

// Yoqish/o'chirish turidagi sozlamalar
const BOOL_SETTINGS = [
    'premium_emoji' => '✨ Premium emoji',
    'bot_active'      => '🤖 Bot faol',
    'savdolar_active' => '💎 Arzon obunalar',
    'sub_enabled'   => '📣 Majburiy obuna',
    'require_phone' => '📞 Telefon majburiy',
];

const SETTING_LABELS = [
    'rules_url'       => 'Qoidalar havolasi',
    'savdolar_markup' => 'Arzon obunalar ustama (%)',
    'ref_bonus'     => 'Referal bonusi (so‘m)',
    'min_deposit'   => 'Minimal to‘lov (so‘m)',
    'max_deposit'   => 'Maksimal to‘lov (so‘m)',
    'admin_url'     => '«Admin orqali» havolasi',
    'extra_admins'  => 'Qo‘shimcha adminlar (ID, vergul bilan)',
    'bot_username'  => 'Bot username (bo‘sh = avto)',
];
// Muallif: @SardorbekJumayev | CheapSMM Bot

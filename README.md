# 🤖 CheapSMM Bot — SMM xizmatlari uchun Telegram bot (PHP)

> **Muallif / Manba: [@SardorbekJumayev](https://t.me/saidazaam)**
> Bu kod @SardorbekJumayev tomonidan yozilgan. Manbasiz (@SardorbekJumayev ko'rsatilmagan holda) tarqatish,
> sotish yoki o'zingizniki qilib ishlatish **taqiqlanadi**. Batafsil: `LICENSE.txt`.

---

## ⚡️ 5 daqiqada o'rnatish (eng oson yo'l)

### 1-qadam. Bot yarating
1. [@BotFather](https://t.me/BotFather) → `/newbot` → nom va username bering → **tokenni** nusxalang.
2. O'z Telegram ID raqamingizni bilish uchun [@userinfobot](https://t.me/userinfobot) ga yozing.

### 2-qadam. Hosting tayyorlang
Har qanday PHP hosting mos keladi (cPanel, ISPmanager, Plesk, VPS). Talablar:
- **PHP 7.4+** (8.x tavsiya), kengaytmalar: `pdo_mysql`, `curl`, `mbstring` (odatda bor);
- **MySQL / MariaDB**;
- **SSL (HTTPS)** — Telegram faqat HTTPS bilan ishlaydi. cPanel → *SSL/TLS Status* yoki *Let's Encrypt* → bepul yoqiladi.

### 3-qadam. MySQL baza yarating
**cPanel orqali:**
1. *MySQL® Databases* bo'limini oching.
2. **Create New Database** → nom yozing (masalan `cheapsmm`) → *Create*. To'liq nom `login_cheapsmm` bo'ladi.
3. **MySQL Users → Add New User** → foydalanuvchi va kuchli parol → *Create User*.
4. **Add User To Database** → foydalanuvchi va bazani tanlang → **ALL PRIVILEGES** belgilang → *Make Changes*.
5. Uchta narsani yozib qo'ying: **baza nomi**, **foydalanuvchi**, **parol**. Host odatda `localhost`.

**ISPmanager / boshqa panellarda:** *Базы данных → Создать* — nom, foydalanuvchi, parol kiritiladi (huquqlar avtomatik beriladi).

**VPS (Ubuntu) da:**
```bash
sudo apt install -y mysql-server php php-mysql php-curl php-mbstring
sudo mysql -e "CREATE DATABASE cheapsmm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'cheapsmm'@'localhost' IDENTIFIED BY 'KuchliParol123';
GRANT ALL PRIVILEGES ON cheapsmm.* TO 'cheapsmm'@'localhost'; FLUSH PRIVILEGES;"
```

### 4-qadam. Fayllarni yuklang
ZIP ni hostingdagi papkaga yuklab, o'sha yerda **Extract** qiling (masalan `public_html/cheapsmm/`).

### 5-qadam. O'rnatish ustasini oching
Brauzerda: **`https://saytingiz.uz/cheapsmm/setup.php`**

Formaga token, admin ID va MySQL ma'lumotlarini kiriting → **🚀 O'rnatish**. Usta o'zi:
- tokenni va MySQL ulanishni tekshiradi (baza bo'lmasa yaratishga urinadi);
- `config.php` ni yozadi (maxfiy kalitni o'zi yaratadi);
- barcha jadvallarni va namuna bo'limlarni yaratadi;
- webhookni o'rnatadi.

### 6-qadam. Cron qo'shing
Hosting panel → **Cron Jobs**. Aniq buyruqlar o'rnatish oxirida ko'rsatiladi, masalan:
```
*/5 * * * *  php /home/login/public_html/cheapsmm/cron.php
0 4 * * *    php /home/login/public_html/cheapsmm/cron.php prices
```

### 7-qadam. Tayyor!
- `setup.php` ni o'chiring (xavfsizlik uchun).
- Botga `/start` → **Admin panel** (yoki `/admin`).
- **Admin panel → 🔌 API provayderlar → ➕** — SMM panelingizni ulang, keyin **Xizmatlar → 📥 API dan import**.

> Avtomatik o'rnatish ishlamasa: `config.example.php` ni `config.php` nomi bilan nusxalab, qo'lda to'ldiring, `database.sql` ni phpMyAdmin → *Import* orqali yuklang
> va `install.php?secret=WEBHOOK_SECRET` ni oching.

---

## 📂 Fayllar
| Fayl | Vazifasi |
|---|---|
| `setup.php` | O'rnatish ustasi (o'rnatgandan keyin o'chiring) |
| `config.example.php` | Sozlamalar namunasi. `config.php` ni setup.php o'zi yaratadi |
| `debug.php` | Diagnostika: `debug.php?secret=WEBHOOK_SECRET&test=1` |
| `bot.php` | Webhook — foydalanuvchi qismi |
| `admin.php` | Admin panel |
| `core.php` | Baza, Telegram API, premium emoji, SMM API |
| `lang.php` | Standart tugmalar, matnlar (uz/ru/en), sozlamalar |
| `install.php` | Jadvallarni yaratadi/yangilaydi, webhook |
| `cron.php` | Buyurtma statuslari, pul qaytarish, narx sinxroni |
| `database.sql` | Zaxira: jadvallarni qo'lda import qilish uchun |
| `.htaccess` | Ichki fayllarni brauzerdan himoyalaydi |

## ✨ Imkoniyatlar
- Asl @CheapSMM_Bot tuzilishi: til → majburiy obuna → telefon → menyu (Nomer olish, Xizmatlar, Buyurtmalar, Kabinet, Pul ishlash, Pul kiritish, Support, Ma’lumotnoma).
- **Rangli tugmalar** (🔵🟢🔴⚪️) va **premium emoji** — har bir tugma uchun. Premium bir tugma bilan yoqiladi: bot egasida Telegram Premium bo'lsa avtomatik ishlaydi, bo'lmasa oddiy emoji qoladi.
- **Bir nechta SMM panel API**: kategoriya/ID bo'yicha import, narx va min/max sinxroni, ustama %, tannarx/foyda.
- **Majburiy obuna**: kanal/guruh (tekshiriladi), oddiy havola, yopiq kanal so'rovlari, faol/o'chiq, statistika.
- To'lovlar: karta (chek + admin tasdig'i), Telegram Stars (avto).
- Buyurtmalar boshqaruvi, pul qaytarish, raqamlar do'koni, referal tizimi, xabar yuborish, statistika, texnik ishlar rejimi, qo'shimcha adminlar.

## 🔄 Yangilash
Zip'ni eskisi ustiga yuklang — arxivda `config.php` yo'q, shuning uchun sozlamalaringiz saqlanadi. Keyin `install.php?secret=WEBHOOK_SECRET` ni oching — ma'lumotlar saqlanadi.

## ❓ Muammolar
| Muammo | Yechim |
|---|---|
| Bot javob bermaydi | `debug.php?secret=WEBHOOK_SECRET&test=1` ni oching — webhook xatosi va `error.log` ko'rinadi |
| MySQL ga ulanmayapti | Foydalanuvchi bazaga **ALL PRIVILEGES** bilan qo'shilganini tekshiring; host `localhost` |
| Premium emoji yoqilmaydi | Bot egasida Telegram Premium bo'lishi kerak |
| Majburiy obuna tekshirmaydi | Botni kanalga **admin** qiling (Admin panel → Majburiy obuna → 🛡 tekshirish) |

---
👨‍💻 **Dasturchi: [@SardorbekJumayev](https://t.me/saidazaam)** — savollar va buyurtmalar uchun.

# OLTIN BEL Resort — PHP versiya

Kumushkondagi kurort sayti: 4ta tilli bosh sahifa, ariza formasi va `/admin` paneli.
Oddiy cPanel hosting uchun: PHP 8.2 va MySQL/MariaDB. Composer, Node.js va SSH kerak emas.
Next.js versiyasi `main` branchida.

## cPanel'ga o'rnatish

1. **Domen va SSL.** `oltinbel.uz` DNS serverlarini hosting bergan qiymatlarga almashtiring va SSL sertifikat chiqqanini tekshiring.
2. **Kod.** File Manager'da `public_html` ichini bo'shating. Git Version Control > Create:
   Clone URL `https://github.com/Effion-MCHJ/oltinbel.git`, Repository Path `public_html`.
   Keyin Manage > Checked-Out Branch `php` ekanini tekshiring (`main` da Next.js versiyasi turibdi).
3. **PHP.** MultiPHP Manager'da domen uchun PHP 8.2. Kerakli kengaytmalar: `pdo_mysql`, `mbstring`, `curl`.
4. **Baza.** MySQL Databases'da baza va foydalanuvchi yarating, ALL PRIVILEGES bering.
5. **Sozlama.** `public_html/oltinbel-app/config.sample.php` dan `config.php` nusxa oling va to'ldiring: baza ma'lumotlari,
   `admin_password` (kamida 12 belgi), `auth_secret` (kamida 32 tasodifiy belgi), `site_url` (`https://oltinbel.uz`).
6. **Tekshirish.** Saytni oching (jadvallar o'zi yaratiladi), `/admin` ga kiring, sinov arizasi yuboring.
   Narx va kontaktlar kiritilgach, `'indexable' => true` qiling.

Repo ochiq bo'lishi kerak: yopiq repo uchun hostingga SSH kalit qo'yish talab qilinadi.

**Xato bo'lsa.** «Сервис временно недоступен» sahifasi sababi cPanel > Errors yoki domen papkasidagi `error_log` da, `Oltin Bel:` bilan boshlanadi.

## Yangilash va zaxira

Git Version Control > Manage > Pull or Deploy > **Update from Remote**. Deploy tugmasi kerak emas.
`config.php`, yuklangan rasmlar (`public_html/uploads`) va baza git'da yo'q, shuning uchun o'zgarmaydi.
Zaxira uchun aynan shu uchtasini saqlang. Serverda boshqa fayllarni qo'lda tahrirlamang: yangilanish to'xtab qoladi.

Git ishlamasa: `npm run package` yaratgan zip'ni uy papkasiga (`/home/<akkaunt>`) oching va PHP versiyasini shundan keyin tanlang.

## Telegram va Bitrix24

- `telegram_bot_token` va `telegram_chat_id`: bot guruhga qo'shilgan va yozish huquqiga ega bo'lishi kerak.
- `bitrix24_webhook_url`: CRM ruxsatli kiruvchi webhook, `https://portal.example/rest/123/secret/`.

Yuborish natijasi `/admin` jurnalida ko'rinadi. Yuborilmagan ariza ham bazada saqlanadi, avtomatik qayta yuborish yo'q.

## Tuzilishi

| Yo'l | Vazifasi |
| --- | --- |
| `.htaccess` | So'rovlarni ichki `public_html/` ga yo'naltiradi, qolgan papkalarni yopadi |
| `public_html/` | Veb-papka: `index.php`, `.htaccess`, rasmlar, yig'ilgan CSS/JS, `uploads/` |
| `oltinbel-app/src/server.php` | Marshrutlar, tekshiruv, sessiya, arizalar, admin API |
| `oltinbel-app/src/view.php`, `admin.php` | Mehmon sahifasi va admin panel shablonlari |
| `oltinbel-app/src/store.php`, `schema.sql` | MySQL |
| `oltinbel-app/src/delivery.php` | Telegram va Bitrix24 |
| `oltinbel-app/src/content.php`, `translations.php` | Boshlang'ich kontent va tarjimalar |
| `assets/` | CSS va JS manbalari |

## Ishlab chiqish

CSS/JS yoki shablondagi klasslar o'zgarsa, `npm ci` va `npm run build`. cPanel zip'i uchun `npm run package`: natija `dist/oltinbel-cpanel.zip`.

Limitlar: bir IP'dan 10 daqiqada 12 ta ariza, 15 daqiqada 8 ta login urinishi. Fayl 8 MB gacha.

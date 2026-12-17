# OLTIN BEL Resort — PHP versiya

Kumushkondagi kurort sayti: 4 tilli bosh sahifa, ariza formasi va `/admin` paneli.
Oddiy cPanel hosting uchun: PHP 8.2 va MySQL/MariaDB. Composer, Node.js va SSH kerak emas.
Next.js versiyasi `main` branchida.

## cPanel'ga o'rnatish

1. **Domen va SSL.** `oltinbel.uz` ni hostingga qo'shing, DNS serverlarini hosting bergan qiymatlarga almashtiring.
   SSL sertifikat (AutoSSL) chiqqanini tekshiring: sayt http'dan https'ga o'zi yo'naltiradi.
2. **Baza.** MySQL Databases bo'limida baza va foydalanuvchi yarating, foydalanuvchiga shu bazaga ALL PRIVILEGES bering.
3. **Kod.** Quyidagi «GitHub orqali» yoki «Zip orqali» usulidan birini tanlang.
4. **PHP.** MultiPHP Manager'da domen uchun PHP 8.2 ni tanlang. Kerakli kengaytmalar: `pdo_mysql`, `mbstring`, `curl`.
5. **Sozlama.** `oltinbel-app/config.sample.php` dan `config.php` nusxa oling va to'ldiring: baza ma'lumotlari,
   `admin_password` (kamida 12 belgi), `auth_secret` (kamida 32 tasodifiy belgi), `site_url` (`https://oltinbel.uz`).
6. **Tekshirish.** Saytni oching: jadvallar birinchi so'rovda o'zi yaratiladi. `/admin` ga kirib, sinov arizasi yuboring.
7. **Ochish.** Narx, sig'im va kontaktlar kiritilgach, `config.php` da `'indexable' => true` qiling.

### GitHub orqali (Git Version Control)

1. Repo yopiq, shuning uchun hostingga faqat o'qiydigan kalit kerak. cPanel > SSH Access > Manage SSH Keys > Generate a New Key:
   nomi `id_rsa`, parolsiz. Ochiq qismini (`id_rsa.pub`) GitHub > Settings > Deploy keys ga qo'shing, «Allow write access» ni belgilamang.
2. Git Version Control > Create. Clone URL: `git@github.com:Effion-MCHJ/oltinbel.git`, Repository Path: `repositories/oltinbel`
   (`public_html` ichiga emas: `.git` papkasi internetga chiqib qoladi).
3. Manage > Checked-Out Branch: `php`. `main` da Next.js versiyasi turibdi, u hostingda ishlamaydi.
4. Pull or Deploy > Update from Remote, keyin Deploy HEAD Commit.

Har yangilanishda 4-qadam takrorlanadi: GitHub'ga push o'zi hostingga chiqmaydi. `scripts/deploy.sh` fayllarni joyiga ko'chiradi.
`public_html/.htaccess` dagi qo'lda kiritilgan o'zgarishlar deployda o'chadi, cPanel'ning PHP versiyasi bloki saqlanadi.

### Zip orqali

File Manager'da uy papkasiga (`/home/<akkaunt>`, `public_html` ichiga emas) `oltinbel-cpanel.zip` ni yuklab, Extract qiling.
`public_html` va uning yonida `oltinbel-app` paydo bo'ladi. `.htaccess` almashgani uchun PHP versiyasini (4-qadam) zip ochilgandan keyin tanlang.

Domen papkasi `public_html` bo'lmasa, `public_html` ichidagilarni domen papkasiga, `oltinbel-app` ni esa shu papkaning yoniga qo'ying. Git usulida `scripts/deploy.sh` dagi `WEB` ni o'zgartiring.
`public_html` da hostingning `index.html` fayli bo'lsa, o'chiring.

**Xato bo'lsa.** «Сервис временно недоступен» sahifasi sababi cPanel > Errors yoki domen papkasidagi `error_log` da, `Oltin Bel:` bilan boshlanadi.

## Yangilash va zaxira

Git'da: Update from Remote, keyin Deploy HEAD Commit. Zip'da: yangi zip'ni o'sha joyga ustidan oching va PHP versiyasini qayta tekshiring. `config.php`, `public_html/uploads` va baza ikkala usulda ham o'zgarmaydi.
Zaxira uchun bazani (phpMyAdmin > Export), `public_html/uploads` va `config.php` ni saqlang.

## Telegram va Bitrix24

- `telegram_bot_token` va `telegram_chat_id`: bot guruhga qo'shilgan va yozish huquqiga ega bo'lishi kerak.
- `bitrix24_webhook_url`: CRM ruxsatli kiruvchi webhook, `https://portal.example/rest/123/secret/`.

Yuborish natijasi `/admin` jurnalida ko'rinadi. Yuborilmagan ariza ham bazada saqlanadi, avtomatik qayta yuborish yo'q.

## Tuzilishi

| Yo'l | Vazifasi |
| --- | --- |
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

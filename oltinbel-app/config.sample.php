<?php
// Bu faylni config.php nomi bilan nusxalang va qiymatlarni to'ldiring.
// config.php git'ga qo'shilmaydi va yangilanish zip'ida bo'lmaydi.
return [
    // cPanel > MySQL Databases. Nom va foydalanuvchi oldida odatda akkaunt prefiksi bo'ladi.
    'db_host' => 'localhost',
    'db_name' => '',
    'db_user' => '',
    'db_password' => '',

    // /admin uchun. Parol kamida 12 belgi.
    'admin_login' => 'manager',
    'admin_password' => '',
    // Kamida 32 ta tasodifiy belgi. O'zgartirilsa, barcha sessiyalar yopiladi.
    'auth_secret' => '',

    // Saytning to'liq manzili, masalan https://oltinbel.uz
    'site_url' => '',
    // Sayt mehmonlarga ochilganda true qiling: qidiruv tizimlari indekslay boshlaydi.
    'indexable' => false,
    // Search Console va Yandex Webmaster bergan metategning faqat content="..." ichidagi kodi.
    'google_verification' => '',
    'yandex_verification' => '',

    // Bo'sh qolsa, arizalar faqat /admin jurnalida ko'rinadi.
    'telegram_bot_token' => '',
    'telegram_chat_id' => '',
    // https://portal.example/rest/123/secret/
    'bitrix24_webhook_url' => '',

    // Faqat hosting oldida har doim o'zi IP yozadigan proxy bo'lsa, masalan HTTP_X_REAL_IP.
    'trusted_ip_key' => '',
];

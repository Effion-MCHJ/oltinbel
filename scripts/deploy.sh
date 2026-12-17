#!/bin/sh
# cPanel > Git Version Control > Deploy HEAD Commit shu skriptni ishga tushiradi.
# config.php, yuklangan rasmlar va cPanel yozgan PHP sozlamasi saqlanib qoladi.
# Domen papkasi public_html bo'lmasa, WEB ni o'zgartiring; oltinbel-app shu papkaning yonida turishi kerak.
set -eu
cd "$(dirname "$0")/.."
WEB=~/public_html
APP=$(dirname "$WEB")/oltinbel-app

mkdir -p "$WEB/uploads" "$APP"
# Avval CSS/JS: yangi sahifa hali yuklanmagan faylga ishora qilmasin.
cp -R public_html/assets public_html/media "$WEB/"
cp -R oltinbel-app/. "$APP/"
cp public_html/uploads/.htaccess "$WEB/uploads/.htaccess"
[ -f "$WEB/.user.ini" ] || cp public_html/.user.ini "$WEB/.user.ini"

# MultiPHP Manager tanlangan PHP versiyasini .htaccess ichidagi "# php -- BEGIN/END" blokida saqlaydi.
PHP_BLOCK=$(sed -n '/^# php -- BEGIN/,/^# php -- END/p' "$WEB/.htaccess" 2>/dev/null || true)
{ cat public_html/.htaccess; [ -z "$PHP_BLOCK" ] || printf '\n%s\n' "$PHP_BLOCK"; } > "$WEB/.htaccess.new"
mv "$WEB/.htaccess.new" "$WEB/.htaccess"
cp public_html/index.php "$WEB/index.php"
echo "Deploy tayyor: $WEB"

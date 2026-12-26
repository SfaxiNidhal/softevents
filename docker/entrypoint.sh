#!/bin/sh
set -e
cd /var/www/app

echo "Attente de la base de données..."
i=0
until php -r '$u=parse_url(getenv("DATABASE_URL")); new PDO("mysql:host={$u["host"]};dbname=".ltrim($u["path"],"/"), $u["user"], $u["pass"]);' 2>/dev/null; do
  i=$((i+1)); [ "$i" -ge 40 ] && { echo "Base injoignable"; exit 1; }
  sleep 2
done

# Le planificateur passe une commande : il ne migre pas la base
if [ "$#" -gt 0 ]; then exec "$@"; fi

php bin/console doctrine:migrations:migrate -n --allow-no-migration
[ "$DEMO_DATA" = "1" ] && php bin/console app:demo
chown -R www-data:www-data var
echo "Application prête."
exec apache2-foreground

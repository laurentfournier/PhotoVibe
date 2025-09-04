#!/bin/bash

# Lire la ligne DATABASE_URL depuis .env
DB_URL=$(grep DATABASE_URL .env | cut -d '=' -f2 | tr -d '"')

# Extraire les infos de connexion depuis l'URL
DB_USER=$(echo "$DB_URL" | sed -E 's#^mysql://([^:]+):.*#\1#')
DB_PASS=$(echo "$DB_URL" | sed -E 's#^mysql://[^:]+:([^@]+)@.*#\1#')
DB_HOST=$(echo "$DB_URL" | sed -E 's#^mysql://[^@]+@([^:/]+).*#\1#')
DB_PORT=$(echo "$DB_URL" | sed -E 's#^mysql://[^@]+@[^:/]+:([0-9]+).*#\1#')
DB_NAME=$(echo "$DB_URL" | sed -E 's#^.*/([^?]+).*#\1#')

# Commande SQL
SQL_COMMANDS="
TRUNCATE TABLE tag_translation;
ALTER TABLE tag_translation AUTO_INCREMENT = 1;
"

# Exécuter la commande
mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" -e "$SQL_COMMANDS"

echo "✅ Table tag_translation vidée et AUTO_INCREMENT réinitialisé."
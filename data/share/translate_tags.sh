#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "$SCRIPT_DIR/../.." && pwd)"

if [ -f "$PROJECT_ROOT/.env" ]; then
    set -a
    # shellcheck disable=SC1090
    source "$PROJECT_ROOT/.env"
    set +a
else
    echo "Environment file .env not found at $PROJECT_ROOT" >&2
    exit 1
fi

: "${DB_HOST:?DB_HOST is required}"
: "${DB_PORT:?DB_PORT is required}"
: "${DB_NAME:?DB_NAME is required}"
: "${DB_USER:?DB_USER is required}"
: "${DB_PASSWORD:?DB_PASSWORD is required}"
: "${OPENAI_API_KEY:?OPENAI_API_KEY is required}"

SUPPORTED_LOCALES="${SUPPORTED_LOCALES:-fr de es it nl bn}"
OPENAI_BASE_URL="${OPENAI_BASE_URL:-https://api.openai.com}"
OPENAI_MODEL="${OPENAI_MODEL:-gpt-5}"

mysql_cmd=(mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER" "-p$DB_PASSWORD" "$DB_NAME" -B -N)

# Purge existing translations
"${mysql_cmd[@]}" -e "TRUNCATE TABLE tag_translation;"

mysql_escape() {
    printf "%s" "$1" | sed "s/'/''/g"
}

while IFS=$'\t' read -r id source_text source_locale; do
    for locale in $SUPPORTED_LOCALES; do
        if [ "$locale" = "$source_locale" ]; then
            continue
        fi

        prompt="Translate the following text to $locale: $source_text"
        response=$(curl -sS -X POST "$OPENAI_BASE_URL/v1/responses" \
            -H "Authorization: Bearer $OPENAI_API_KEY" \
            -H "Content-Type: application/json" \
            -d @- <<EOF_JSON
{
  "model": "$OPENAI_MODEL",
  "input": [
    {
      "role": "user",
      "content": [
        { "type": "input_text", "text": "$prompt" }
      ]
    }
  ]
}
EOF_JSON
        )
        translation=$(echo "$response" | jq -r '.output[0].content[0].text // empty')
        if [ -z "$translation" ]; then
            echo "Translation missing for tag $id to $locale" >&2
            continue
        fi

        slug=$(echo "$translation" | iconv -t ascii//TRANSLIT | tr '[:upper:]' '[:lower:]' | sed -E 's/[^a-z0-9]+/-/g' | sed -E 's/^-|-?$//g')
        escaped_translation=$(mysql_escape "$translation")
        "${mysql_cmd[@]}" -e "INSERT INTO tag_translation (tag_id, locale, text, slug, approved) VALUES ($id, '$locale', '$escaped_translation', '$slug', 0);"
    done
done < <("${mysql_cmd[@]}" -e "SELECT id, source_text, source_locale FROM tag;")

#!/usr/bin/env bash
set -euo pipefail
set -x

if [ $# -lt 1 ]; then
    echo "Usage: $0 path/to/image" >&2
    exit 1
fi

if [ -z "${OPENAI_API_KEY:-}" ]; then
    echo "OPENAI_API_KEY environment variable is not set" >&2
    exit 1
fi

IMAGE_PATH="$1"
if [ ! -f "$IMAGE_PATH" ]; then
    echo "File not found: $IMAGE_PATH" >&2
    exit 1
fi

MIME=$(file --mime-type -b "$IMAGE_PATH")
B64=$(base64 -w 0 "$IMAGE_PATH")

read -r -d '' PAYLOAD <<JSON
{
    "model": "${OPENAI_MODEL:-gpt-5}",
    "input": [{
        "role": "user",
        "content": [
            {"type": "input_text", "text": "Provide a short, comma-separated list of 8–12 descriptive tags for this image. Use only lowercase, no hashtags, no quotes, no trailing punctuation."},
            {"type": "input_image", "image_url": "data:${MIME};base64,${B64}"}
        ]
    }],
    "max_output_tokens": 80
}
JSON

echo "Request payload:" >&2
echo "$PAYLOAD" | jq '.' >&2

echo "Sending request to OpenAI..." >&2
curl -v https://api.openai.com/v1/responses \
  -H "Authorization: Bearer ${OPENAI_API_KEY}" \
  -H "Content-Type: application/json" \
  -d "$PAYLOAD" | tee /tmp/openai_response.json

echo "\nParsed response:" >&2
jq '.' /tmp/openai_response.json >&2

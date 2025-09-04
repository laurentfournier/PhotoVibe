# BeArtWork / PhotoVibe

This project uses Symfony and requires Composer to manage PHP dependencies.

## Installation

1. Install Composer dependencies:
   ```bash
   composer install
   ```
2. Copy `.env.dev` to `.env` (or create your own `.env`) so application commands can
   load environment variables.
3. Set your OpenAI API key in the environment, for example by adding an
   `OPENAI_API_KEY=sk-...` entry to your `.env` file.

After installing dependencies the `Symfony\UX\TwigComponent\TwigComponentBundle`
class will be available and the application can boot without the
"Did you forget a \"use\" statement for another namespace?" error.

## Image Keywords Pipeline

Upload an image and automatically generate descriptive tags using OpenAI:

```bash
curl -F "image=@/path/cat.jpg" -F "lang=fr" https://localhost:8000/upload
```

To analyze an image from the CLI:

```bash
composer analyze:image /path/cat.jpg fr
```


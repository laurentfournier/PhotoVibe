<?php
namespace App\Service;

use App\AI\ImageTaggerInterface;
use App\AI\OpenAIResponsesTrait;
use App\AI\ImageContentFactory;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class ImageTagService implements ImageTaggerInterface
{
    use OpenAIResponsesTrait;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ImageContentFactory $imageFactory,
        private readonly string $openAiApiKey,
        private readonly ?LoggerInterface $logger = null,
    ) {}

    protected function getHttpClient(): HttpClientInterface { return $this->httpClient; }
    protected function getLogger(): ?LoggerInterface { return $this->logger; }
    protected function getOpenAiApiKey(): string { return $this->openAiApiKey; }

    public function checkConnection(): bool
    {
        try {
            $response = $this->httpClient->request('GET', 'https://api.openai.com/v1/models?limit=1', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->openAiApiKey,
                ],
            ]);

            return $response->getStatusCode() === 200;
        } catch (Throwable $e) {
            $this->logger?->error('OpenAI connectivity check failed', ['exception' => $e]);

            return false;
        }
    }

    public function generateTagsFromImage(string $imagePath, int $maxTags = 12): array
    {
        $content = [
            ['type' => 'input_text', 'text' =>
                'Provide a short, comma-separated list of 8–12 descriptive tags for this image. '.
                'Use only lowercase, no hashtags, no quotes, no trailing punctuation.'],
            $this->imageFactory->buildFromPath($imagePath),
        ];

        $response = $this->openAiResponses($content, [
            'params' => [
                'max_output_tokens' => 80,
            ],
        ]);

        $text = $this->extractOutputText($response);
        $tags = array_filter(array_map('trim', explode(',', mb_strtolower($text))));
        $tags = array_values(array_unique(array_filter($tags, fn($t) => $t !== '' && mb_strlen($t) <= 40)));

        if ($maxTags > 0 && count($tags) > $maxTags) {
            $tags = array_slice($tags, 0, $maxTags);
        }

        if ($this->logger) {
            $this->logger->info('ImageTagService tags', [
                'model' => $response['model'] ?? null,
                'usage' => $response['usage'] ?? null,
                'count' => count($tags),
            ]);
        }

        return $tags;
    }
}

<?php

declare(strict_types=1);

namespace App\Service;

use App\AI\OpenAIResponsesTrait;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ChatGptClient implements ChatGptClientInterface
{
    use OpenAIResponsesTrait;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $openAiApiKey,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    protected function getHttpClient(): HttpClientInterface
    {
        return $this->httpClient;
    }

    protected function getLogger(): ?LoggerInterface
    {
        return $this->logger;
    }

    protected function getOpenAiApiKey(): string
    {
        return $this->openAiApiKey;
    }

    /**
     * @param array<int, array<string, mixed>> $contentItems
     * @param array<string, mixed> $options
     */
    public function respond(array $contentItems, array $options = []): string
    {
        $response = $this->openAiResponses($contentItems, $options);

        return $this->extractOutputText($response);
    }

    /**
     * Translate text from one locale to another using a lightweight model.
     */
    public function translate(string $text, string $sourceLocale, string $targetLocale): string
    {
        $prompt = sprintf(
            'Translate the following text from %s to %s. Respond with the translated text only: "%s"',
            $sourceLocale,
            $targetLocale,
            $text
        );
        $content = [[
            'type' => 'input_text',
            'text' => $prompt,
        ]];

        return trim($this->respond($content, [
            'model'  => 'gpt-4o-mini',
            'params' => ['max_output_tokens' => 60],
        ]));
    }
}

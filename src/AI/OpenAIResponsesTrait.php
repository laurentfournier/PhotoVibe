<?php
namespace App\AI;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Psr\Log\LoggerInterface;

trait OpenAIResponsesTrait
{
    abstract protected function getHttpClient(): HttpClientInterface;
    abstract protected function getLogger(): ?LoggerInterface;
    abstract protected function getOpenAiApiKey(): string;

    protected function openAiResponses(array $contentItems, array $options = []): array
    {
        $http       = $this->getHttpClient();
        $logger     = $this->getLogger();
        $apiKey     = $this->getOpenAiApiKey();

        $model      = $options['model']   ?? ($_ENV['OPENAI_MODEL'] ?? 'gpt-5');
        $timeout    = (float)($options['timeout'] ?? ($_ENV['OPENAI_TIMEOUT'] ?? 30));
        $maxRetries = (int)($options['retries'] ?? ($_ENV['OPENAI_MAX_RETRIES'] ?? 2));

        $payload = [
            'model' => $model,
            'input' => [[
                'role'    => 'user',
                'content' => $contentItems,
            ]],
        ];

        if (!empty($options['params']) && is_array($options['params'])) {
            $payload = array_merge($payload, $options['params']);
        }

        $attempt = 0;
        $startTs = microtime(true);
        $lastEx  = null;

        while ($attempt <= $maxRetries) {
            try {
                $response = $http->request('POST', 'https://api.openai.com/v1/responses', [
                    'timeout' => $timeout,
                    'headers' => [
                        'Authorization' => 'Bearer '.$apiKey,
                        'Content-Type'  => 'application/json',
                    ],
                    'json'    => $payload,
                ]);

                $status  = $response->getStatusCode();
                $content = $response->toArray(false);

                if ($status >= 200 && $status < 300) {
                    $latencyMs = (int)((microtime(true) - $startTs) * 1000);
                    if ($logger) {
                        $logger->info('OpenAI Responses OK', [
                            'model'   => $content['model'] ?? $model,
                            'usage'   => $content['usage'] ?? null,
                            'latency' => $latencyMs.'ms',
                            'attempt' => $attempt,
                        ]);
                    }
                    return $content;
                }

                $errorType = $content['error']['code'] ?? ($content['error']['type'] ?? null);
                if ($status === 429 && $errorType === 'insufficient_quota') {
                    $bodyPreview = substr(json_encode($content), 0, 500);
                    $lastEx      = new \RuntimeException("OpenAI insufficient quota: {$bodyPreview}");
                    break;
                }

                if ($status === 429 || $status >= 500) {
                    $bodyPreview = substr(json_encode($content), 0, 500);
                    $lastEx      = new \RuntimeException("OpenAI error {$status}: {$bodyPreview}");
                    if ($attempt < $maxRetries) {
                        $this->sleepBackoff($attempt);
                        $attempt++;
                        continue;
                    }
                    break;
                }

                $bodyPreview = substr(json_encode($content), 0, 500);
                throw new \RuntimeException("OpenAI error {$status}: {$bodyPreview}");
            } catch (\Throwable $e) {
                $lastEx = $e;
                if ($attempt < $maxRetries) {
                    $this->sleepBackoff($attempt);
                    $attempt++;
                    continue;
                }
            }
            break;
        }

        if ($lastEx) {
            throw new \RuntimeException('OpenAI request failed after retries: '.$lastEx->getMessage(), previous: $lastEx);
        }
        throw new \RuntimeException('OpenAI request failed (unknown error).');
    }

    private function sleepBackoff(int $attempt): void
    {
        $baseMs = 500 * (2 ** max(0, $attempt));
        $jitter = random_int(0, 200);
        usleep(($baseMs + $jitter) * 1000);
    }

    protected function extractOutputText(array $response): string
    {
        if (!empty($response['output_text'])) {
            return (string)$response['output_text'];
        }
        return (string)($response['output'][0]['content'][0]['text'] ?? '');
    }
}

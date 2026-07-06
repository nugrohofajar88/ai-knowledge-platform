<?php

namespace App\Infrastructure\AI;

use App\Domain\Contracts\AIProvider;
use App\Domain\DTO\ChatMessageDTO;
use App\Domain\DTO\ChatRequestDTO;
use App\Domain\DTO\ChatResponseDTO;
use App\Domain\DTO\EmbeddingDTO;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GeminiProvider implements AIProvider
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
    ) {}

    public function embed(string $text): EmbeddingDTO
    {
        $model = config('ai.default_embedding_model');

        $response = $this->client()
            ->post("/models/{$model}:embedContent?key=".urlencode($this->apiKey), [
                'model' => "models/{$model}",
                'content' => ['parts' => [['text' => $text]]],
                'outputDimensionality' => (int) config('ai.embedding_dimensions'),
            ])
            ->throw();

        $vector = $response->json('embedding.values', []);

        return new EmbeddingDTO(
            vector: $vector,
            dimensions: count($vector),
        );
    }

    public function chat(ChatRequestDTO $request): ChatResponseDTO
    {
        $systemInstruction = null;
        $contents = [];

        foreach ($request->messages as $message) {
            if ($message->role === 'system') {
                $systemInstruction = $message->content;

                continue;
            }

            $contents[] = [
                'role' => $message->role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $message->content]],
            ];
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $request->temperature,
            ],
        ];

        if ($systemInstruction !== null) {
            $payload['systemInstruction'] = ['parts' => [['text' => $systemInstruction]]];
        }

        $response = $this->client()
            ->post("/models/{$request->model}:generateContent?key=".urlencode($this->apiKey), $payload)
            ->throw();

        $content = $response->json('candidates.0.content.parts.0.text');

        if ($content === null) {
            Log::warning('Gemini returned no candidate content', ['response' => $response->json()]);
            $content = '';
        }

        return new ChatResponseDTO(
            content: $content,
            model: $request->model,
            tokensUsed: $response->json('usageMetadata.totalTokenCount'),
        );
    }

    public function summarize(string $text, array $options = []): string
    {
        $request = new ChatRequestDTO(
            messages: [
                new ChatMessageDTO('system', 'Ringkas teks berikut secara singkat, jelas, dan akurat tanpa menambah informasi baru.'),
                new ChatMessageDTO('user', Str::limit($text, 20000, '')),
            ],
            model: $options['model'] ?? config('ai.default_chat_model'),
            temperature: (float) config('ai.temperature'),
            maxContext: (int) config('ai.max_context'),
        );

        return $this->chat($request)->content;
    }

    private function client()
    {
        return Http::baseUrl($this->baseUrl)->acceptJson();
    }
}

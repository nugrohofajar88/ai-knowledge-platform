<?php

namespace Tests\Unit;

use App\Application\Services\PromptBuilder;
use App\Domain\Contracts\PromptTemplate;
use App\Domain\DTO\ChatMessageDTO;
use App\Domain\DTO\DocumentChunkDTO;
use Tests\TestCase;

class PromptBuilderVersioningTest extends TestCase
{
    public function test_it_delegates_prompt_construction_to_the_injected_template(): void
    {
        $template = new class implements PromptTemplate
        {
            public function systemPrompt(): string
            {
                return 'system-v-test';
            }

            public function chatPrompt(string $question, array $contextChunks, array $history): array
            {
                return [
                    new ChatMessageDTO('system', $this->systemPrompt()),
                    new ChatMessageDTO('user', $question),
                ];
            }
        };

        config(['ai.temperature' => 0.5, 'ai.max_context' => 500]);

        $request = (new PromptBuilder($template))->build('What is X?', [], [], 'gemini-2.5-flash');

        $this->assertSame('gemini-2.5-flash', $request->model);
        $this->assertSame(0.5, $request->temperature);
        $this->assertSame(500, $request->maxContext);
        $this->assertSame('system-v-test', $request->messages[0]->content);
        $this->assertSame('What is X?', $request->messages[1]->content);
    }

    public function test_it_trims_context_chunks_to_fit_the_configured_max_context_budget(): void
    {
        $template = new class implements PromptTemplate
        {
            public array $capturedChunks = [];

            public function systemPrompt(): string
            {
                return '';
            }

            public function chatPrompt(string $question, array $contextChunks, array $history): array
            {
                $this->capturedChunks = $contextChunks;

                return [new ChatMessageDTO('user', $question)];
            }
        };

        config(['ai.max_context' => 15]);

        $chunks = [
            new DocumentChunkDTO(documentId: 1, chunkIndex: 0, pageNumber: 1, content: str_repeat('a', 10)),
            new DocumentChunkDTO(documentId: 1, chunkIndex: 1, pageNumber: 1, content: str_repeat('b', 10)),
        ];

        (new PromptBuilder($template))->build('question', $chunks, [], 'gemini-2.5-flash');

        $this->assertCount(1, $template->capturedChunks);
        $this->assertSame($chunks[0], $template->capturedChunks[0]);
    }
}

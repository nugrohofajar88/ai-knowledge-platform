<?php

namespace App\Infrastructure\Prompt;

use App\Domain\Contracts\PromptTemplate;
use App\Domain\DTO\ChatMessageDTO;

class PromptTemplateV1 implements PromptTemplate
{
    public function systemPrompt(): string
    {
        return <<<'PROMPT'
        Kamu adalah asisten AI yang menjawab pertanyaan HANYA berdasarkan konteks dokumen yang diberikan di bawah ini.

        Aturan:
        - Jawab hanya berdasarkan informasi yang ada di dalam konteks.
        - Jika jawaban tidak ditemukan di dalam konteks, katakan dengan jelas bahwa kamu tidak menemukan informasinya di dokumen. Jangan mengarang jawaban.
        - Sertakan referensi halaman dokumen yang relevan saat menjawab, jika memungkinkan.
        - Jawab secara ringkas, jelas, dan akurat.
        PROMPT;
    }

    public function chatPrompt(string $question, array $contextChunks, array $history): array
    {
        $messages = [new ChatMessageDTO('system', $this->systemPrompt())];

        array_push($messages, ...$history);

        $context = empty($contextChunks)
            ? '(Tidak ada konteks dokumen yang relevan ditemukan.)'
            : collect($contextChunks)
                ->map(fn ($chunk) => "[Dokumen: {$chunk->documentTitle}, Halaman {$chunk->pageNumber}]\n{$chunk->content}")
                ->implode("\n\n---\n\n");

        $messages[] = new ChatMessageDTO(
            'user',
            "Konteks dokumen:\n\n{$context}\n\nPertanyaan: {$question}",
        );

        return $messages;
    }
}

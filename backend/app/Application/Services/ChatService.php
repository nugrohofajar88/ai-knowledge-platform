<?php

namespace App\Application\Services;

use App\Domain\Contracts\AIProvider;
use App\Domain\Contracts\MessageRepository;
use App\Domain\DTO\AnswerDTO;
use App\Domain\DTO\CitationDTO;
use App\Domain\DTO\DocumentRefDTO;
use App\Domain\Models\Conversation;
use Illuminate\Support\Str;

class ChatService
{
    public function __construct(
        private readonly AIProvider $ai,
        private readonly RetrievalService $retrieval,
        private readonly PromptBuilder $promptBuilder,
        private readonly MessageRepository $messages,
    ) {}

    /**
     * @param  int[]  $selectedDocumentIds
     */
    public function ask(Conversation $conversation, string $question, array $selectedDocumentIds, string $model): AnswerDTO
    {
        $history = $this->messages->recentHistory($conversation->id, (int) config('ai.history_limit'));

        $queryEmbedding = $this->ai->embed($question);

        $contextChunks = $this->retrieval->retrieve(
            $conversation->workspace_id,
            $queryEmbedding,
            $selectedDocumentIds,
        );

        $request = $this->promptBuilder->build($question, $contextChunks, $history, $model);

        $response = $this->ai->chat($request);

        $citations = array_map(
            fn ($chunk) => new CitationDTO(
                chunkId: $chunk->id,
                document: new DocumentRefDTO($chunk->documentId, $chunk->documentTitle ?? ''),
                pageNumber: $chunk->pageNumber,
                snippet: Str::limit($chunk->content, 280),
                similarityScore: $chunk->similarityScore ?? 0.0,
            ),
            $contextChunks,
        );

        return new AnswerDTO($response, $citations);
    }
}

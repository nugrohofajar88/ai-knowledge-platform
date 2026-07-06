<?php

namespace App\Application\Actions;

use App\Application\Services\ChatService;
use App\Domain\Contracts\MessageRepository;
use App\Domain\DTO\AnswerDTO;
use App\Domain\Enums\MessageRole;
use App\Domain\Models\Conversation;
use Illuminate\Support\Facades\DB;

class AskQuestionAction
{
    public function __construct(
        private readonly ChatService $chat,
        private readonly MessageRepository $messages,
    ) {}

    /**
     * @param  int[]  $selectedDocumentIds
     */
    public function execute(Conversation $conversation, string $content, array $selectedDocumentIds, ?string $modelShorthand): AnswerDTO
    {
        $model = $this->resolveModel($modelShorthand);

        $this->messages->create(
            conversationId: $conversation->id,
            role: MessageRole::User,
            content: $content,
            usedDocumentIds: $selectedDocumentIds !== [] ? $selectedDocumentIds : null,
        );

        $answer = $this->chat->ask($conversation, $content, $selectedDocumentIds, $model);

        DB::transaction(function () use ($conversation, $answer): void {
            $assistantMessage = $this->messages->create(
                conversationId: $conversation->id,
                role: MessageRole::Assistant,
                content: $answer->message->content,
                model: $answer->message->model,
                promptVersion: config('ai.prompt_version'),
            );

            $this->messages->saveCitations($assistantMessage, $answer->citations);
        });

        return $answer;
    }

    private function resolveModel(?string $shorthand): string
    {
        return match ($shorthand) {
            'pro' => config('ai.advanced_chat_model'),
            default => config('ai.default_chat_model'),
        };
    }
}

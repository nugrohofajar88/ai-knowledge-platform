<?php

namespace App\Http\Controllers\Api;

use App\Application\Actions\AskQuestionAction;
use App\Domain\Contracts\ConversationRepository;
use App\Domain\Contracts\MessageRepository;
use App\Domain\Models\Conversation;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\MessageResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(
        private readonly ConversationRepository $conversations,
        private readonly MessageRepository $messages,
    ) {}

    public function index(Request $request, int $conversation): JsonResponse
    {
        $conversation = $this->authorizedConversation($request, $conversation);

        return response()->json([
            'data' => MessageResource::collection($this->messages->listByConversation($conversation->id)),
        ]);
    }

    public function store(StoreMessageRequest $request, int $conversation, AskQuestionAction $action): JsonResponse
    {
        $conversation = $this->authorizedConversation($request, $conversation);

        $answer = $action->execute(
            $conversation,
            $request->string('content')->toString(),
            $request->input('document_ids', []),
            $request->input('model'),
        );

        return response()->json(['data' => $answer->toArray()], 201);
    }

    private function authorizedConversation(Request $request, int $id): Conversation
    {
        $conversation = $this->conversations->findOrFail($id);
        $workspace = $request->user()->defaultWorkspace();

        abort_unless($workspace && $conversation->workspace_id === $workspace->id, 403);

        return $conversation;
    }
}

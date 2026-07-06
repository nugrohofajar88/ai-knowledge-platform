<?php

namespace App\Http\Controllers\Api;

use App\Application\Actions\CreateConversationAction;
use App\Domain\Contracts\ConversationRepository;
use App\Domain\Models\Conversation;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct(
        private readonly ConversationRepository $conversations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $workspace = $request->user()->defaultWorkspace();

        return response()->json([
            'data' => ConversationResource::collection($this->conversations->listByWorkspace($workspace->id)),
        ]);
    }

    public function store(Request $request, CreateConversationAction $action): JsonResponse
    {
        $request->validate(['title' => ['nullable', 'string', 'max:255']]);

        $workspace = $request->user()->defaultWorkspace();
        $title = $request->string('title')->toString();

        $conversation = $action->execute($workspace, $request->user(), $title !== '' ? $title : null);

        return response()->json(['data' => new ConversationResource($conversation)], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->conversations->delete($this->authorizedConversation($request, $id));

        return response()->json(null, 204);
    }

    private function authorizedConversation(Request $request, int $id): Conversation
    {
        $conversation = $this->conversations->findOrFail($id);
        $workspace = $request->user()->defaultWorkspace();

        abort_unless($workspace && $conversation->workspace_id === $workspace->id, 403);

        return $conversation;
    }
}

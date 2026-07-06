<?php

namespace App\Http\Controllers\Api;

use App\Application\Actions\DeleteDocumentAction;
use App\Application\Actions\UploadDocumentsAction;
use App\Domain\Contracts\DocumentRepository;
use App\Domain\Models\Document;
use App\Http\Controllers\Controller;
use App\Http\Requests\UploadDocumentRequest;
use App\Http\Resources\DocumentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentRepository $documents,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $workspace = $request->user()->defaultWorkspace();

        return response()->json([
            'data' => DocumentResource::collection($this->documents->listByWorkspace($workspace->id)),
        ]);
    }

    public function store(UploadDocumentRequest $request, UploadDocumentsAction $action): JsonResponse
    {
        $workspace = $request->user()->defaultWorkspace();

        $documents = $action->execute($workspace, $request->user(), $request->file('files'));

        return response()->json([
            'data' => DocumentResource::collection(collect($documents)),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => new DocumentResource($this->authorizedDocument($request, $id)),
        ]);
    }

    public function destroy(Request $request, int $id, DeleteDocumentAction $action): JsonResponse
    {
        $action->execute($this->authorizedDocument($request, $id), $request->user());

        return response()->json(null, 204);
    }

    private function authorizedDocument(Request $request, int $id): Document
    {
        $document = $this->documents->findOrFail($id);
        $workspace = $request->user()->defaultWorkspace();

        abort_unless($workspace && $document->workspace_id === $workspace->id, 403);

        return $document;
    }
}

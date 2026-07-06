# Architecture v1.0 (LOCKED)

> Status: **Locked**. Ini adalah fondasi arsitektur untuk MVP PDF Knowledge Q&A. Perubahan berikutnya seharusnya berupa **penambahan fitur di atas struktur ini**, bukan perubahan struktur inti (Domain/Application/Infrastructure, Contracts, DTO boundary). Kalau suatu saat ditemukan bug desain yang memaksa perubahan struktural, dokumentasikan sebagai versi baru (mis. `18-architecture-v1.1.md`) beserta alasannya, jangan menimpa dokumen ini.

## Context

Scope MVP: **upload beberapa PDF → chunking → embedding → RAG → jawab pertanyaan dengan citation**, dengan arsitektur yang provider-agnostic dan DTO-first agar bisa berkembang jadi SaaS ("Knowledge Workspace AI", lihat `docs/01-vision.md` s.d. `docs/16-risk-analysis.md`) tanpa refactor besar.

**Stack**: Laravel (PHP 8.4/Herd) untuk backend API + Supabase (Postgres/pgvector untuk data & vector, Storage untuk file — dipakai murni sebagai infrastruktur, bukan Supabase Auth/SDK langsung) + React/Vite/TS SPA terpisah untuk frontend + Google Gemini (`gemini-2.5-flash` default, `gemini-2.5-pro` opsi advanced, `text-embedding-004` untuk embedding).

**Prasyarat eksternal (di luar kendali coding)**: user perlu menyiapkan project Supabase (extension `vector` aktif, bucket Storage, connection string) dan API key Gemini, lalu mengisi `.env`.

## Prinsip Arsitektur

1. **DTO di semua boundary antar-service** — service tidak saling lempar array mentah, tapi value object bertipe (`ChatRequestDTO`, `ChatResponseDTO`, `EmbeddingDTO`, `DocumentDTO`, `DocumentChunkDTO`, `CitationDTO`, `AnswerDTO`, dst).
2. **Layering eksplisit Domain / Application / Infrastructure**:
   - **Domain** (`app/Domain/`): Contracts (interface), DTO, Enums, Eloquent Models, Casts — tidak bergantung ke vendor/SDK eksternal manapun.
   - **Application** (`app/Application/`): Services (logic domain: `ChunkerService`, `RetrievalService`, `PromptBuilder`, `ChatService`) dan Actions (orkestrasi use-case per endpoint: `AskQuestionAction`, `UploadDocumentsAction`, dst) dan Jobs — hanya bergantung ke `Domain\Contracts` & `Domain\DTO`, tidak tahu detail Gemini/Supabase.
   - **Infrastructure** (`app/Infrastructure/`): implementasi konkret (`GeminiProvider`, `SupabaseVectorStore`, `SupabaseStorageProvider`, `SmalotPdfExtractor`, `PromptTemplateV1`, Eloquent repositories) yang mengimplementasikan `Domain\Contracts`.
   - **Http** (`app/Http/`): presentation layer tipis — Controller memvalidasi (FormRequest) → panggil Action → kembalikan Resource.
3. **Dependency Inversion**: semua panah dependency mengarah ke `Contracts`, tidak pernah sebaliknya. Mengganti provider (mis. Gemini → OpenAI, Supabase pgvector → Qdrant/Pinecone, Supabase Storage → S3/R2, PDF parser → OCR) = tambah class baru + ubah binding di `AIServiceProvider` + config, **tanpa** menyentuh Controllers/Services/Actions.
4. **Konfigurasi, bukan hardcode**: semua parameter tuning AI (model, top_k, temperature, chunk_size, chunk_overlap, max_context, prompt_version, history_limit) hidup di `config/ai.php`; kredensial provider di `config/services.php`.
5. **Prompt versioning**: `PromptBuilder` resolve `PromptTemplate` berdasarkan `config('ai.prompt_version')`; setiap `messages` row menyimpan `prompt_version` yang menghasilkannya, agar histori tetap traceable saat prompt berubah.
6. **Citation sebagai object bertingkat**: `CitationDTO { chunkId, document: DocumentRefDTO{id,title}, pageNumber, snippet, similarityScore }` — nested, siap dipakai frontend dan siap untuk fitur PDF highlighting nanti.
7. **RetrievalService menerima `selectedDocumentIds` eksplisit** — bukan hanya scoping ke workspace, sehingga fitur "pilih dokumen mana yang dipakai untuk retrieval" (`DocumentPicker` di frontend) didukung dari awal.
8. **ChatService mengelola conversation memory**: alur `Conversation → Last Messages → Retrieved Context → PromptBuilder → Gemini`, bukan retrieval-only.
9. **Streaming-ready tanpa kode setengah jadi**: `AIProvider::chat(ChatRequestDTO): ChatResponseDTO` menerima satu DTO utuh, sehingga varian `chatStream()` bisa ditambahkan ke interface nanti secara aditif tanpa mengubah `ChatService`/`RetrievalService`/`PromptBuilder`. Method streaming **tidak** dibuat sekarang.
10. **Export-ready tanpa perubahan skema**: `conversations`/`messages` sudah terurut & berisi teks polos, cukup untuk `ExportConversationAction` (Markdown/PDF) di masa depan.

## 1. Folder Structure

```
backend/
  app/
    Domain/
      Contracts/
        AIProvider.php
        VectorStore.php
        StorageProvider.php
        PdfExtractor.php
        PromptTemplate.php
        DocumentRepository.php
        ConversationRepository.php
        MessageRepository.php
      DTO/
        ChatMessageDTO.php
        ChatRequestDTO.php
        ChatResponseDTO.php
        EmbeddingDTO.php
        DocumentDTO.php
        DocumentChunkDTO.php
        DocumentRefDTO.php
        CitationDTO.php
        AnswerDTO.php
      Enums/
        DocumentStatus.php   # uploaded|extracting|chunking|embedding|ready|failed
        MessageRole.php      # user|assistant
        WorkspaceRole.php    # owner|member
      Models/
        User.php Workspace.php WorkspaceMember.php
        Document.php DocumentPage.php DocumentChunk.php
        Conversation.php Message.php MessageCitation.php
        ActivityLog.php
      Casts/
        Vector.php           # array<float> <-> pgvector literal
    Application/
      Services/
        ChunkerService.php
        RetrievalService.php
        PromptBuilder.php
        ChatService.php
        ActivityLogger.php
      Actions/
        RegisterUserAction.php
        LoginUserAction.php
        UploadDocumentsAction.php
        DeleteDocumentAction.php
        CreateConversationAction.php
        AskQuestionAction.php
      Jobs/
        ExtractDocumentJob.php
        ChunkDocumentJob.php
        EmbeddingDocumentJob.php
    Infrastructure/
      AI/
        GeminiProvider.php
      VectorStore/
        SupabaseVectorStore.php
      Storage/
        SupabaseStorageProvider.php
      Pdf/
        SmalotPdfExtractor.php
      Prompt/
        PromptTemplateV1.php
      Persistence/
        EloquentDocumentRepository.php
        EloquentConversationRepository.php
        EloquentMessageRepository.php
    Providers/
      AppServiceProvider.php
      AIServiceProvider.php
    Http/
      Controllers/Api/
        AuthController.php DocumentController.php
        ConversationController.php MessageController.php
      Requests/
        RegisterRequest.php LoginRequest.php
        UploadDocumentRequest.php StoreMessageRequest.php
      Resources/
        DocumentResource.php ConversationResource.php
        MessageResource.php CitationResource.php
  config/
    ai.php
    vectorstore.php
    storage_provider.php
    services.php          # + key 'gemini' (api_key, base_url)
  database/migrations/... (lihat ERD)
  routes/api.php
  tests/
    Feature/AuthTest.php
    Feature/DocumentUploadTest.php
    Feature/ConversationMessageTest.php
    Unit/ChunkerServiceTest.php
    Unit/PromptBuilderVersioningTest.php
    Unit/RetrievalServiceSelectedDocumentsTest.php

frontend/
  src/
    api/client.ts
    context/AuthContext.tsx
    pages/Login.tsx Register.tsx Documents.tsx Chat.tsx
    components/
      DocumentList.tsx DocumentUploadForm.tsx DocumentPicker.tsx
      ConversationSidebar.tsx ChatWindow.tsx CitationList.tsx
    types/index.ts   # cermin DTO backend
```

## 2. Config `ai.php`

```php
return [
    'provider' => env('AI_PROVIDER', 'gemini'),
    'default_chat_model' => env('AI_DEFAULT_CHAT_MODEL', 'gemini-2.5-flash'),
    'advanced_chat_model' => env('AI_ADVANCED_CHAT_MODEL', 'gemini-2.5-pro'),
    'default_embedding_model' => env('AI_DEFAULT_EMBEDDING_MODEL', 'text-embedding-004'),
    'embedding_dimensions' => env('AI_EMBEDDING_DIMENSIONS', 768),
    'top_k' => env('AI_TOP_K', 8),
    'temperature' => env('AI_TEMPERATURE', 0.3),
    'chunk_size' => env('AI_CHUNK_SIZE', 800),
    'chunk_overlap' => env('AI_CHUNK_OVERLAP', 150),
    'max_context' => env('AI_MAX_CONTEXT', 12000),
    'prompt_version' => env('AI_PROMPT_VERSION', 'v1'),
    'history_limit' => env('AI_HISTORY_LIMIT', 10),
];
```
`config/vectorstore.php`: `['driver' => env('VECTOR_STORE_DRIVER', 'supabase')]`
`config/storage_provider.php`: `['driver' => env('STORAGE_PROVIDER_DRIVER', 'supabase')]`

## 3. Database ERD

```mermaid
erDiagram
    USERS ||--o{ WORKSPACES : owns
    USERS ||--o{ WORKSPACE_MEMBERS : "is member"
    WORKSPACES ||--o{ WORKSPACE_MEMBERS : has
    WORKSPACES ||--o{ DOCUMENTS : contains
    USERS ||--o{ DOCUMENTS : uploads
    DOCUMENTS ||--o{ DOCUMENT_PAGES : "extracted into"
    DOCUMENTS ||--o{ DOCUMENT_CHUNKS : "chunked into"
    WORKSPACES ||--o{ CONVERSATIONS : has
    USERS ||--o{ CONVERSATIONS : starts
    CONVERSATIONS ||--o{ MESSAGES : contains
    MESSAGES ||--o{ MESSAGE_CITATIONS : cites
    DOCUMENT_CHUNKS ||--o{ MESSAGE_CITATIONS : "referenced by"
    DOCUMENTS ||--o{ MESSAGE_CITATIONS : "referenced by"
    WORKSPACES ||--o{ ACTIVITY_LOGS : logs
    USERS ||--o{ ACTIVITY_LOGS : performs

    USERS { bigint id PK, string name, string email UK, string password }
    WORKSPACES { bigint id PK, string name, bigint owner_id FK }
    WORKSPACE_MEMBERS { bigint id PK, bigint workspace_id FK, bigint user_id FK, string role }
    DOCUMENTS { bigint id PK, bigint workspace_id FK, bigint uploaded_by FK, string title, string file_path, string disk, bigint file_size, int page_count, string status, text error_message }
    DOCUMENT_PAGES { bigint id PK, bigint document_id FK, int page_number, text content }
    DOCUMENT_CHUNKS { bigint id PK, bigint document_id FK, int chunk_index, int page_number, text content, vector embedding, int token_count }
    CONVERSATIONS { bigint id PK, bigint workspace_id FK, bigint user_id FK, string title }
    MESSAGES { bigint id PK, bigint conversation_id FK, string role, text content, string model, string prompt_version, json used_document_ids }
    MESSAGE_CITATIONS { bigint id PK, bigint message_id FK, bigint document_chunk_id FK, bigint document_id FK, float similarity_score, int page_number, text snippet }
    ACTIVITY_LOGS { bigint id PK, bigint workspace_id FK, bigint user_id FK, string action, string subject_type, bigint subject_id, json meta }
```

## 4. Sequence Diagram — Upload PDF

```mermaid
sequenceDiagram
    participant FE as React SPA
    participant DC as DocumentController
    participant SP as StorageProvider
    participant DB as DB (Documents/Pages/Chunks)
    participant EJ as ExtractDocumentJob
    participant PE as PdfExtractor
    participant CJ as ChunkDocumentJob
    participant CS as ChunkerService
    participant BJ as EmbeddingDocumentJob
    participant AI as AIProvider
    participant VS as VectorStore

    FE->>DC: POST /api/documents (files[])
    DC->>SP: put(file)
    SP-->>DC: stored path
    DC->>DB: create Document(status=uploaded)
    DC->>EJ: chain([Extract,Chunk,Embedding])->dispatch()
    DC-->>FE: 201 {document}
    Note over EJ,BJ: async via queue worker
    EJ->>DB: status=extracting
    EJ->>SP: get(path)
    EJ->>PE: extract(content)
    PE-->>EJ: pages[]
    EJ->>DB: insert DocumentPage rows
    CJ->>DB: status=chunking
    CJ->>CS: chunk(pages,size,overlap)
    CS-->>CJ: DocumentChunkDTO[]
    CJ->>DB: insert DocumentChunk rows (embedding=null)
    BJ->>DB: status=embedding
    BJ->>AI: embed(texts, batch)
    AI-->>BJ: EmbeddingDTO[]
    BJ->>VS: upsert(collection, records)
    BJ->>DB: status=ready
    Note over EJ,BJ: failure di stage manapun -> status=failed + error_message
    FE->>DC: GET /api/documents/{id} (polling)
    DC-->>FE: {status}
```

## 5. Sequence Diagram — Ask Question

```mermaid
sequenceDiagram
    participant FE as React SPA
    participant MC as MessageController
    participant AA as AskQuestionAction
    participant MR as MessageRepository
    participant CS as ChatService
    participant AI as AIProvider
    participant RS as RetrievalService
    participant VS as VectorStore
    participant PB as PromptBuilder

    FE->>MC: POST /conversations/{id}/messages {content, model, document_ids?}
    MC->>AA: execute(conversation, StoreMessageRequest)
    AA->>MR: save Message(role=user)
    AA->>CS: ask(conversation, question, selectedDocumentIds, model)
    CS->>MR: recentHistory(conversationId, historyLimit) -> ChatMessageDTO[]
    CS->>AI: embed(question) -> EmbeddingDTO
    CS->>RS: retrieve(workspaceId, EmbeddingDTO, selectedDocumentIds, topK)
    RS->>VS: search(collection, vector, topK, filters)
    VS-->>RS: DocumentChunkDTO[]
    RS-->>CS: DocumentChunkDTO[]
    CS->>PB: build(question, contextChunks, history, model) [versi = config ai.prompt_version]
    PB-->>CS: ChatRequestDTO
    CS->>AI: chat(ChatRequestDTO) -> ChatResponseDTO
    CS-->>AA: AnswerDTO(response, CitationDTO[])
    AA->>MR: save Message(role=assistant, prompt_version) + MessageCitation[]
    AA-->>MC: AnswerDTO
    MC-->>FE: {message, citations: [{document:{id,title}, page_number, snippet, similarity_score}]}
```

## 6. Class Diagram

```mermaid
classDiagram
    class ChatRequestDTO { +ChatMessageDTO[] messages +string model +float temperature +int maxContext }
    class ChatResponseDTO { +string content +string model }
    class ChatMessageDTO { +string role +string content }
    class EmbeddingDTO { +float[] vector +int dimensions }
    class DocumentChunkDTO { +int id +int documentId +int pageNumber +string content +float similarityScore }
    class DocumentRefDTO { +int id +string title }
    class CitationDTO { +int chunkId +DocumentRefDTO document +int pageNumber +string snippet +float similarityScore }
    class AnswerDTO { +ChatResponseDTO message +CitationDTO[] citations }
    CitationDTO --> DocumentRefDTO
    AnswerDTO --> ChatResponseDTO
    AnswerDTO --> CitationDTO

    class AIProvider { <<interface>> +embed(text) EmbeddingDTO +chat(ChatRequestDTO) ChatResponseDTO +summarize(text) string }
    class GeminiProvider
    AIProvider <|.. GeminiProvider

    class PromptTemplate { <<interface>> +systemPrompt() string +chatPrompt(question, chunks, history) ChatMessageDTO[] }
    class PromptTemplateV1
    PromptTemplate <|.. PromptTemplateV1
    class PromptBuilder { -PromptTemplate template +build(question, chunks, history, model) ChatRequestDTO }
    PromptBuilder --> PromptTemplate

    class RetrievalService { +retrieve(workspaceId, EmbeddingDTO, selectedDocumentIds, topK) DocumentChunkDTO[] }
    RetrievalService --> VectorStore
    class VectorStore { <<interface>> +upsert() +search() +delete() }
    class SupabaseVectorStore
    VectorStore <|.. SupabaseVectorStore

    class ChatService { +ask(conversation, question, selectedDocumentIds, model) AnswerDTO }
    ChatService --> AIProvider
    ChatService --> RetrievalService
    ChatService --> PromptBuilder
    ChatService --> MessageRepository

    class MessageRepository { <<interface>> +recentHistory(conversationId, limit) ChatMessageDTO[] +save(...) }
    class EloquentMessageRepository
    MessageRepository <|.. EloquentMessageRepository

    class AskQuestionAction { +execute(conversation, request) AnswerDTO }
    AskQuestionAction --> ChatService
    AskQuestionAction --> MessageRepository

    class MessageController { +store(conversation, StoreMessageRequest) }
    MessageController --> AskQuestionAction
```

## 7. API Endpoint Specification

| Method | Path | Auth | Body | Response |
|---|---|---|---|---|
| POST | `/api/register` | - | `{name,email,password,password_confirmation}` | `{user, token}` |
| POST | `/api/login` | - | `{email,password}` | `{user, token}` |
| POST | `/api/logout` | Bearer | - | `204` |
| GET | `/api/me` | Bearer | - | `{user, workspace}` |
| GET/POST | `/api/documents` | Bearer | multipart `files[]` | `{data: Document[]}` |
| GET/DELETE | `/api/documents/{id}` | Bearer | - | `{data: Document}` / `204` |
| GET/POST/DELETE | `/api/conversations[/{id}]` | Bearer | `{title?}` | `{data: Conversation}` |
| GET | `/api/conversations/{id}/messages` | Bearer | - | `{data: Message[]}` (nested citations) |
| POST | `/api/conversations/{id}/messages` | Bearer | `{content, model?, document_ids?}` | `{data: AnswerDTO}` |

## Verifikasi

1. `php artisan migrate` ke Supabase Postgres (extension vector + semua tabel + kolom `prompt_version`)
2. `php artisan test` — feature (upload, Q&A dgn history & document filter) + unit (Chunker, PromptBuilder versioning, RetrievalService selectedDocumentIds, AIServiceProvider binding)
3. Manual end-to-end: register → login → upload 2+ PDF → tunggu `ready` → buat percakapan → tanya sesuatu, lanjut tanya follow-up yang bergantung konteks sebelumnya (conversation memory) → pilih subset dokumen via `DocumentPicker` → verifikasi jawaban+citation nested benar → tanya di luar dokumen terpilih → AI bilang tidak tahu
4. Jalankan skill `/verify` sebelum dianggap selesai

---

## Changelog

- **v1.0** (2026-07-06): Versi awal dikunci. DTO-first, layering Domain/Application/Infrastructure, provider-agnostic (AIProvider/VectorStore/StorageProvider/PdfExtractor), prompt versioning, nested CitationDTO, RetrievalService dengan `selectedDocumentIds`, ChatService dengan conversation memory, catatan streaming-ready & export-ready.

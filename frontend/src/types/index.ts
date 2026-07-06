export interface User {
  id: number
  name: string
  email: string
}

export interface Workspace {
  id: number
  name: string
}

export type DocumentStatus =
  | 'uploaded'
  | 'extracting'
  | 'chunking'
  | 'embedding'
  | 'ready'
  | 'failed'

export interface Document {
  id: number
  title: string
  status: DocumentStatus
  page_count: number | null
  file_size: number
  error_message: string | null
  created_at: string
}

export interface Conversation {
  id: number
  title: string | null
  created_at: string
}

export interface DocumentRef {
  id: number
  title: string
}

export interface Citation {
  chunk_id: number
  document: DocumentRef
  page_number: number
  snippet: string
  similarity_score: number
}

export type MessageRole = 'user' | 'assistant'

export interface Message {
  id: number
  role: MessageRole
  content: string
  model: string | null
  prompt_version: string | null
  created_at: string
  citations: Citation[]
}

export interface AnswerResponse {
  message: {
    content: string
    model: string
    tokens_used: number | null
  }
  citations: Citation[]
}

export type ChatModel = 'flash' | 'pro'

import { useState, type FormEvent } from 'react'
import type { ChatModel, Document, Message } from '../types'
import { CitationList } from './CitationList'
import { DocumentPicker } from './DocumentPicker'

interface Props {
  messages: Message[]
  documents: Document[]
  isSending: boolean
  onSend: (content: string, model: ChatModel, documentIds: number[]) => Promise<void>
}

export function ChatWindow({ messages, documents, isSending, onSend }: Props) {
  const [content, setContent] = useState('')
  const [model, setModel] = useState<ChatModel>('flash')
  const [selectedDocumentIds, setSelectedDocumentIds] = useState<number[]>([])

  async function handleSubmit(e: FormEvent) {
    e.preventDefault()
    if (!content.trim() || isSending) return

    const toSend = content
    setContent('')
    await onSend(toSend, model, selectedDocumentIds)
  }

  return (
    <div className="flex flex-1 flex-col">
      <div className="flex-1 space-y-4 overflow-y-auto p-4">
        {messages.length === 0 && (
          <p className="text-sm text-neutral-500">Mulai bertanya tentang isi dokumen yang sudah kamu unggah.</p>
        )}
        {messages.map((message) => (
          <div key={message.id} className={message.role === 'user' ? 'text-right' : 'text-left'}>
            <div
              className={`inline-block max-w-[80%] rounded-lg px-3 py-2 text-left text-sm whitespace-pre-wrap ${
                message.role === 'user'
                  ? 'bg-neutral-900 text-white dark:bg-white dark:text-neutral-900'
                  : 'bg-neutral-100 dark:bg-neutral-900'
              }`}
            >
              {message.content}
              {message.role === 'assistant' && <CitationList citations={message.citations} />}
            </div>
          </div>
        ))}
        {isSending && <p className="text-sm text-neutral-400">AI sedang menjawab...</p>}
      </div>

      <form onSubmit={(e) => void handleSubmit(e)} className="space-y-2 border-t border-neutral-200 p-3 dark:border-neutral-800">
        <DocumentPicker documents={documents} selectedIds={selectedDocumentIds} onChange={setSelectedDocumentIds} />
        <div className="flex items-end gap-2">
          <textarea
            value={content}
            onChange={(e) => setContent(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault()
                void handleSubmit(e)
              }
            }}
            placeholder="Tanya sesuatu tentang dokumenmu..."
            rows={2}
            className="flex-1 resize-none rounded-md border border-neutral-300 bg-transparent px-3 py-2 text-sm focus:ring-2 focus:ring-neutral-400 focus:outline-none dark:border-neutral-700"
          />
          <select
            value={model}
            onChange={(e) => setModel(e.target.value as ChatModel)}
            className="rounded-md border border-neutral-300 bg-transparent px-2 py-2 text-sm dark:border-neutral-700"
          >
            <option value="flash">Flash</option>
            <option value="pro">Pro</option>
          </select>
          <button
            type="submit"
            disabled={isSending || !content.trim()}
            className="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-700 disabled:opacity-50 dark:bg-white dark:text-neutral-900"
          >
            Kirim
          </button>
        </div>
      </form>
    </div>
  )
}

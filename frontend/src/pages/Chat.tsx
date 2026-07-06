import { useCallback, useEffect, useState } from 'react'
import { apiClient } from '../api/client'
import { AppShell } from '../components/AppShell'
import { ChatWindow } from '../components/ChatWindow'
import { ConversationSidebar } from '../components/ConversationSidebar'
import type { AnswerResponse, ChatModel, Conversation, Document, Message } from '../types'

export function Chat() {
  const [conversations, setConversations] = useState<Conversation[]>([])
  const [activeId, setActiveId] = useState<number | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const [documents, setDocuments] = useState<Document[]>([])
  const [isSending, setIsSending] = useState(false)

  const fetchConversations = useCallback(async () => {
    const { data } = await apiClient.get<{ data: Conversation[] }>('/conversations')
    setConversations(data.data)
  }, [])

  const fetchMessages = useCallback(async (conversationId: number) => {
    const { data } = await apiClient.get<{ data: Message[] }>(`/conversations/${conversationId}/messages`)
    setMessages(data.data)
  }, [])

  useEffect(() => {
    void fetchConversations()
    void apiClient.get<{ data: Document[] }>('/documents').then(({ data }) => setDocuments(data.data))
  }, [fetchConversations])

  useEffect(() => {
    if (activeId !== null) void fetchMessages(activeId)
    else setMessages([])
  }, [activeId, fetchMessages])

  async function handleCreate() {
    const { data } = await apiClient.post<{ data: Conversation }>('/conversations', {})
    setConversations((prev) => [data.data, ...prev])
    setActiveId(data.data.id)
    setMessages([])
  }

  async function handleDelete(id: number) {
    await apiClient.delete(`/conversations/${id}`)
    setConversations((prev) => prev.filter((c) => c.id !== id))
    if (activeId === id) {
      setActiveId(null)
      setMessages([])
    }
  }

  async function handleSend(content: string, model: ChatModel, documentIds: number[]) {
    let conversationId = activeId

    if (conversationId === null) {
      const { data } = await apiClient.post<{ data: Conversation }>('/conversations', {})
      conversationId = data.data.id
      setConversations((prev) => [data.data, ...prev])
      setActiveId(conversationId)
    }

    setMessages((prev) => [
      ...prev,
      {
        id: Date.now(),
        role: 'user',
        content,
        model: null,
        prompt_version: null,
        created_at: new Date().toISOString(),
        citations: [],
      },
    ])

    setIsSending(true)
    try {
      const { data } = await apiClient.post<{ data: AnswerResponse }>(`/conversations/${conversationId}/messages`, {
        content,
        model,
        document_ids: documentIds,
      })

      setMessages((prev) => [
        ...prev,
        {
          id: Date.now() + 1,
          role: 'assistant',
          content: data.data.message.content,
          model: data.data.message.model,
          prompt_version: null,
          created_at: new Date().toISOString(),
          citations: data.data.citations,
        },
      ])
    } finally {
      setIsSending(false)
    }
  }

  return (
    <AppShell>
      <div className="flex flex-1 overflow-hidden">
        <ConversationSidebar
          conversations={conversations}
          activeId={activeId}
          onSelect={setActiveId}
          onCreate={() => void handleCreate()}
          onDelete={(id) => void handleDelete(id)}
        />
        <ChatWindow messages={messages} documents={documents} isSending={isSending} onSend={handleSend} />
      </div>
    </AppShell>
  )
}

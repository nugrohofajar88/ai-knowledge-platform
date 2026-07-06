import type { Conversation } from '../types'

interface Props {
  conversations: Conversation[]
  activeId: number | null
  onSelect: (id: number) => void
  onCreate: () => void
  onDelete: (id: number) => void
}

export function ConversationSidebar({ conversations, activeId, onSelect, onCreate, onDelete }: Props) {
  return (
    <div className="flex h-full w-64 shrink-0 flex-col border-r border-neutral-200 dark:border-neutral-800">
      <div className="p-3">
        <button
          onClick={onCreate}
          className="w-full rounded-md bg-neutral-900 px-3 py-2 text-sm font-medium text-white hover:bg-neutral-700 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
        >
          + Percakapan baru
        </button>
      </div>
      <ul className="flex-1 space-y-1 overflow-y-auto px-2">
        {conversations.map((conversation) => (
          <li key={conversation.id} className="group flex items-center gap-1">
            <button
              onClick={() => onSelect(conversation.id)}
              className={`flex-1 truncate rounded-md px-2 py-2 text-left text-sm ${
                activeId === conversation.id
                  ? 'bg-neutral-200 dark:bg-neutral-800'
                  : 'hover:bg-neutral-100 dark:hover:bg-neutral-900'
              }`}
            >
              {conversation.title || 'Percakapan tanpa judul'}
            </button>
            <button
              onClick={() => onDelete(conversation.id)}
              className="hidden px-1 text-xs text-neutral-400 hover:text-red-600 group-hover:block"
              aria-label="Hapus percakapan"
            >
              ✕
            </button>
          </li>
        ))}
      </ul>
    </div>
  )
}

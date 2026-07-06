import { useState } from 'react'
import type { Citation } from '../types'

export function CitationList({ citations }: { citations: Citation[] }) {
  const [isOpen, setIsOpen] = useState(false)

  if (citations.length === 0) return null

  return (
    <div className="mt-2">
      <button
        onClick={() => setIsOpen((prev) => !prev)}
        className="text-xs font-medium text-neutral-500 hover:text-neutral-700 dark:hover:text-neutral-300"
      >
        {isOpen ? 'Sembunyikan sumber' : `Lihat sumber (${citations.length})`}
      </button>
      {isOpen && (
        <ul className="mt-2 space-y-2">
          {citations.map((citation, index) => (
            <li
              key={`${citation.chunk_id}-${index}`}
              className="rounded-md border border-neutral-200 p-2 text-xs dark:border-neutral-800"
            >
              <p className="font-medium">
                {citation.document.title} · Halaman {citation.page_number}
                <span className="ml-2 text-neutral-400">{Math.round(citation.similarity_score * 100)}% relevan</span>
              </p>
              <p className="mt-1 line-clamp-3 text-neutral-500">{citation.snippet}</p>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}

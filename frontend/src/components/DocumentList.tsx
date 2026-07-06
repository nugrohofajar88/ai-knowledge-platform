import type { Document, DocumentStatus } from '../types'

const STATUS_STYLES: Record<DocumentStatus, string> = {
  uploaded: 'bg-neutral-200 text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300',
  extracting: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
  chunking: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
  embedding: 'bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300',
  ready: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
  failed: 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300',
}

const STATUS_LABELS: Record<DocumentStatus, string> = {
  uploaded: 'Menunggu',
  extracting: 'Mengekstrak',
  chunking: 'Memecah teks',
  embedding: 'Membuat embedding',
  ready: 'Siap',
  failed: 'Gagal',
}

interface Props {
  documents: Document[]
  onDelete: (id: number) => void
}

export function DocumentList({ documents, onDelete }: Props) {
  if (documents.length === 0) {
    return <p className="mt-4 text-sm text-neutral-500">Belum ada dokumen. Unggah PDF pertamamu di atas.</p>
  }

  return (
    <ul className="mt-4 divide-y divide-neutral-200 rounded-lg border border-neutral-200 dark:divide-neutral-800 dark:border-neutral-800">
      {documents.map((doc) => (
        <li key={doc.id} className="flex items-center justify-between gap-4 p-3">
          <div className="min-w-0">
            <p className="truncate text-sm font-medium">{doc.title}</p>
            {doc.status === 'failed' && doc.error_message && (
              <p className="truncate text-xs text-red-600">{doc.error_message}</p>
            )}
            {doc.page_count !== null && <p className="text-xs text-neutral-500">{doc.page_count} halaman</p>}
          </div>
          <div className="flex shrink-0 items-center gap-3">
            <span className={`rounded-full px-2.5 py-1 text-xs font-medium ${STATUS_STYLES[doc.status]}`}>
              {STATUS_LABELS[doc.status]}
            </span>
            <button
              onClick={() => onDelete(doc.id)}
              className="text-sm text-neutral-400 hover:text-red-600"
              aria-label={`Hapus ${doc.title}`}
            >
              Hapus
            </button>
          </div>
        </li>
      ))}
    </ul>
  )
}

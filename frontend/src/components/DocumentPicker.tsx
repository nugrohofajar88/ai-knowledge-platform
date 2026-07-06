import type { Document } from '../types'

interface Props {
  documents: Document[]
  selectedIds: number[]
  onChange: (ids: number[]) => void
}

export function DocumentPicker({ documents, selectedIds, onChange }: Props) {
  const readyDocuments = documents.filter((doc) => doc.status === 'ready')

  if (readyDocuments.length === 0) {
    return <p className="text-xs text-neutral-500">Belum ada dokumen yang siap dipakai.</p>
  }

  function toggle(id: number) {
    if (selectedIds.includes(id)) {
      onChange(selectedIds.filter((existing) => existing !== id))
    } else {
      onChange([...selectedIds, id])
    }
  }

  return (
    <div className="space-y-1">
      <p className="text-xs font-medium text-neutral-500">Sumber dokumen (kosongkan = semua dokumen)</p>
      <div className="max-h-28 space-y-1 overflow-y-auto">
        {readyDocuments.map((doc) => (
          <label key={doc.id} className="flex cursor-pointer items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={selectedIds.includes(doc.id)}
              onChange={() => toggle(doc.id)}
              className="rounded border-neutral-300"
            />
            <span className="truncate">{doc.title}</span>
          </label>
        ))}
      </div>
    </div>
  )
}

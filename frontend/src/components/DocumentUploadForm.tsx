import { useRef, useState } from 'react'

interface Props {
  onUpload: (files: File[]) => Promise<void>
}

export function DocumentUploadForm({ onUpload }: Props) {
  const inputRef = useRef<HTMLInputElement>(null)
  const [isUploading, setIsUploading] = useState(false)
  const [error, setError] = useState<string | null>(null)

  async function handleFiles(files: FileList | null) {
    if (!files || files.length === 0) return

    setIsUploading(true)
    setError(null)

    try {
      await onUpload(Array.from(files))
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Gagal mengunggah dokumen.')
    } finally {
      setIsUploading(false)
      if (inputRef.current) inputRef.current.value = ''
    }
  }

  return (
    <div className="rounded-lg border border-dashed border-neutral-300 p-6 text-center dark:border-neutral-700">
      <input
        ref={inputRef}
        type="file"
        accept="application/pdf"
        multiple
        disabled={isUploading}
        onChange={(e) => void handleFiles(e.target.files)}
        className="hidden"
        id="document-upload-input"
      />
      <label
        htmlFor="document-upload-input"
        className="inline-flex cursor-pointer items-center gap-2 rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-700 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
      >
        {isUploading ? 'Mengunggah...' : 'Pilih file PDF'}
      </label>
      <p className="mt-2 text-sm text-neutral-500">Bisa pilih beberapa file PDF sekaligus (maks. 20MB per file)</p>
      {error && <p className="mt-2 text-sm text-red-600">{error}</p>}
    </div>
  )
}

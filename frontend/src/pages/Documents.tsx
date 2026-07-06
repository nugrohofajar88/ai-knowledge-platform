import { useCallback, useEffect, useRef, useState } from 'react'
import { apiClient, extractErrorMessage } from '../api/client'
import { AppShell } from '../components/AppShell'
import { DocumentList } from '../components/DocumentList'
import { DocumentUploadForm } from '../components/DocumentUploadForm'
import type { Document } from '../types'

const PROCESSING_STATUSES = new Set(['uploaded', 'extracting', 'chunking', 'embedding'])

export function Documents() {
  const [documents, setDocuments] = useState<Document[]>([])
  const [error, setError] = useState<string | null>(null)
  const pollRef = useRef<ReturnType<typeof setInterval> | null>(null)

  const fetchDocuments = useCallback(async () => {
    const { data } = await apiClient.get<{ data: Document[] }>('/documents')
    setDocuments(data.data)
  }, [])

  useEffect(() => {
    void fetchDocuments()
  }, [fetchDocuments])

  useEffect(() => {
    const hasProcessing = documents.some((doc) => PROCESSING_STATUSES.has(doc.status))

    if (hasProcessing && !pollRef.current) {
      pollRef.current = setInterval(() => void fetchDocuments(), 3000)
    }

    if (!hasProcessing && pollRef.current) {
      clearInterval(pollRef.current)
      pollRef.current = null
    }

    return () => {
      if (pollRef.current) {
        clearInterval(pollRef.current)
        pollRef.current = null
      }
    }
  }, [documents, fetchDocuments])

  async function handleUpload(files: File[]) {
    setError(null)
    const formData = new FormData()
    files.forEach((file) => formData.append('files[]', file))

    try {
      await apiClient.post('/documents', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      await fetchDocuments()
    } catch (err) {
      setError(extractErrorMessage(err, 'Gagal mengunggah dokumen.'))
      throw err
    }
  }

  async function handleDelete(id: number) {
    await apiClient.delete(`/documents/${id}`)
    await fetchDocuments()
  }

  return (
    <AppShell>
      <div className="mx-auto w-full max-w-2xl overflow-y-auto p-6">
        <h1 className="text-xl font-semibold">Dokumen</h1>
        <p className="mt-1 text-sm text-neutral-500">
          Unggah PDF untuk mulai bertanya jawab dengan AI berdasarkan isinya.
        </p>
        {error && <p className="mt-2 text-sm text-red-600">{error}</p>}
        <div className="mt-4">
          <DocumentUploadForm onUpload={handleUpload} />
        </div>
        <DocumentList documents={documents} onDelete={(id) => void handleDelete(id)} />
      </div>
    </AppShell>
  )
}

import type { ReactNode } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

export function AppShell({ children }: { children: ReactNode }) {
  const { user, workspace, logout } = useAuth()
  const navigate = useNavigate()

  async function handleLogout() {
    await logout()
    navigate('/login')
  }

  return (
    <div className="flex min-h-svh flex-col">
      <header className="flex items-center justify-between border-b border-neutral-200 px-4 py-3 dark:border-neutral-800">
        <div className="flex items-center gap-4">
          <span className="font-semibold">{workspace?.name ?? 'Knowledge Workspace AI'}</span>
          <nav className="flex gap-3 text-sm">
            <Link to="/documents" className="text-neutral-500 hover:text-neutral-900 dark:hover:text-white">
              Dokumen
            </Link>
            <Link to="/chat" className="text-neutral-500 hover:text-neutral-900 dark:hover:text-white">
              Chat
            </Link>
          </nav>
        </div>
        <div className="flex items-center gap-3 text-sm">
          <span className="text-neutral-500">{user?.email}</span>
          <button onClick={() => void handleLogout()} className="text-neutral-500 hover:text-red-600">
            Keluar
          </button>
        </div>
      </header>
      <main className="flex flex-1 flex-col overflow-hidden">{children}</main>
    </div>
  )
}

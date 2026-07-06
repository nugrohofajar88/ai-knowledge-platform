import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react'
import { apiClient, clearStoredToken, getStoredToken, storeToken } from '../api/client'
import type { User, Workspace } from '../types'

interface AuthContextValue {
  user: User | null
  workspace: Workspace | null
  isLoading: boolean
  isAuthenticated: boolean
  login: (email: string, password: string) => Promise<void>
  register: (name: string, email: string, password: string, passwordConfirmation: string) => Promise<void>
  logout: () => Promise<void>
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined)

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null)
  const [workspace, setWorkspace] = useState<Workspace | null>(null)
  const [isLoading, setIsLoading] = useState(true)

  const loadMe = useCallback(async () => {
    if (!getStoredToken()) {
      setIsLoading(false)
      return
    }

    try {
      const { data } = await apiClient.get('/me')
      setUser(data.user)
      setWorkspace(data.workspace)
    } catch {
      clearStoredToken()
      setUser(null)
      setWorkspace(null)
    } finally {
      setIsLoading(false)
    }
  }, [])

  useEffect(() => {
    void loadMe()
  }, [loadMe])

  const login = useCallback(
    async (email: string, password: string) => {
      const { data } = await apiClient.post('/login', { email, password })
      storeToken(data.token)
      await loadMe()
    },
    [loadMe],
  )

  const register = useCallback(
    async (name: string, email: string, password: string, passwordConfirmation: string) => {
      const { data } = await apiClient.post('/register', {
        name,
        email,
        password,
        password_confirmation: passwordConfirmation,
      })
      storeToken(data.token)
      await loadMe()
    },
    [loadMe],
  )

  const logout = useCallback(async () => {
    try {
      await apiClient.post('/logout')
    } finally {
      clearStoredToken()
      setUser(null)
      setWorkspace(null)
    }
  }, [])

  return (
    <AuthContext.Provider
      value={{ user, workspace, isLoading, isAuthenticated: user !== null, login, register, logout }}
    >
      {children}
    </AuthContext.Provider>
  )
}

export function useAuth(): AuthContextValue {
  const context = useContext(AuthContext)

  if (!context) {
    throw new Error('useAuth must be used within an AuthProvider')
  }

  return context
}

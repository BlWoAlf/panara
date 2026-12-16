import { defineStore } from 'pinia'
import apiClient, { setAuthToken } from '@/api/client'

export interface Role {
  id: number
  name: string
  code: string
}

export interface AuthUser {
  id: number
  name: string
  userRoles: Role[]
}

interface TokenResponse {
  token: string
}

let pendingRefresh: Promise<string | null> | null = null

export const useAuthStore = defineStore('auth', {
  state: () => ({
    accessToken: null as string | null,
    user: null as AuthUser | null,
  }),

  getters: {
    isAuthenticated: (state) => state.accessToken !== null,

    hasRole: (state) => (code: string) => state.user?.userRoles.some((role) => role.code === code) ?? false,
  },

  actions: {
    setToken(accessToken: string | null) {
      this.accessToken = accessToken
      setAuthToken(accessToken)
      if (!accessToken) this.user = null
    },

    async login(name: string, password: string) {
      const { data } = await apiClient.post<TokenResponse>('/api/auth/login', { name, password })

      await this.startSession(data.token)
    },

    async register(name: string, password: string) {
      const { data } = await apiClient.post<TokenResponse & AuthUser>('/api/auth/register', {
        name,
        password,
      })

      this.setToken(data.token)
      this.user = { id: data.id, name: data.name, userRoles: data.userRoles }
    },

    async startSession(token: string) {
      try {
        this.setToken(token)
        const { data } = await apiClient.get<AuthUser>('/api/auth/me')
        this.user = data
      } catch (error) {
        this.setToken(null)
        throw error
      }
    },

    refresh(): Promise<string | null> {
      pendingRefresh ??= apiClient.post<TokenResponse>('/api/auth/refresh', {})
        .then(async ({ data }) => {
          await this.startSession(data.token)
          return data.token
        })
        .catch(() => {
          this.setToken(null)
          return null
        })
        .finally(() => {
          pendingRefresh = null
        })
      return pendingRefresh
    },

    async logout() {
      await pendingRefresh
      // The bundle returns 400 if the cookie has already expired.
      await apiClient.post('/api/auth/logout', {}, {
        validateStatus: status => status === 200 || status === 400,
      })
      this.setToken(null)
    },
  },
})

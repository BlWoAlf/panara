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
  token?: string
  refreshToken?: string
  refresh_token?: string
}

function extractRefreshToken(data: TokenResponse): string | null {
  return data.refreshToken ?? data.refresh_token ?? null
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    accessToken: null as string | null,
    refreshToken: null as string | null,
    user: null as AuthUser | null,
  }),

  getters: {
    isAuthenticated: (state) => state.accessToken !== null,

    hasRole: (state) => (code: string) => state.user?.userRoles.some((role) => role.code === code) ?? false,
  },

  actions: {
    setTokens(accessToken: string | null, refreshToken: string | null) {
      this.accessToken = accessToken
      this.refreshToken = refreshToken
      setAuthToken(accessToken)
    },

    async login(name: string, password: string) {
      const { data } = await apiClient.post<TokenResponse>('/api/auth/login', { name, password })

      this.setTokens(data.token ?? null, extractRefreshToken(data))
      await this.fetchMe()
    },

    async register(name: string, password: string) {
      const { data } = await apiClient.post<TokenResponse & AuthUser>('/api/auth/register', {
        name,
        password,
      })

      this.setTokens(data.token ?? null, extractRefreshToken(data))
      this.user = { id: data.id, name: data.name, userRoles: data.userRoles }
    },

    async fetchMe() {
      const { data } = await apiClient.get<AuthUser>('/api/auth/me')
      this.user = data
    },

    async refresh(): Promise<string | null> {
      if (!this.refreshToken) {
        return null
      }

      try {
        const { data } = await apiClient.post<TokenResponse>('/api/auth/refresh', {
          refresh_token: this.refreshToken,
        })

        const newAccessToken = data.token ?? null
        this.setTokens(newAccessToken, extractRefreshToken(data) ?? this.refreshToken)

        return newAccessToken
      } catch {
        this.logout()

        return null
      }
    },

    logout() {
      this.setTokens(null, null)
      this.user = null
    },
  },
})

import axios, { type InternalAxiosRequestConfig } from 'axios'

const apiClient = axios.create({
  withCredentials: true,
  baseURL: import.meta.env.VITE_API_URL ?? 'http://localhost:8080',
  headers: {
    'Content-Type': 'application/json',
  },
})

export function setAuthToken(token: string | null): void {
  if (token) {
    apiClient.defaults.headers.common.Authorization = `Bearer ${token}`
  } else {
    delete apiClient.defaults.headers.common.Authorization
  }
}

type RetriableRequestConfig = InternalAxiosRequestConfig & { _retried?: boolean }

let refreshHandler: (() => Promise<string | null>) | null = null

export function setRefreshHandler(handler: (() => Promise<string | null>) | null): void {
  refreshHandler = handler
}

apiClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    const originalRequest = error.config as RetriableRequestConfig | undefined

    if (error.response?.status === 401 && refreshHandler && originalRequest?.headers.Authorization
      && !originalRequest._retried && !originalRequest.url?.startsWith('/api/auth/')) {
      originalRequest._retried = true

      const current = apiClient.defaults.headers.common.Authorization
      if (!current) return Promise.reject(error)
      if (current !== originalRequest.headers.Authorization) {
        originalRequest.headers.Authorization = current
        return apiClient(originalRequest)
      }

      const newToken = await refreshHandler()
      if (newToken) {
        originalRequest.headers.Authorization = `Bearer ${newToken}`

        return apiClient(originalRequest)
      }
    }

    return Promise.reject(error)
  },
)

export default apiClient

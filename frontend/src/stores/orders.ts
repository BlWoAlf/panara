import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import apiClient from '@/api/client'

interface OrderRow {
  id: number
  vehicle: { id: number; name: string; identifierCode: string } | null
  status: number
  workDatetime: string
}

export interface OrderDetails extends OrderRow {
  description: string | null
  payment: number | null
  worksList: { id: number; name: string; cost: string; time: number }[] | null
  partsList: { id: number; name: string; number: string; cost: string; count: number }[] | null
}

interface OrderPage {
  data: OrderRow[]
}

const pageSize = 20

export const useOrdersStore = defineStore('orders', () => {
  const page = ref(1)
  const rows = ref<OrderRow[]>([])
  const loading = ref(false)
  const failed = ref(false)
  const hasNext = ref(false)
  const first = computed(() => (page.value - 1) * pageSize)
  let activeRequest: AbortController | undefined

  async function loadPage(current = page.value): Promise<void> {
    activeRequest?.abort()
    const request = new AbortController()
    activeRequest = request
    page.value = current
    loading.value = true
    failed.value = false
    hasNext.value = false

    async function fetchRows(pageNumber: number, limit: number) {
      const { data } = await apiClient.get<OrderPage>('/api/admin/orders', {
        params: { page: pageNumber, limit },
        signal: request.signal,
      })
      return data.data
    }

    try {
      const items = await fetchRows(current, pageSize)
      if (request.signal.aborted) return
      if (!items.length && current > 1) {
        await loadPage(current - 1)
        return
      }
      rows.value = items
      if (items.length === pageSize) {
        // API возвращает только page и limit. Запрашиваем первую строку следующей страницы.
        const next = await fetchRows(current * pageSize + 1, 1)
        if (!request.signal.aborted) hasNext.value = next.length > 0
      }
    } catch {
      if (!request.signal.aborted) failed.value = true
    } finally {
      if (activeRequest === request) {
        loading.value = false
        activeRequest = undefined
      }
    }
  }

  async function loadOrder(id: string, signal: AbortSignal): Promise<OrderDetails> {
    const { data } = await apiClient.get<OrderDetails>(`/api/admin/orders/${id}`, { signal })
    return data
  }

  function reset() {
    activeRequest?.abort()
    activeRequest = undefined
    page.value = 1
    rows.value = []
    loading.value = false
    failed.value = false
    hasNext.value = false
  }

  return { page, rows, loading, failed, hasNext, first, loadPage, loadOrder, reset }
})

import assert from 'node:assert/strict'
import { after, test } from 'node:test'
import { createPinia } from 'pinia'
import { createServer } from 'vite'

const vite = await createServer({ server: { middlewareMode: true, ws: false, hmr: false, watch: null } })
after(() => vite.close())
const { useOrdersStore } = await vite.ssrLoadModule('/src/stores/orders.ts')
const { default: api } = await vite.ssrLoadModule('/src/api/client.ts')

test('one request per page, including a full last page', async () => {
  const store = useOrdersStore(createPinia())
  const calls = []
  api.defaults.adapter = async ({ params }) => {
    calls.push(params)
    const data = params.page === 1 ? Array.from({ length: 20 }, (_, id) => ({ id })) : []
    return { data: { data } }
  }
  await store.loadPage(1)
  assert.deepEqual(calls, [{ page: 1, limit: 20 }])
  assert.equal(store.hasNext, true)
  await store.loadPage(2)
  assert.deepEqual(calls, [{ page: 1, limit: 20 }, { page: 2, limit: 20 }])
  assert.equal(store.page, 1)
  assert.equal(store.rows.length, 20)
  assert.equal(store.hasNext, false)
})

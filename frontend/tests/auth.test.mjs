import assert from 'node:assert/strict'
import { after, beforeEach, test } from 'node:test'
import { createPinia } from 'pinia'
import { createServer } from 'vite'

const vite = await createServer({ server: { middlewareMode: true, hmr: false, watch: null } })
after(() => vite.close())
const { useAuthStore } = await vite.ssrLoadModule('/src/stores/auth.ts')
const { default: api, setRefreshHandler } = await vite.ssrLoadModule('/src/api/client.ts')
const user = { id: 1, name: 'admin', userRoles: [{ code: 'ROLE_ADMIN' }] }
let auth

beforeEach(() => {
  auth = useAuthStore(createPinia())
  auth.setToken(null)
  setRefreshHandler(() => auth.refresh())
})

test('reload restores the user and roles using cookies, logout clears the session', async () => {
  const calls = []
  api.defaults.adapter = async config => {
    calls.push(config.url)
    assert.equal(config.withCredentials, true)
    if (config.url === '/api/auth/me') {
      assert.equal(config.headers.Authorization, 'Bearer fresh')
      return { data: user }
    }
    assert.equal(config.data, '{}')
    return { data: { token: 'fresh' } }
  }
  assert.equal(await auth.refresh(), 'fresh')
  assert.equal(auth.hasRole('ROLE_ADMIN'), true)
  await auth.logout()
  assert.equal(auth.user, null)
  assert.equal(auth.isAuthenticated, false)
  assert.equal(api.defaults.headers.common.Authorization, undefined)
  assert.deepEqual(calls, ['/api/auth/refresh', '/api/auth/me', '/api/auth/logout'])
})

test('an expired cookie does not trigger recursive refresh', async () => {
  auth.setToken('expired')
  let calls = 0
  api.defaults.adapter = async config => {
    calls++
    throw { config, response: { status: 401 } }
  }
  assert.equal(await auth.refresh(), null)
  assert.equal(calls, 1)
  assert.equal(auth.isAuthenticated, false)
})

test('concurrent 401 responses share one refresh and retry with the new token', async () => {
  auth.setToken('expired')
  let refreshes = 0
  api.defaults.adapter = async config => {
    if (config.url === '/api/auth/refresh') {
      refreshes++
      return { data: { token: 'fresh' } }
    }
    if (config.headers.Authorization === 'Bearer expired') {
      throw { config, response: { status: 401 } }
    }
    assert.equal(config.headers.Authorization, 'Bearer fresh')
    return { data: config.url === '/api/auth/me' ? user : 'ok' }
  }
  const responses = await Promise.all([api.get('/api/admin/orders'), api.get('/api/admin/orders/1')])
  assert.deepEqual(responses.map(response => response.data), ['ok', 'ok'])
  assert.equal(refreshes, 1)
})

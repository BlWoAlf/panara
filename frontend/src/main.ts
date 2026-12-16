import { createApp } from 'vue'
import { createPinia } from 'pinia'
import './style.css'
import App from './App.vue'
import router from './router'
import { setRefreshHandler } from './api/client'
import { useAuthStore } from './stores/auth'

const pinia = createPinia()
const app = createApp(App)

app.use(pinia)

const auth = useAuthStore(pinia)
setRefreshHandler(async () => {
  const token = await auth.refresh()
  if (!token) await router.replace('/login')
  return token
})

async function bootstrap() {
  await auth.refresh()
  app.use(router)
  await router.isReady()
  app.mount('#app')
}

void bootstrap()

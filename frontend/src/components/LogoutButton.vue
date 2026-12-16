<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const busy = ref(false)
const failed = ref(false)

async function logout() {
  busy.value = true
  failed.value = false
  try {
    await auth.logout()
    await router.replace('/login')
  } catch {
    failed.value = true
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <button type="button" class="rounded border border-neutral-300 px-3 py-1.5 text-sm hover:bg-white disabled:opacity-50"
    :disabled="busy" @click="logout">
    {{ busy ? 'Выходим…' : 'Выйти' }}
  </button>
  <span v-if="failed" role="alert" class="text-sm text-red-700">Не удалось выйти. Попробуйте ещё раз.</span>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()

const name = ref('')
const password = ref('')
const error = ref<string | null>(null)
const isSubmitting = ref(false)

async function onSubmit() {
  error.value = null
  isSubmitting.value = true

  try {
    await auth.login(name.value, password.value)
    router.push('/')
  } catch {
    error.value = 'Неверное имя пользователя или пароль'
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-neutral-50 px-4">
    <form
      class="w-full max-w-sm space-y-5 rounded-xl border border-neutral-200 bg-white p-8 shadow-sm"
      @submit.prevent="onSubmit"
    >
      <h1 class="text-xl font-semibold text-neutral-900">Вход</h1>

      <div class="space-y-1">
        <label for="name" class="block text-sm font-medium text-neutral-700">Имя пользователя</label>
        <input
          id="name"
          v-model="name"
          type="text"
          autocomplete="username"
          required
          class="w-full rounded-md border border-neutral-300 px-3 py-2 text-sm text-neutral-900 outline-none focus:border-neutral-500 focus:ring-1 focus:ring-neutral-500"
        />
      </div>

      <div class="space-y-1">
        <label for="password" class="block text-sm font-medium text-neutral-700">Пароль</label>
        <input
          id="password"
          v-model="password"
          type="password"
          autocomplete="current-password"
          required
          class="w-full rounded-md border border-neutral-300 px-3 py-2 text-sm text-neutral-900 outline-none focus:border-neutral-500 focus:ring-1 focus:ring-neutral-500"
        />
      </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

      <button
        type="submit"
        :disabled="isSubmitting"
        class="w-full rounded-md bg-neutral-900 px-3 py-2 text-sm font-medium text-white transition hover:bg-neutral-700 disabled:cursor-not-allowed disabled:opacity-50"
      >
        {{ isSubmitting ? 'Входим…' : 'Войти' }}
      </button>

      <p class="text-center text-sm text-neutral-500">
        Нет аккаунта?
        <router-link to="/register" class="font-medium text-neutral-900 hover:underline">
          Зарегистрироваться
        </router-link>
      </p>
    </form>
  </div>
</template>

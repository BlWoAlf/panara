<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const auth = useAuthStore()

const name = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const error = ref<string | null>(null)
const isSubmitting = ref(false)

const passwordsMatch = computed(() => password.value === passwordConfirmation.value)

async function onSubmit() {
  error.value = null

  if (!passwordsMatch.value) {
    error.value = 'Пароли не совпадают'
    return
  }

  isSubmitting.value = true

  try {
    await auth.register(name.value, password.value)
    router.push('/')
  } catch {
    error.value = 'Не удалось зарегистрироваться. Проверьте данные и попробуйте снова'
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
      <h1 class="text-xl font-semibold text-neutral-900">Регистрация</h1>

      <div class="space-y-1">
        <label for="name" class="block text-sm font-medium text-neutral-700">Имя пользователя</label>
        <input
          id="name"
          v-model="name"
          type="text"
          autocomplete="username"
          required
          minlength="2"
          maxlength="255"
          pattern="[a-z_]+"
          title="Только латинские буквы в нижнем регистре и символ подчёркивания"
          class="w-full rounded-md border border-neutral-300 px-3 py-2 text-sm text-neutral-900 outline-none focus:border-neutral-500 focus:ring-1 focus:ring-neutral-500"
        />
        <p class="text-xs text-neutral-400">Только латинские буквы в нижнем регистре и «_»</p>
      </div>

      <div class="space-y-1">
        <label for="password" class="block text-sm font-medium text-neutral-700">Пароль</label>
        <input
          id="password"
          v-model="password"
          type="password"
          autocomplete="new-password"
          required
          minlength="6"
          maxlength="72"
          class="w-full rounded-md border border-neutral-300 px-3 py-2 text-sm text-neutral-900 outline-none focus:border-neutral-500 focus:ring-1 focus:ring-neutral-500"
        />
        <p class="text-xs text-neutral-400">От 6 до 72 символов, без пробелов</p>
      </div>

      <div class="space-y-1">
        <label for="password-confirmation" class="block text-sm font-medium text-neutral-700">
          Повторите пароль
        </label>
        <input
          id="password-confirmation"
          v-model="passwordConfirmation"
          type="password"
          autocomplete="new-password"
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
        {{ isSubmitting ? 'Регистрируем…' : 'Зарегистрироваться' }}
      </button>

      <p class="text-center text-sm text-neutral-500">
        Уже есть аккаунт?
        <router-link to="/login" class="font-medium text-neutral-900 hover:underline">Войти</router-link>
      </p>
    </form>
  </div>
</template>

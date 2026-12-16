<script setup lang="ts">
import LogoutButton from '@/components/LogoutButton.vue'
</script>

<template>
  <main class="flex min-h-screen flex-col items-center justify-center gap-4 bg-neutral-50 px-4 text-center">
    <h1 class="text-xl font-semibold">Нет доступа к очереди заявок</h1>
    <p class="text-sm text-neutral-600">Обратитесь к администратору или войдите под другой учётной записью.</p>
    <LogoutButton />
  </main>
</template>

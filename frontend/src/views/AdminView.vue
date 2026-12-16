<script setup lang="ts">
import { onUnmounted } from 'vue'
import { storeToRefs } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import { useOrdersStore } from '@/stores/orders'
import LogoutButton from '@/components/LogoutButton.vue'

const auth = useAuthStore()
const orders = useOrdersStore()
const { page, rows, loading, failed, hasNext, first } = storeToRefs(orders)
const dateFormat = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'short', timeStyle: 'short' })

void orders.loadPage(1)
onUnmounted(() => orders.reset())
</script>

<template>
  <main class="min-h-screen bg-neutral-50 px-4 py-10 text-neutral-900 sm:px-8">
    <section class="mx-auto max-w-5xl">
      <header class="mb-6 flex flex-wrap items-baseline justify-between gap-3">
        <h1 class="text-2xl font-semibold">Очередь заявок</h1>
        <div class="flex items-center gap-4 text-sm text-neutral-600">
          <span>{{ auth.user?.name }}</span>
          <LogoutButton />
        </div>
      </header>
      <div class="overflow-hidden rounded-xl border border-neutral-200 bg-white">
        <table class="w-full text-left text-sm" aria-label="Очередь заявок" :aria-busy="loading">
          <thead class="border-b border-neutral-200 bg-neutral-100 text-neutral-600">
            <tr>
              <th v-for="column in ['Авто', 'Статус', 'Дата']" :key="column" scope="col" class="px-4 py-3 font-medium">{{ column }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-neutral-100">
            <tr v-if="loading || failed || !rows.length">
              <td colspan="3" class="p-8 text-center text-neutral-600" aria-live="polite">
                <template v-if="loading">Загружаем заявки…</template>
                <template v-else-if="failed">
                  Не удалось загрузить заявки.
                  <button class="underline" @click="orders.loadPage()">Повторить</button>
                </template>
                <template v-else>Заявок пока нет</template>
              </td>
            </tr>
            <template v-else>
              <tr v-for="order in rows" :key="order.id" class="relative hover:bg-neutral-50 focus-within:bg-neutral-50">
                <td class="px-4 py-3 font-medium">
                  <RouterLink :to="{ name: 'admin-order', params: { orderId: order.id } }"
                    :aria-label="'Открыть заявку №' + order.id"
                    class="after:absolute after:inset-0 hover:underline focus-visible:underline">
                    {{ order.vehicle ? order.vehicle.name + ' · ' + order.vehicle.identifierCode : 'Не указано' }}
                  </RouterLink>
                </td>
                <td class="px-4 py-3">{{ order.status }}</td>
                <td class="px-4 py-3 tabular-nums"><time :datetime="order.workDatetime">{{ dateFormat.format(new Date(order.workDatetime)) }}</time></td>
              </tr>
            </template>
          </tbody>
        </table>
        <nav aria-label="Страницы заявок" class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 px-4 py-3 text-sm">
          <span>Страница {{ page }}<span v-if="!loading && !failed && rows.length" class="text-neutral-500"> · {{ first + 1 }}–{{ first + rows.length }}</span></span>
          <div class="flex gap-2">
            <button class="rounded border border-neutral-300 px-3 py-1.5 disabled:opacity-40" :disabled="loading || page === 1" @click="orders.loadPage(page - 1)">Назад</button>
            <button class="rounded border border-neutral-300 px-3 py-1.5 disabled:opacity-40" :disabled="loading || !hasNext" @click="orders.loadPage(page + 1)">Далее</button>
          </div>
        </nav>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { isAxiosError } from 'axios'
import { useOrdersStore, type OrderDetails } from '@/stores/orders'

const props = defineProps<{ orderId: string }>()
const orders = useOrdersStore()
const order = ref<OrderDetails | null>(null)
const state = ref<'loading' | 'ready' | 'missing' | 'error'>('loading')
const retry = ref(0)
const dateFormat = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeStyle: 'short' })

watch([() => props.orderId, retry], async ([id], _, onCleanup) => {
  const request = new AbortController()
  onCleanup(() => request.abort())
  state.value = 'loading'
  order.value = null
  try {
    const data = await orders.loadOrder(id, request.signal)
    if (request.signal.aborted) return
    order.value = data
    state.value = 'ready'
  } catch (error) {
    if (request.signal.aborted) return
    state.value = isAxiosError(error) && error.response?.status === 404 ? 'missing' : 'error'
  }
}, { immediate: true })
</script>

<template>
  <main class="min-h-screen bg-neutral-50 px-4 py-10 text-neutral-900 sm:px-8">
    <article class="mx-auto max-w-5xl space-y-6">
      <RouterLink :to="{ name: 'admin' }" class="text-sm text-neutral-600 hover:underline">← К очереди заявок</RouterLink>
      <h1 class="text-2xl font-semibold">Заявка №{{ orderId }}</h1>
      <div v-if="state !== 'ready'" role="status" class="rounded-xl border border-neutral-200 bg-white p-6">
        <p v-if="state === 'loading'">Загружаем заявку…</p>
        <p v-else-if="state === 'missing'">Заявка не найдена.</p>
        <p v-else>Не удалось загрузить заявку. <button class="underline" @click="retry++">Повторить</button></p>
      </div>
      <template v-else-if="order">
        <section class="space-y-5 rounded-xl border border-neutral-200 bg-white p-6">
          <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div><dt class="text-neutral-500">Авто</dt><dd>{{ order.vehicle ? order.vehicle.name + ' · ' + order.vehicle.identifierCode : 'Не указано' }}</dd></div>
            <div><dt class="text-neutral-500">Статус</dt><dd>{{ order.status }}</dd></div>
            <div><dt class="text-neutral-500">Дата работ</dt><dd><time :datetime="order.workDatetime">{{ dateFormat.format(new Date(order.workDatetime)) }}</time></dd></div>
            <div><dt class="text-neutral-500">Оплата</dt><dd>{{ order.payment?.toLocaleString('ru-RU') ?? 'Не указана' }}</dd></div>
          </dl>
          <p v-if="order.description" class="whitespace-pre-line">{{ order.description }}</p>
        </section>
        <section class="rounded-xl border border-neutral-200 bg-white p-6">
          <h2 class="mb-3 text-lg font-semibold">Работы</h2>
          <p v-if="!order.worksList?.length" class="text-sm text-neutral-500">Работы не указаны</p>
          <ul v-else class="divide-y divide-neutral-100">
            <li v-for="work in order.worksList" :key="work.id" class="flex flex-wrap justify-between gap-2 py-2 text-sm">
              <span>{{ work.name }}</span><span>{{ work.time }} мин · Стоимость {{ work.cost }}</span>
            </li>
          </ul>
        </section>
        <section class="rounded-xl border border-neutral-200 bg-white p-6">
          <h2 class="mb-3 text-lg font-semibold">Запчасти</h2>
          <p v-if="!order.partsList?.length" class="text-sm text-neutral-500">Запчасти не указаны</p>
          <ul v-else class="divide-y divide-neutral-100">
            <li v-for="part in order.partsList" :key="part.id" class="flex flex-wrap justify-between gap-2 py-2 text-sm">
              <span>{{ part.name }} · Арт. {{ part.number }}</span><span>{{ part.count }} шт. × {{ part.cost }}</span>
            </li>
          </ul>
        </section>
      </template>
    </article>
  </main>
</template>

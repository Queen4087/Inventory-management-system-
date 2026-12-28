<template>
  <section class="space-y-6">
    <!-- Period picker -->
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <h3 class="text-xl font-bold text-gray-900">Profit &amp; Loss Report</h3>
        <div class="flex flex-wrap bg-gray-50 p-1 rounded-2xl border border-gray-100">
          <button
            v-for="option in periods"
            :key="option.value"
            type="button"
            @click="period = option.value"
            :class="['px-4 py-2 text-sm font-bold rounded-xl transition-all', period === option.value ? 'bg-blue-600 text-white' : 'text-gray-500 hover:bg-white']"
          >{{ option.label }}</button>
        </div>
      </div>

      <div class="flex flex-wrap items-end gap-4">
        <Input v-if="period === 'daily'" label="Day" type="date" v-model="day" />
        <Input v-if="period === 'weekly'" label="Any day in the week" type="date" v-model="day" />
        <Input v-if="period === 'monthly'" label="Month" type="month" v-model="month" />
        <Input v-if="period === 'yearly'" label="Year" type="number" v-model="year" />
        <template v-if="period === 'custom'">
          <Input label="From" type="date" v-model="customFrom" />
          <Input label="To" type="date" v-model="customTo" />
        </template>
        <p v-if="range" class="text-sm text-gray-500 pb-2">
          {{ range.from === range.to ? range.from : `${range.from} to ${range.to}` }}
        </p>
      </div>
    </div>

    <p v-if="!range" class="text-sm text-red-600">Choose a valid date range.</p>
    <p v-else-if="errorMessage" class="text-sm text-red-600">{{ errorMessage }}</p>
    <p v-else-if="!report" class="text-sm text-gray-500">Loading report...</p>

    <template v-else>
      <!-- Totals -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="card in cards" :key="card.label" class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
          <p class="text-xs font-bold uppercase tracking-wider text-gray-500">{{ card.label }}</p>
          <p class="text-2xl font-black mt-2" :class="card.class || 'text-gray-900'">{{ card.value }}</p>
          <p v-if="card.note" class="text-xs text-gray-500 mt-1">{{ card.note }}</p>
        </div>
      </div>

      <p v-if="report.summary.units_without_cost" class="text-sm text-orange-600">
        {{ report.summary.units_without_cost }} sold units have no recorded cost and are left out of profit.
      </p>

      <p v-if="report.items.length === 0" class="bg-white p-8 rounded-2xl border border-gray-100 text-center text-gray-500">
        No sales in this period.
      </p>

      <template v-else>
        <!-- Per item -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
          <div class="p-6 flex flex-wrap items-center justify-between gap-4">
            <h4 class="text-lg font-bold text-gray-900">Profit and loss by item</h4>
            <input
              v-model="search"
              type="text"
              placeholder="Find an item by name or SKU..."
              class="w-full max-w-xs px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500"
            />
          </div>
          <ItemsTable :items="filteredItems" />
          <p v-if="filteredItems.length === 0" class="p-6 text-center text-gray-500 text-sm">No item matches your search.</p>
        </div>

        <!-- Per day -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
          <h4 class="p-6 text-lg font-bold text-gray-900">Items sold by day</h4>
          <details v-for="(entry, index) in report.days" :key="entry.date" :open="index === 0" class="border-t border-gray-100">
            <summary class="px-6 py-4 cursor-pointer flex flex-wrap justify-between gap-2 hover:bg-gray-50">
              <span class="font-bold text-gray-900">{{ formatDay(entry.date) }}</span>
              <span class="text-sm text-gray-500">
                {{ entry.units_sold }} units · {{ money(entry.revenue) }} revenue ·
                <span class="font-bold" :class="profitClass(entry.profit)">{{ profitText(entry.profit) }}</span>
              </span>
            </summary>
            <ItemsTable :items="entry.items" />
          </details>
        </div>
      </template>
    </template>
  </section>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import api from '../../utils/axios'
import Input from '../../components/ui/Input.vue'
import ItemsTable from './ItemsTable.vue'
import { money, profitText, profitClass } from './money'

const periods = [
  { value: 'daily', label: 'Daily' },
  { value: 'weekly', label: 'Weekly' },
  { value: 'monthly', label: 'Monthly' },
  { value: 'yearly', label: 'Yearly' },
  { value: 'custom', label: 'Custom' }
]

// Local calendar date. toISOString() would shift it to UTC.
const toDateString = (date) =>
  `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`

const today = toDateString(new Date())
const period = ref('daily')
const day = ref(today)
const month = ref(today.slice(0, 7))
const year = ref(today.slice(0, 4))
const customFrom = ref(today)
const customTo = ref(today)

const isDate = (value) => /^\d{4}-\d{2}-\d{2}$/.test(value)

const range = computed(() => {
  if (period.value === 'daily' || period.value === 'weekly') {
    if (!isDate(day.value)) return null
    if (period.value === 'daily') return { from: day.value, to: day.value }

    // Weeks run Monday to Sunday.
    const [y, m, d] = day.value.split('-').map(Number)
    const sinceMonday = (new Date(y, m - 1, d).getDay() + 6) % 7
    return {
      from: toDateString(new Date(y, m - 1, d - sinceMonday)),
      to: toDateString(new Date(y, m - 1, d - sinceMonday + 6))
    }
  }
  if (period.value === 'monthly') {
    if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(month.value)) return null
    const [y, m] = month.value.split('-').map(Number)
    // Day 0 of the next month is the last day of this one.
    return { from: `${month.value}-01`, to: toDateString(new Date(y, m, 0)) }
  }
  if (period.value === 'yearly') {
    if (!/^\d{4}$/.test(year.value)) return null
    return { from: `${year.value}-01-01`, to: `${year.value}-12-31` }
  }
  if (!isDate(customFrom.value) || !isDate(customTo.value) || customFrom.value > customTo.value) return null
  return { from: customFrom.value, to: customTo.value }
})

const report = ref(null)
const errorMessage = ref('')
const search = ref('')
let latestRequest = 0

const fetchReport = async () => {
  const request = ++latestRequest
  report.value = null
  errorMessage.value = ''
  if (!range.value) return

  try {
    const res = await api.get('/reports/profit-loss', {
      params: { ...range.value, timezone: Intl.DateTimeFormat().resolvedOptions().timeZone }
    })
    // Ignore a slow answer for a period the user has already left.
    if (request === latestRequest) report.value = res.data
  } catch (error) {
    console.error(error)
    if (request === latestRequest) errorMessage.value = error.response?.data?.message || 'Could not load the report.'
  }
}

watch(() => range.value && `${range.value.from}/${range.value.to}`, fetchReport, { immediate: true })

const cards = computed(() => {
  const summary = report.value.summary
  const profit = summary.profit
  return [
    { label: 'Revenue', value: money(summary.revenue) },
    { label: 'Cost of items sold', value: money(summary.cost) },
    {
      label: profit < 0 ? 'Loss' : 'Profit',
      value: money(profit),
      class: profitClass(profit)
    },
    { label: 'Items sold', value: summary.units_sold, note: `${summary.sales_count} ${summary.sales_count === 1 ? 'sale' : 'sales'}` }
  ]
})

const filteredItems = computed(() => {
  const query = search.value.toLowerCase()
  return report.value.items.filter((item) => `${item.name} ${item.sku}`.toLowerCase().includes(query))
})

const formatDay = (date) =>
  new Date(`${date}T00:00:00`).toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })
</script>

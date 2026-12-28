<template>
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
      <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
        <tr>
          <th class="px-6 py-3 text-left">Item</th>
          <th class="px-6 py-3 text-right">Qty sold</th>
          <th class="px-6 py-3 text-right">Revenue</th>
          <th class="px-6 py-3 text-right">Cost</th>
          <th class="px-6 py-3 text-right">Profit / Loss</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-100">
        <tr v-for="item in items" :key="item.key">
          <td class="px-6 py-3">
            <div class="font-medium text-gray-900">{{ item.name }}</div>
            <div class="text-xs text-gray-500">{{ item.sku }}</div>
          </td>
          <td class="px-6 py-3 text-right">{{ item.units_sold }}</td>
          <td class="px-6 py-3 text-right">{{ money(item.revenue) }}</td>
          <td class="px-6 py-3 text-right">{{ money(item.cost) }}</td>
          <td class="px-6 py-3 text-right font-bold" :class="profitClass(item.profit)">{{ profitText(item.profit) }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { money, profitText, profitClass } from './money'

defineProps({
  items: { type: Array, required: true }
})
</script>

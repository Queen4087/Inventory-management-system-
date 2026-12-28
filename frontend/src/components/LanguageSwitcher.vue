<template>
  <select
    :value="locale"
    @change="setLocale($event.target.value)"
    :aria-label="t('common.language')"
    class="text-sm border border-gray-200 rounded-lg px-2 py-1 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
  >
    <option v-for="l in languages" :key="l.code" :value="l.code">{{ l.label }}</option>
  </select>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { languages, setLocale } from '../i18n'

const { t, locale } = useI18n()
</script>

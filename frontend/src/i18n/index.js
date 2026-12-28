import { createI18n } from 'vue-i18n'
import en from './en'
import am from './am'
import om from './om'

export const languages = [
  { code: 'en', label: 'English' },
  { code: 'am', label: 'አማርኛ' },
  { code: 'om', label: 'Afaan Oromoo' }
]

const saved = localStorage.getItem('locale')
const locale = languages.some(l => l.code === saved) ? saved : 'en'
document.documentElement.lang = locale

const i18n = createI18n({
  legacy: false,
  locale,
  fallbackLocale: 'en',
  messages: { en, am, om }
})

export const setLocale = (code) => {
  i18n.global.locale.value = code
  localStorage.setItem('locale', code)
  document.documentElement.lang = code
}

export default i18n

<template>
  <div class="space-y-6 max-w-2xl">
    <div>
      <h2 class="text-2xl font-bold text-gray-900">{{ t('settings.title') }}</h2>
      <p class="text-sm text-gray-500">{{ t('settings.subtitle') }}</p>
    </div>

    <!-- Profile -->
    <form class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4" @submit.prevent="saveProfile">
      <h3 class="text-lg font-bold text-gray-900">{{ t('settings.profile') }}</h3>

      <div v-if="profileStatus.message" :class="statusClass(profileStatus)">{{ profileStatus.message }}</div>

      <Input :label="t('common.name')" v-model="profile.name" autocomplete="name" required />
      <Input :label="t('settings.emailAddress')" type="email" v-model="profile.email" autocomplete="email" required />
      <Input
        v-if="emailChanged"
        :label="t('settings.currentPasswordEmail')"
        type="password"
        v-model="profile.current_password"
        autocomplete="current-password"
        required
      />

      <div class="flex justify-end">
        <Button type="submit" :disabled="profileStatus.saving">
          {{ profileStatus.saving ? t('settings.saving') : t('settings.saveProfile') }}
        </Button>
      </div>
    </form>

    <!-- Password -->
    <form class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4" @submit.prevent="savePassword">
      <h3 class="text-lg font-bold text-gray-900">{{ t('settings.changePassword') }}</h3>

      <div v-if="passwordStatus.message" :class="statusClass(passwordStatus)">{{ passwordStatus.message }}</div>

      <Input :label="t('settings.currentPassword')" type="password" v-model="passwords.current_password" autocomplete="current-password" required />
      <Input :label="t('settings.newPassword')" type="password" v-model="passwords.password" autocomplete="new-password" required />
      <Input :label="t('settings.confirmPassword')" type="password" v-model="passwords.password_confirmation" autocomplete="new-password" required />

      <div class="flex justify-end">
        <Button type="submit" :disabled="passwordStatus.saving">
          {{ passwordStatus.saving ? t('settings.updating') : t('settings.updatePassword') }}
        </Button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useAuthStore } from '../../stores/auth'
import Button from '../../components/ui/Button.vue'
import Input from '../../components/ui/Input.vue'

const { t } = useI18n()
const authStore = useAuthStore()

const profile = ref({
  name: authStore.user?.name || '',
  email: authStore.user?.email || '',
  current_password: ''
})

const emptyPasswords = () => ({ current_password: '', password: '', password_confirmation: '' })
const passwords = ref(emptyPasswords())

const profileStatus = reactive({ saving: false, message: '', isError: false })
const passwordStatus = reactive({ saving: false, message: '', isError: false })

const emailChanged = computed(() => profile.value.email !== authStore.user?.email)

const statusClass = (status) => [
  'px-4 py-3 rounded-lg text-sm border',
  status.isError ? 'bg-red-50 border-red-200 text-red-600' : 'bg-green-50 border-green-200 text-green-700'
]

const submit = async (status, action, successMessage) => {
  status.saving = true
  status.message = ''
  try {
    await action()
    status.isError = false
    status.message = successMessage
  } catch (error) {
    const errors = error.response?.data?.errors
    status.isError = true
    status.message = errors
      ? Object.values(errors).flat().join(' ')
      : error.response?.data?.message || t('settings.wrong')
  } finally {
    status.saving = false
  }
}

const saveProfile = () => submit(profileStatus, async () => {
  await authStore.updateProfile(profile.value)
  profile.value = { name: authStore.user.name, email: authStore.user.email, current_password: '' }
}, t('settings.profileUpdated'))

const savePassword = () => submit(passwordStatus, async () => {
  await authStore.updatePassword(passwords.value)
  passwords.value = emptyPasswords()
}, t('settings.passwordUpdated'))
</script>

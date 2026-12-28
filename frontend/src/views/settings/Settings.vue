<template>
  <div class="space-y-6 max-w-2xl">
    <div>
      <h2 class="text-2xl font-bold text-gray-900">Settings</h2>
      <p class="text-sm text-gray-500">Manage your account details and password</p>
    </div>

    <!-- Profile -->
    <form class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4" @submit.prevent="saveProfile">
      <h3 class="text-lg font-bold text-gray-900">Profile</h3>

      <div v-if="profileStatus.message" :class="statusClass(profileStatus)">{{ profileStatus.message }}</div>

      <Input label="Name" v-model="profile.name" autocomplete="name" required />
      <Input label="Email address" type="email" v-model="profile.email" autocomplete="email" required />
      <Input
        v-if="emailChanged"
        label="Current password (required to change email)"
        type="password"
        v-model="profile.current_password"
        autocomplete="current-password"
        required
      />

      <div class="flex justify-end">
        <Button type="submit" :disabled="profileStatus.saving">
          {{ profileStatus.saving ? 'Saving...' : 'Save Profile' }}
        </Button>
      </div>
    </form>

    <!-- Password -->
    <form class="bg-white p-6 rounded-xl shadow-sm border border-gray-100 space-y-4" @submit.prevent="savePassword">
      <h3 class="text-lg font-bold text-gray-900">Change Password</h3>

      <div v-if="passwordStatus.message" :class="statusClass(passwordStatus)">{{ passwordStatus.message }}</div>

      <Input label="Current password" type="password" v-model="passwords.current_password" autocomplete="current-password" required />
      <Input label="New password (at least 8 characters)" type="password" v-model="passwords.password" autocomplete="new-password" required />
      <Input label="Confirm new password" type="password" v-model="passwords.password_confirmation" autocomplete="new-password" required />

      <div class="flex justify-end">
        <Button type="submit" :disabled="passwordStatus.saving">
          {{ passwordStatus.saving ? 'Updating...' : 'Update Password' }}
        </Button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, reactive, computed } from 'vue'
import { useAuthStore } from '../../stores/auth'
import Button from '../../components/ui/Button.vue'
import Input from '../../components/ui/Input.vue'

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
      : error.response?.data?.message || 'Something went wrong. Please try again.'
  } finally {
    status.saving = false
  }
}

const saveProfile = () => submit(profileStatus, async () => {
  await authStore.updateProfile(profile.value)
  profile.value = { name: authStore.user.name, email: authStore.user.email, current_password: '' }
}, 'Profile updated.')

const savePassword = () => submit(passwordStatus, async () => {
  await authStore.updatePassword(passwords.value)
  passwords.value = emptyPasswords()
}, 'Password updated. Other devices have been signed out.')
</script>

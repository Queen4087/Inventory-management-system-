<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between gap-4">
      <div>
        <h2 class="text-2xl font-bold text-gray-900">{{ t('users.title') }}</h2>
        <p class="text-sm text-gray-500">{{ t('users.subtitle') }}</p>
      </div>
      <Button @click="openCreate">{{ t('users.add') }}</Button>
    </div>

    <div v-if="error" class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm">{{ error }}</div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th v-for="heading in [t('common.name'), t('common.email'), t('users.role'), t('users.status'), t('common.actions')]" :key="heading"
                class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ heading }}</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <tr v-for="user in users" :key="user.id">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
              {{ user.name }}
              <span v-if="user.id === authStore.user?.id" class="ml-1 text-xs text-blue-600">({{ t('users.you') }})</span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ user.email }}</td>
            <td class="px-6 py-4 whitespace-nowrap">
              <select :value="user.role?.name" :aria-label="`${t('users.role')}: ${user.name}`" @change="changeRole(user, $event)"
                      class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                <option v-for="role in roles" :key="role" :value="role">{{ role }}</option>
              </select>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <span class="px-3 py-1 text-xs font-semibold rounded-full"
                    :class="isActive(user) ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700'">
                {{ isActive(user) ? t('users.active') : t('users.disabled') }}
              </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
              <Button variant="secondary" class="!border-gray-300" @click="toggleActive(user)">
                {{ isActive(user) ? t('users.disable') : t('users.reactivate') }}
              </Button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <Modal v-model="isCreateOpen" :title="t('users.add')">
      <form id="create-user" class="space-y-4" @submit.prevent="createUser">
        <div v-if="formError" class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm">{{ formError }}</div>
        <Input :label="t('common.name')" v-model="form.name" autocomplete="off" required />
        <Input :label="t('common.email')" type="email" v-model="form.email" autocomplete="off" required />
        <div>
          <label for="new-role" class="block text-sm font-medium text-gray-700 mb-1">{{ t('users.role') }}</label>
          <select id="new-role" v-model="form.role" class="block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm sm:text-sm">
            <option v-for="role in creatableRoles" :key="role" :value="role">{{ role }}</option>
          </select>
        </div>
        <Input :label="t('users.password')" type="password" v-model="form.password" autocomplete="new-password" required />
        <Input :label="t('users.confirmPassword')" type="password" v-model="form.password_confirmation" autocomplete="new-password" required />
      </form>
      <template #footer>
        <Button variant="secondary" @click="isCreateOpen = false">{{ t('common.cancel') }}</Button>
        <Button type="submit" form="create-user" :disabled="saving">{{ t('users.create') }}</Button>
      </template>
    </Modal>

    <Modal :model-value="!!promoting" @update:model-value="promoting = null" :title="t('users.promoteTitle', { name: promoting?.name })">
      <form id="promote-user" class="space-y-4" @submit.prevent="promote">
        <p class="text-sm text-gray-600">{{ t('users.promoteHelp') }}</p>
        <div v-if="formError" class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg text-sm">{{ formError }}</div>
        <Input :label="t('users.yourPassword')" type="password" v-model="currentPassword" autocomplete="current-password" required />
      </form>
      <template #footer>
        <Button variant="secondary" @click="promoting = null">{{ t('common.cancel') }}</Button>
        <Button type="submit" form="promote-user" :disabled="saving">{{ t('users.promote') }}</Button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import api from '../../utils/axios'
import { useAuthStore } from '../../stores/auth'
import Button from '../../components/ui/Button.vue'
import Input from '../../components/ui/Input.vue'
import Modal from '../../components/ui/Modal.vue'

const { t } = useI18n()
const router = useRouter()
const authStore = useAuthStore()

const roles = ['Admin', 'Staff', 'Cashier', 'Viewer']
const creatableRoles = ['Staff', 'Cashier', 'Viewer']

const users = ref([])
const error = ref('')
const formError = ref('')
const saving = ref(false)
const isCreateOpen = ref(false)
const form = ref({})
const promoting = ref(null)
const currentPassword = ref('')

const isActive = (user) => user.is_active !== false

const messageFrom = (e) => {
  const errors = e.response?.data?.errors
  return errors ? Object.values(errors).flat().join(' ') : e.response?.data?.message || t('settings.wrong')
}

const fetchUsers = async () => {
  try {
    users.value = (await api.get('/users')).data
  } catch (e) {
    error.value = t('users.loadError')
  }
}

const openCreate = () => {
  error.value = ''
  form.value = { name: '', email: '', role: 'Staff', password: '', password_confirmation: '' }
  formError.value = ''
  isCreateOpen.value = true
}

const createUser = async () => {
  saving.value = true
  formError.value = ''
  try {
    await api.post('/users', { ...form.value, email: form.value.email.trim().toLowerCase() })
    isCreateOpen.value = false
    form.value = {}
    await fetchUsers()
  } catch (e) {
    formError.value = messageFrom(e)
  } finally {
    saving.value = false
  }
}

const update = async (user, changes) => {
  error.value = ''
  try {
    await api.patch(`/users/${user.id}`, changes)
  } catch (e) {
    error.value = messageFrom(e)
  }
  // An administrator who stepped down no longer belongs on this page.
  if (user.id === authStore.user?.id) {
    await authStore.fetchUser()
    if (!authStore.isAuthenticated) return router.push({ name: 'login' })
    if (!authStore.isAdmin) return router.push({ name: 'dashboard' })
  }
  await fetchUsers()
}

const changeRole = (user, event) => {
  error.value = ''
  const role = event.target.value
  if (role === 'Admin') {
    // Show the current role until the password confirms the change.
    event.target.value = user.role?.name
    formError.value = ''
    currentPassword.value = ''
    promoting.value = user
    return
  }
  update(user, { role })
}

const promote = async () => {
  saving.value = true
  formError.value = ''
  try {
    await api.patch(`/users/${promoting.value.id}`, { role: 'Admin', current_password: currentPassword.value })
    promoting.value = null
    await fetchUsers()
  } catch (e) {
    formError.value = messageFrom(e)
  } finally {
    currentPassword.value = ''
    saving.value = false
  }
}

const toggleActive = (user) => {
  if (isActive(user) && !confirm(t('users.confirmDisable', { name: user.name }))) return
  update(user, { is_active: !isActive(user) })
}

onMounted(fetchUsers)
</script>

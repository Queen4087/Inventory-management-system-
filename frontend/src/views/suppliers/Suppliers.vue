<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900">{{ t('suppliers.title') }}</h2>
        <p class="text-sm text-gray-500">{{ t('suppliers.subtitle') }}</p>
      </div>
      <Button @click="openCreateModal">{{ t('suppliers.add') }}</Button>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">{{ t('common.name') }}</th>
            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">{{ t('common.phone') }}</th>
            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">{{ t('common.email') }}</th>
            <th class="px-6 py-4 text-right text-xs font-semibold text-gray-500 uppercase">{{ t('common.actions') }}</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="sup in suppliers" :key="sup.id" class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ sup.name }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ sup.phone }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ sup.email }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
              <button @click="openEditModal(sup)" class="text-blue-600 hover:text-blue-900 mr-4">{{ t('common.edit') }}</button>
              <button @click="deleteSupplier(sup.id)" class="text-red-600 hover:text-red-900">{{ t('common.delete') }}</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <Modal v-model="isModalOpen" :title="isEditing ? t('suppliers.edit') : t('suppliers.add')">
      <form class="space-y-4" @submit.prevent="saveSupplier">
        <Input :label="t('common.name') + ' *'" v-model="form.name" required />
        <Input :label="t('common.phone')" v-model="form.phone" />
        <Input :label="t('common.email')" type="email" v-model="form.email" />
        <Input :label="t('common.address')" v-model="form.address" />
      </form>
      <template #footer>
        <Button variant="secondary" @click="isModalOpen = false">{{ t('common.cancel') }}</Button>
        <Button @click="saveSupplier">{{ t('common.save') }}</Button>
      </template>
    </Modal>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import api from '../../utils/axios'
import Button from '../../components/ui/Button.vue'
import Input from '../../components/ui/Input.vue'
import Modal from '../../components/ui/Modal.vue'

const { t } = useI18n()
const suppliers = ref([])
const isModalOpen = ref(false)
const isEditing = ref(false)
const form = ref({ id: null, name: '', phone: '', email: '', address: '' })

const fetchSuppliers = async () => {
  try {
    const res = await api.get('/suppliers')
    suppliers.value = res.data
  } catch (e) {
    console.error(e)
  }
}

const openCreateModal = () => {
  isEditing.value = false
  form.value = { id: null, name: '', phone: '', email: '', address: '' }
  isModalOpen.value = true
}

const openEditModal = (sup) => {
  isEditing.value = true
  form.value = { ...sup }
  isModalOpen.value = true
}

const saveSupplier = async () => {
  try {
    if (isEditing.value) {
      await api.put(`/suppliers/${form.value.id}`, form.value)
    } else {
      await api.post('/suppliers', form.value)
    }
    isModalOpen.value = false
    await fetchSuppliers()
  } catch (e) {
    alert(t('suppliers.saveError'))
  }
}

const deleteSupplier = async (id) => {
  if (confirm(t('common.confirm'))) {
    await api.delete(`/suppliers/${id}`)
    await fetchSuppliers()
  }
}

onMounted(fetchSuppliers)
</script>

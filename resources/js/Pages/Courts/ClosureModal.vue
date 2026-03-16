<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import axios from 'axios';

const props = defineProps({
  show: Boolean,
  court: Object,
});

const emit = defineEmits(['close']);

const list = ref([]);
const loading = ref(false);
const form = ref({
  id: null,
  start_time: '',
  end_time: '',
  reason: '',
});
const errors = ref({});
const saving = ref(false);

const fetchList = async () => {
  if (!props.court) return;
  loading.value = true;
  try {
    const res = await axios.get(`/courts/${props.court.id}/closures`);
    list.value = res.data.data || [];
  } finally {
    loading.value = false;
  }
};

watch(() => props.show, (v) => {
  if (v) {
    errors.value = {};
    form.value = { id: null, start_time: '', end_time: '', reason: '' };
    fetchList();
  }
});

const save = async () => {
  if (!props.court) return;
  saving.value = true;
  errors.value = {};
  try {
    if (form.value.id) {
      await axios.put(`/courts/${props.court.id}/closures/${form.value.id}`, form.value);
    } else {
      await axios.post(`/courts/${props.court.id}/closures`, form.value);
    }
    form.value = { id: null, start_time: '', end_time: '', reason: '' };
    fetchList();
  } catch (e) {
    if (e.response?.data?.errors) errors.value = e.response.data.errors;
  } finally {
    saving.value = false;
  }
};

const editRow = (row) => {
  form.value = { id: row.id, start_time: row.start_time?.slice(0,16), end_time: row.end_time?.slice(0,16), reason: row.reason || '' };
};

const removeRow = async (row) => {
  if (!props.court) return;
  await axios.delete(`/courts/${props.court.id}/closures/${row.id}`);
  fetchList();
};
</script>

<template>
  <Modal :show="show" @close="$emit('close')">
    <div class="p-6">
      <h2 class="text-lg font-medium text-gray-900 mb-4">
        Lịch nghỉ: {{ court?.name }}
      </h2>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <InputLabel for="start_time" value="Bắt đầu" />
          <TextInput id="start_time" v-model="form.start_time" type="datetime-local" class="mt-1 block w-full" />
          <InputError :message="errors.start_time?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="end_time" value="Kết thúc" />
          <TextInput id="end_time" v-model="form.end_time" type="datetime-local" class="mt-1 block w-full" />
          <InputError :message="errors.end_time?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="reason" value="Lý do" />
          <TextInput id="reason" v-model="form.reason" type="text" class="mt-1 block w-full" />
          <InputError :message="errors.reason?.[0]" class="mt-2" />
        </div>
      </div>

      <div class="mt-4 flex justify-end">
        <SecondaryButton @click="$emit('close')">Đóng</SecondaryButton>
        <PrimaryButton class="ml-3" :disabled="saving" @click="save">Lưu</PrimaryButton>
      </div>

      <div class="mt-6">
        <div v-if="loading">Đang tải...</div>
        <table v-else class="min-w-full text-sm">
          <thead class="text-xs uppercase text-gray-600 border-b">
            <tr>
              <th class="py-2">Bắt đầu</th>
              <th class="py-2">Kết thúc</th>
              <th class="py-2">Lý do</th>
              <th class="py-2 text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in list" :key="row.id" class="border-b">
              <td class="py-2">{{ row.start_time?.replace('T',' ').slice(0,16) }}</td>
              <td class="py-2">{{ row.end_time?.replace('T',' ').slice(0,16) }}</td>
              <td class="py-2">{{ row.reason || '-' }}</td>
              <td class="py-2 text-right space-x-3">
                <button class="text-indigo-600 hover:text-indigo-900" @click="editRow(row)">Sửa</button>
                <button class="text-rose-600 hover:text-rose-800" @click="removeRow(row)">Xóa</button>
              </td>
            </tr>
            <tr v-if="list.length === 0">
              <td colspan="4" class="py-4 text-center text-gray-500">Chưa có lịch nghỉ</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </Modal>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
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
  courts: Array,
});

const emit = defineEmits(['close']);

const list = ref([]);
const loading = ref(false);
const form = ref({
  id: null,
  days_of_week: [],
  start_time: '07:00',
  end_time: '22:00',
  is_active: true,
});
const errors = ref({});
const saving = ref(false);

const fetchList = async () => {
  if (!props.court) return;
  loading.value = true;
  try {
    const res = await axios.get(`/courts/${props.court.id}/operating-hours`);
    list.value = res.data.data || [];
  } finally {
    loading.value = false;
  }
};

watch(() => props.show, (v) => {
  if (v) {
    errors.value = {};
    form.value = { id: null, days_of_week: [], start_time: '07:00', end_time: '22:00', is_active: true };
    fetchList();
  }
});

const save = async () => {
  if (!props.court) return;
  saving.value = true;
  errors.value = {};
  try {
    if (form.value.id) {
      await axios.put(`/courts/${props.court.id}/operating-hours/${form.value.id}`, form.value);
    } else {
      await axios.post(`/courts/${props.court.id}/operating-hours`, form.value);
    }
    form.value = { id: null, days_of_week: [], start_time: '07:00', end_time: '22:00', is_active: true };
    fetchList();
    alert('Lưu khung giờ thành công!');
  } catch (e) {
    if (e.response?.data?.errors) errors.value = e.response.data.errors;
  } finally {
    saving.value = false;
  }
};

const editRow = (row) => {
  form.value = { id: row.id, days_of_week: [...row.days_of_week], start_time: row.start_time, end_time: row.end_time, is_active: row.is_active };
};

const removeRow = async (row) => {
  if (!props.court) return;
  await axios.delete(`/courts/${props.court.id}/operating-hours/${row.id}`);
  fetchList();
};

const dowOptions = [
  { v: 1, l: 'T2' },
  { v: 2, l: 'T3' },
  { v: 3, l: 'T4' },
  { v: 4, l: 'T5' },
  { v: 5, l: 'T6' },
  { v: 6, l: 'T7' },
  { v: 0, l: 'CN' },
];

const copySource = ref(null);
const copyMode = ref('replace');

const doCopy = async () => {
  if (!props.court || !copySource.value) return;
  await axios.post(`/courts/${props.court.id}/operating-hours/copy`, {
    source_court_id: copySource.value,
    mode: copyMode.value,
  });
  fetchList();
  alert('Sao chép khung giờ thành công!');
};
</script>

<template>
  <Modal :show="show" @close="$emit('close')">
    <div class="p-6">
      <h2 class="text-lg font-medium text-gray-900 mb-4">
        Khung giờ hoạt động: {{ court?.name }}
      </h2>

      <div class="mb-4 p-3 bg-gray-50 rounded border">
        <div class="text-sm font-medium mb-2">Sao chép cấu hình từ sân khác</div>
        <div class="flex gap-2 items-end">
          <div class="flex-1">
            <InputLabel for="copy_from" value="Chọn sân nguồn" />
            <select id="copy_from" v-model="copySource" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
              <option :value="null">-- chọn --</option>
              <option v-for="c in courts" :key="c.id" :value="c.id" :disabled="c.id === court?.id">{{ c.name }}</option>
            </select>
          </div>
          <div class="w-36">
            <InputLabel for="copy_mode" value="Chế độ" />
            <select id="copy_mode" v-model="copyMode" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
              <option value="replace">Ghi đè</option>
              <option value="append">Bổ sung</option>
            </select>
          </div>
          <div class="self-end">
            <PrimaryButton class="h-10" @click="doCopy">Sao chép</PrimaryButton>
          </div>
        </div>
      </div>

      <div class="mb-4">
        <div class="flex items-center flex-wrap gap-2">
          <label v-for="opt in dowOptions" :key="opt.v" class="inline-flex items-center">
            <input type="checkbox" :value="opt.v" v-model="form.days_of_week" class="rounded border-gray-300">
            <span class="ml-1 text-sm">{{ opt.l }}</span>
          </label>
        </div>
        <InputError :message="errors.days_of_week?.[0]" class="mt-2" />
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <InputLabel for="start_time" value="Giờ mở" />
          <TextInput id="start_time" v-model="form.start_time" type="time" class="mt-1 block w-full" />
          <InputError :message="errors.start_time?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="end_time" value="Giờ đóng" />
          <TextInput id="end_time" v-model="form.end_time" type="time" class="mt-1 block w-full" />
          <InputError :message="errors.end_time?.[0]" class="mt-2" />
        </div>
        <div class="flex items-end">
          <label class="inline-flex items-center">
            <input type="checkbox" v-model="form.is_active" class="rounded border-gray-300">
            <span class="ml-2">Kích hoạt</span>
          </label>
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
              <th class="py-2">Thứ</th>
              <th class="py-2">Giờ mở</th>
              <th class="py-2">Giờ đóng</th>
              <th class="py-2">Trạng thái</th>
              <th class="py-2 text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in list" :key="row.id" class="border-b">
              <td class="py-2">{{ row.days_of_week.join(',') }}</td>
              <td class="py-2">{{ row.start_time }}</td>
              <td class="py-2">{{ row.end_time }}</td>
              <td class="py-2">
                <span v-if="row.is_active" class="text-green-600">Bật</span>
                <span v-else class="text-gray-400">Tắt</span>
              </td>
              <td class="py-2 text-right space-x-3">
                <button class="text-indigo-600 hover:text-indigo-900" @click="editRow(row)">Sửa</button>
                <button class="text-rose-600 hover:text-rose-800" @click="removeRow(row)">Xóa</button>
              </td>
            </tr>
            <tr v-if="list.length === 0">
              <td colspan="5" class="py-4 text-center text-gray-500">Chưa có khung giờ</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </Modal>
</template>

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
  courts: Array,
});

const emit = defineEmits(['close']);

const rules = ref([]);
const loading = ref(false);
const errors = ref({});
const saving = ref(false);

const form = ref({
  id: null,
  days_of_week: [],
  start_time: '07:00',
  end_time: '22:00',
  price_per_hour: 0,
  priority: 0,
  name: '',
});

const dowOptions = [
  { v: 1, l: 'T2' },
  { v: 2, l: 'T3' },
  { v: 3, l: 'T4' },
  { v: 4, l: 'T5' },
  { v: 5, l: 'T6' },
  { v: 6, l: 'T7' },
  { v: 0, l: 'CN' },
];

const resetForm = () => {
  form.value = {
    id: null,
    days_of_week: [],
    start_time: '07:00',
    end_time: '22:00',
    price_per_hour: 0,
    priority: 0,
    name: '',
  };
};

const copySource = ref(null);
const copyMode = ref('replace');

const fetchRules = async () => {
  if (!props.court) return;
  loading.value = true;
  try {
    const res = await axios.get(`/courts/${props.court.id}/pricing-rules`);
    rules.value = res.data.data || [];
  } finally {
    loading.value = false;
  }
};

watch(() => props.show, (v) => {
  if (v) {
    errors.value = {};
    resetForm();
    copySource.value = null;
    copyMode.value = 'replace';
    fetchRules();
  }
});

const editRow = (row) => {
  form.value = {
    id: row.id,
    days_of_week: Array.isArray(row.days_of_week) ? [...row.days_of_week] : [],
    start_time: row.start_time,
    end_time: row.end_time,
    price_per_hour: row.price_per_hour,
    priority: row.priority ?? 0,
    name: row.name ?? '',
  };
};

const removeRow = async (row) => {
  if (!props.court) return;
  await axios.delete(`/courts/${props.court.id}/pricing-rules/${row.id}`);
  fetchRules();
};

const save = async () => {
  if (!props.court) return;
  saving.value = true;
  errors.value = {};
  try {
    const payload = { ...form.value };
    if (payload.id) {
      await axios.put(`/courts/${props.court.id}/pricing-rules/${payload.id}`, payload);
    } else {
      await axios.post(`/courts/${props.court.id}/pricing-rules`, payload);
    }
    resetForm();
    fetchRules();
    alert('Lưu bảng giá thành công!');
  } catch (e) {
    if (e.response?.data?.errors) errors.value = e.response.data.errors;
  } finally {
    saving.value = false;
  }
};

const doCopy = async () => {
  if (!props.court || !copySource.value) return;
  await axios.post(`/courts/${props.court.id}/pricing-rules/copy`, {
    source_court_id: copySource.value,
    mode: copyMode.value,
  });
  fetchRules();
  alert('Sao chép bảng giá thành công!');
};
</script>

<template>
  <Modal :show="show" @close="$emit('close')">
    <div class="p-6">
      <h2 class="text-lg font-medium text-gray-900 mb-4">
        Bảng giá theo khung giờ: {{ court?.name }}
      </h2>

      <div class="mb-4 p-3 bg-gray-50 rounded border">
        <div class="text-sm font-medium mb-2">Sao chép bảng giá từ sân khác</div>
        <div class="flex gap-2 items-end">
          <div class="flex-1">
            <InputLabel for="copy_from" value="Chọn sân nguồn" />
            <select id="copy_from" v-model="copySource" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
              <option :value="null">-- chọn --</option>
              <option v-for="c in courts" :key="c.id" :value="c.id" :disabled="c.id === court?.id">{{ c.name }}</option>
            </select>
          </div>
          <div>
            <InputLabel for="copy_mode" value="Chế độ" />
            <select id="copy_mode" v-model="copyMode" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
              <option value="replace">Ghi đè</option>
              <option value="append">Bổ sung</option>
            </select>
          </div>
          <div>
            <PrimaryButton @click="doCopy">Sao chép</PrimaryButton>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
        <div class="md:col-span-2">
          <InputLabel value="Thứ áp dụng" />
          <div class="flex items-center flex-wrap gap-2 mt-1">
            <label v-for="opt in dowOptions" :key="opt.v" class="inline-flex items-center">
              <input type="checkbox" :value="opt.v" v-model="form.days_of_week" class="rounded border-gray-300">
              <span class="ml-1 text-sm">{{ opt.l }}</span>
            </label>
          </div>
          <InputError :message="errors.days_of_week?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="start_time" value="Từ" />
          <TextInput id="start_time" v-model="form.start_time" type="time" class="mt-1 block w-full" />
          <InputError :message="errors.start_time?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="end_time" value="Đến" />
          <TextInput id="end_time" v-model="form.end_time" type="time" class="mt-1 block w-full" />
          <InputError :message="errors.end_time?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="price" value="Giá / giờ (đ)" />
          <TextInput id="price" v-model="form.price_per_hour" type="number" step="1000" min="0" class="mt-1 block w-full" />
          <InputError :message="errors.price_per_hour?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="priority" value="Ưu tiên" />
          <TextInput id="priority" v-model="form.priority" type="number" class="mt-1 block w-full" />
          <InputError :message="errors.priority?.[0]" class="mt-2" />
        </div>
        <div class="md:col-span-6">
          <InputLabel for="name" value="Ghi chú/Tên" />
          <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" />
          <InputError :message="errors.name?.[0]" class="mt-2" />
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
              <th class="py-2">Từ</th>
              <th class="py-2">Đến</th>
              <th class="py-2">Giá/giờ</th>
              <th class="py-2">Ưu tiên</th>
              <th class="py-2">Tên</th>
              <th class="py-2 text-right">Thao tác</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rules" :key="row.id" class="border-b">
              <td class="py-2">{{ Array.isArray(row.days_of_week) ? row.days_of_week.join(',') : '' }}</td>
              <td class="py-2">{{ row.start_time }}</td>
              <td class="py-2">{{ row.end_time }}</td>
              <td class="py-2">{{ Number(row.price_per_hour).toLocaleString('vi-VN') }}</td>
              <td class="py-2">{{ row.priority ?? 0 }}</td>
              <td class="py-2">{{ row.name || '-' }}</td>
              <td class="py-2 text-right space-x-3">
                <button class="text-indigo-600 hover:text-indigo-900" @click="editRow(row)">Sửa</button>
                <button class="text-rose-600 hover:text-rose-800" @click="removeRow(row)">Xóa</button>
              </td>
            </tr>
            <tr v-if="rules.length === 0">
              <td colspan="7" class="py-4 text-center text-gray-500">Chưa có bảng giá</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </Modal>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, watch, onMounted } from 'vue';
import TextInput from '@/Components/TextInput.vue';
import InputLabel from '@/Components/InputLabel.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import axios from 'axios';

const props = defineProps({
  court: Object,
  courts: Object,
});

const activeTab = ref('info');

const basic = ref({
  name: props.court.data?.name || '',
  sport_type: props.court.data?.sport_type || 'badminton',
  is_active: !!props.court.data?.is_active,
  sort_order: props.court.data?.sort_order ?? 0,
});
const basicErrors = ref({});
const savingBasic = ref(false);

const saveBasic = async () => {
  savingBasic.value = true;
  basicErrors.value = {};
  try {
    await axios.put(`/courts/${props.court.data.id}`, basic.value);
    alert('Cập nhật thông tin sân thành công!');
  } catch (e) {
    if (e.response?.data?.errors) basicErrors.value = e.response.data.errors;
  } finally {
    savingBasic.value = false;
  }
};

const ohList = ref([]);
const ohLoading = ref(false);
const ohForm = ref({ id: null, days_of_week: [], start_time: '07:00', end_time: '22:00', is_active: true });
const ohErrors = ref({});
const ohSaving = ref(false);
const ohCopySource = ref(null);
const ohCopyMode = ref('replace');

const fetchOperatingHours = async () => {
  ohLoading.value = true;
  try {
    const res = await axios.get(`/courts/${props.court.data.id}/operating-hours`);
    ohList.value = res.data.data || [];
  } finally {
    ohLoading.value = false;
  }
};

const ohSave = async () => {
  if (!ohForm.value.id && (!Array.isArray(ohForm.value.days_of_week) || ohForm.value.days_of_week.length === 0)) {
    ohErrors.value = {};
    return;
  }

  ohSaving.value = true;
  ohErrors.value = {};
  try {
    if (ohForm.value.id) {
      await axios.put(`/courts/${props.court.data.id}/operating-hours/${ohForm.value.id}`, ohForm.value);
    } else {
      await axios.post(`/courts/${props.court.data.id}/operating-hours`, ohForm.value);
    }
    ohForm.value = { id: null, days_of_week: [], start_time: '07:00', end_time: '22:00', is_active: true };
    fetchOperatingHours();
    alert('Lưu khung giờ hoạt động thành công!');
  } catch (e) {
    if (e.response?.data?.errors) ohErrors.value = e.response.data.errors;
  } finally {
    ohSaving.value = false;
  }
};

const ohEdit = (row) => {
  ohForm.value = { id: row.id, days_of_week: [...row.days_of_week], start_time: row.start_time, end_time: row.end_time, is_active: row.is_active };
};

const ohRemove = async (row) => {
  await axios.delete(`/courts/${props.court.data.id}/operating-hours/${row.id}`);
  fetchOperatingHours();
};

const ohCopy = async () => {
  if (!ohCopySource.value) return;
  await axios.post(`/courts/${props.court.data.id}/operating-hours/copy`, {
    source_court_id: ohCopySource.value,
    mode: ohCopyMode.value,
  });
  fetchOperatingHours();
  alert('Sao chép khung giờ thành công!');
};

const dowOptions = [
  { v: 1, l: 'T2' }, { v: 2, l: 'T3' }, { v: 3, l: 'T4' },
  { v: 4, l: 'T5' }, { v: 5, l: 'T6' }, { v: 6, l: 'T7' }, { v: 0, l: 'CN' },
];

const formatDaysOfWeek = (days) => {
  if (!Array.isArray(days) || days.length === 0) return '-';
  return days.map((day) => {
    const label = dowOptions.find((opt) => opt.v === Number(day));
    return label ? label.l : String(day);
  }).join(', ');
};

const prList = ref([]);
const prLoading = ref(false);
const prForm = ref({ id: null, days_of_week: [], start_time: '07:00', end_time: '22:00', price_per_hour: 0, priority: 0, name: '' });
const prErrors = ref({});
const prSaving = ref(false);
const prCopySource = ref(null);
const prCopyMode = ref('replace');

const fetchPricingRules = async () => {
  prLoading.value = true;
  try {
    const res = await axios.get(`/courts/${props.court.data.id}/pricing-rules`);
    prList.value = res.data.data || [];
  } finally {
    prLoading.value = false;
  }
};

const prSave = async () => {
  if (!prForm.value.id && (!Array.isArray(prForm.value.days_of_week) || prForm.value.days_of_week.length === 0)) {
    prErrors.value = {};
    return;
  }

  prSaving.value = true;
  prErrors.value = {};
  try {
    if (prForm.value.id) {
      await axios.put(`/courts/${props.court.data.id}/pricing-rules/${prForm.value.id}`, prForm.value);
    } else {
      await axios.post(`/courts/${props.court.data.id}/pricing-rules`, prForm.value);
    }
    prForm.value = { id: null, days_of_week: [], start_time: '07:00', end_time: '22:00', price_per_hour: 0, priority: 0, name: '' };
    fetchPricingRules();
    alert('Lưu bảng giá thành công!');
  } catch (e) {
    if (e.response?.data?.errors) prErrors.value = e.response.data.errors;
  } finally {
    prSaving.value = false;
  }
};

const prEdit = (row) => {
  prForm.value = {
    id: row.id,
    days_of_week: Array.isArray(row.days_of_week) ? [...row.days_of_week] : [],
    start_time: row.start_time,
    end_time: row.end_time,
    price_per_hour: row.price_per_hour,
    priority: row.priority ?? 0,
    name: row.name ?? '',
  };
};

const prRemove = async (row) => {
  await axios.delete(`/courts/${props.court.data.id}/pricing-rules/${row.id}`);
  fetchPricingRules();
};

const prCopy = async () => {
  if (!prCopySource.value) return;
  await axios.post(`/courts/${props.court.data.id}/pricing-rules/copy`, {
    source_court_id: prCopySource.value,
    mode: prCopyMode.value,
  });
  fetchPricingRules();
  alert('Sao chép bảng giá thành công!');
};

const clList = ref([]);
const clLoading = ref(false);
const clForm = ref({ id: null, start_time: '', end_time: '', reason: '' });
const clErrors = ref({});
const clSaving = ref(false);

const fetchClosures = async () => {
  clLoading.value = true;
  try {
    const res = await axios.get(`/courts/${props.court.data.id}/closures`);
    clList.value = res.data.data || [];
  } finally {
    clLoading.value = false;
  }
};

const clSave = async () => {
  clSaving.value = true;
  clErrors.value = {};
  try {
    if (clForm.value.id) {
      await axios.put(`/courts/${props.court.data.id}/closures/${clForm.value.id}`, clForm.value);
    } else {
      await axios.post(`/courts/${props.court.data.id}/closures`, clForm.value);
    }
    clForm.value = { id: null, start_time: '', end_time: '', reason: '' };
    fetchClosures();
    alert('Lưu lịch nghỉ thành công!');
  } catch (e) {
    if (e.response?.data?.errors) clErrors.value = e.response.data.errors;
  } finally {
    clSaving.value = false;
  }
};

const clEdit = (row) => {
  clForm.value = { id: row.id, start_time: row.start_time?.slice(0,16), end_time: row.end_time?.slice(0,16), reason: row.reason || '' };
};

const clRemove = async (row) => {
  await axios.delete(`/courts/${props.court.data.id}/closures/${row.id}`);
  fetchClosures();
};

onMounted(() => {
  fetchOperatingHours();
  fetchPricingRules();
  fetchClosures();
});
</script>

<template>
  <Head :title="`Sửa sân: ${court.data.name}`" />
  <AuthenticatedLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Sân: {{ court.data.name }}</h2>
        <a href="/courts" class="text-sm text-indigo-600 hover:text-indigo-800">Quay lại danh sách</a>
      </div>
    </template>

    <div class="py-6">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
          <div class="border-b px-6">
            <div class="flex gap-4">
              <button :class="['py-3 border-b-2', activeTab==='info' ? 'border-indigo-600 text-indigo-600' : 'border-transparent']" @click="activeTab='info'">Thông tin</button>
              <button :class="['py-3 border-b-2', activeTab==='operating' ? 'border-indigo-600 text-indigo-600' : 'border-transparent']" @click="activeTab='operating'">Khung giờ</button>
              <button :class="['py-3 border-b-2', activeTab==='pricing' ? 'border-indigo-600 text-indigo-600' : 'border-transparent']" @click="activeTab='pricing'">Bảng giá</button>
              <button :class="['py-3 border-b-2', activeTab==='closures' ? 'border-indigo-600 text-indigo-600' : 'border-transparent']" @click="activeTab='closures'">Lịch nghỉ</button>
            </div>
          </div>

          <div class="p-6">
            <div v-if="activeTab==='info'" class="space-y-6">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                  <InputLabel for="name" value="Tên sân" />
                  <TextInput id="name" v-model="basic.name" type="text" class="mt-1 block w-full" />
                  <InputError :message="basicErrors.name?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="sport_type" value="Loại" />
                  <select id="sport_type" v-model="basic.sport_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    <option value="badminton">Cầu lông</option>
                  </select>
                  <InputError :message="basicErrors.sport_type?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="sort_order" value="Thứ tự" />
                  <TextInput id="sort_order" v-model="basic.sort_order" type="number" class="mt-1 block w-full" />
                  <InputError :message="basicErrors.sort_order?.[0]" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                  <label class="inline-flex items-center mt-4">
                    <input type="checkbox" v-model="basic.is_active" class="rounded border-gray-300">
                    <span class="ml-2">Đang hoạt động</span>
                  </label>
                  <InputError :message="basicErrors.is_active?.[0]" class="mt-2" />
                </div>
              </div>
              <div class="flex justify-end">
                <SecondaryButton as="a" href="/courts">Hủy</SecondaryButton>
                <PrimaryButton class="ml-3" :disabled="savingBasic" @click="saveBasic">Lưu</PrimaryButton>
              </div>
            </div>

            <div v-if="activeTab==='operating'" class="space-y-6">
              <div class="mb-4 p-3 bg-gray-50 rounded border">
                <div class="text-sm font-medium mb-2">Sao chép cấu hình từ sân khác</div>
                <div class="flex gap-2 items-end">
                  <div class="flex-1">
                    <InputLabel for="oh_copy_from" value="Chọn sân nguồn" />
                    <select id="oh_copy_from" v-model="ohCopySource" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                      <option :value="null">-- chọn --</option>
                      <option v-for="c in courts.data" :key="c.id" :value="c.id" :disabled="c.id === court.data.id">{{ c.name }}</option>
                    </select>
                  </div>
                  <div>
                    <InputLabel for="oh_copy_mode" value="Chế độ" />
                    <select id="oh_copy_mode" v-model="ohCopyMode" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                      <option value="replace">Ghi đè</option>
                      <option value="append">Bổ sung</option>
                    </select>
                  </div>
                  <div>
                    <PrimaryButton @click="ohCopy">Sao chép</PrimaryButton>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="md:col-span-3">
                  <div class="flex items-center flex-wrap gap-2">
                    <label v-for="opt in dowOptions" :key="opt.v" class="inline-flex items-center">
                      <input type="checkbox" :value="opt.v" v-model="ohForm.days_of_week" class="rounded border-gray-300">
                      <span class="ml-1 text-sm">{{ opt.l }}</span>
                    </label>
                  </div>
                  <InputError :message="ohErrors.days_of_week?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="oh_start" value="Giờ mở" />
                  <TextInput id="oh_start" v-model="ohForm.start_time" type="time" class="mt-1 block w-full" />
                  <InputError :message="ohErrors.start_time?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="oh_end" value="Giờ đóng" />
                  <TextInput id="oh_end" v-model="ohForm.end_time" type="time" class="mt-1 block w-full" />
                  <InputError :message="ohErrors.end_time?.[0]" class="mt-2" />
                </div>
                <div class="flex items-end">
                  <label class="inline-flex items-center">
                    <input type="checkbox" v-model="ohForm.is_active" class="rounded border-gray-300">
                    <span class="ml-2">Kích hoạt</span>
                  </label>
                </div>
              </div>
              <div class="flex justify-end">
                <PrimaryButton :disabled="ohSaving" @click="ohSave">Lưu</PrimaryButton>
              </div>

              <div>
                <div v-if="ohLoading">Đang tải...</div>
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
                    <tr v-for="row in ohList" :key="row.id" class="border-b">
                      <td class="py-2">{{ formatDaysOfWeek(row.days_of_week) }}</td>
                      <td class="py-2">{{ row.start_time }}</td>
                      <td class="py-2">{{ row.end_time }}</td>
                      <td class="py-2">
                        <span v-if="row.is_active" class="text-green-600">Bật</span>
                        <span v-else class="text-gray-400">Tắt</span>
                      </td>
                      <td class="py-2 text-right space-x-3">
                        <button class="text-indigo-600 hover:text-indigo-900" @click="ohEdit(row)">Sửa</button>
                        <button class="text-rose-600 hover:text-rose-800" @click="ohRemove(row)">Xóa</button>
                      </td>
                    </tr>
                    <tr v-if="ohList.length === 0">
                      <td colspan="5" class="py-4 text-center text-gray-500">Chưa có khung giờ</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div v-if="activeTab==='pricing'" class="space-y-6">
              <div class="mb-4 p-3 bg-gray-50 rounded border">
                <div class="text-sm font-medium mb-2">Sao chép bảng giá từ sân khác</div>
                <div class="flex gap-2 items-end">
                  <div class="flex-1">
                    <InputLabel for="pr_copy_from" value="Chọn sân nguồn" />
                    <select id="pr_copy_from" v-model="prCopySource" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                      <option :value="null">-- chọn --</option>
                      <option v-for="c in courts.data" :key="c.id" :value="c.id" :disabled="c.id === court.data.id">{{ c.name }}</option>
                    </select>
                  </div>
                  <div>
                    <InputLabel for="pr_copy_mode" value="Chế độ" />
                    <select id="pr_copy_mode" v-model="prCopyMode" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                      <option value="replace">Ghi đè</option>
                      <option value="append">Bổ sung</option>
                    </select>
                  </div>
                  <div>
                    <PrimaryButton @click="prCopy">Sao chép</PrimaryButton>
                  </div>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <div class="md:col-span-2">
                  <InputLabel value="Thứ áp dụng" />
                  <div class="flex items-center flex-wrap gap-2 mt-1">
                    <label v-for="opt in dowOptions" :key="opt.v" class="inline-flex items-center">
                      <input type="checkbox" :value="opt.v" v-model="prForm.days_of_week" class="rounded border-gray-300">
                      <span class="ml-1 text-sm">{{ opt.l }}</span>
                    </label>
                  </div>
                  <InputError :message="prErrors.days_of_week?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="pr_start" value="Từ" />
                  <TextInput id="pr_start" v-model="prForm.start_time" type="time" class="mt-1 block w-full" />
                  <InputError :message="prErrors.start_time?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="pr_end" value="Đến" />
                  <TextInput id="pr_end" v-model="prForm.end_time" type="time" class="mt-1 block w-full" />
                  <InputError :message="prErrors.end_time?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="pr_price" value="Giá / giờ (đ)" />
                  <TextInput id="pr_price" v-model="prForm.price_per_hour" type="number" step="1000" min="0" class="mt-1 block w-full" />
                  <InputError :message="prErrors.price_per_hour?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="pr_priority" value="Ưu tiên" />
                  <TextInput id="pr_priority" v-model="prForm.priority" type="number" class="mt-1 block w-full" />
                  <InputError :message="prErrors.priority?.[0]" class="mt-2" />
                </div>
                <div class="md:col-span-6">
                  <InputLabel for="pr_name" value="Ghi chú/Tên" />
                  <TextInput id="pr_name" v-model="prForm.name" type="text" class="mt-1 block w-full" />
                  <InputError :message="prErrors.name?.[0]" class="mt-2" />
                </div>
              </div>
              <div class="flex justify-end">
                <PrimaryButton :disabled="prSaving" @click="prSave">Lưu</PrimaryButton>
              </div>

              <div>
                <div v-if="prLoading">Đang tải...</div>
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
                    <tr v-for="row in prList" :key="row.id" class="border-b">
                      <td class="py-2">{{ formatDaysOfWeek(row.days_of_week) }}</td>
                      <td class="py-2">{{ row.start_time }}</td>
                      <td class="py-2">{{ row.end_time }}</td>
                      <td class="py-2">{{ Number(row.price_per_hour).toLocaleString('vi-VN') }}</td>
                      <td class="py-2">{{ row.priority ?? 0 }}</td>
                      <td class="py-2">{{ row.name || '-' }}</td>
                      <td class="py-2 text-right space-x-3">
                        <button class="text-indigo-600 hover:text-indigo-900" @click="prEdit(row)">Sửa</button>
                        <button class="text-rose-600 hover:text-rose-800" @click="prRemove(row)">Xóa</button>
                      </td>
                    </tr>
                    <tr v-if="prList.length === 0">
                      <td colspan="7" class="py-4 text-center text-gray-500">Chưa có bảng giá</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>

            <div v-if="activeTab==='closures'" class="space-y-6">
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <InputLabel for="cl_start" value="Bắt đầu" />
                  <TextInput id="cl_start" v-model="clForm.start_time" type="datetime-local" class="mt-1 block w-full" />
                  <InputError :message="clErrors.start_time?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="cl_end" value="Kết thúc" />
                  <TextInput id="cl_end" v-model="clForm.end_time" type="datetime-local" class="mt-1 block w-full" />
                  <InputError :message="clErrors.end_time?.[0]" class="mt-2" />
                </div>
                <div>
                  <InputLabel for="cl_reason" value="Lý do" />
                  <TextInput id="cl_reason" v-model="clForm.reason" type="text" class="mt-1 block w-full" />
                  <InputError :message="clErrors.reason?.[0]" class="mt-2" />
                </div>
              </div>
              <div class="flex justify-end">
                <PrimaryButton :disabled="clSaving" @click="clSave">Lưu</PrimaryButton>
              </div>

              <div>
                <div v-if="clLoading">Đang tải...</div>
                <table v-else class="min-w-full text-sm text-center">
                  <thead class="text-xs uppercase text-gray-600 border-b">
                    <tr>
                      <th class="py-2">Bắt đầu</th>
                      <th class="py-2">Kết thúc</th>
                      <th class="py-2">Lý do</th>
                      <th class="py-2">Thao tác</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="row in clList" :key="row.id" class="border-b">
                      <td class="py-2">{{ row.start_time?.replace('T',' ').slice(0,16) }}</td>
                      <td class="py-2">{{ row.end_time?.replace('T',' ').slice(0,16) }}</td>
                      <td class="py-2">{{ row.reason || '-' }}</td>
                      <td class="py-2 space-x-3">
                        <button class="text-indigo-600 hover:text-indigo-900" @click="clEdit(row)">Sửa</button>
                        <button class="text-rose-600 hover:text-rose-800" @click="clRemove(row)">Xóa</button>
                      </td>
                    </tr>
                    <tr v-if="clList.length === 0">
                      <td colspan="4" class="py-4 text-center text-gray-500">Chưa có lịch nghỉ</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

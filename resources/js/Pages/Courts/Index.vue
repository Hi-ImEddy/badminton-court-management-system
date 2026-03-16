<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, watch } from 'vue';
import axios from 'axios';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import CourtModal from './CourtModal.vue';
import OperatingHourModal from './OperatingHourModal.vue';
import ClosureModal from './ClosureModal.vue';
import DefaultOperatingHourModal from './DefaultOperatingHourModal.vue';
import PricingRuleModal from './PricingRuleModal.vue';

const courts = ref([]);
const pagination = ref({});
const search = ref('');
const showModal = ref(false);
const selectedCourt = ref(null);
const loading = ref(false);

const showOperatingHourModal = ref(false);
const showClosureModal = ref(false);
const showDefaultModal = ref(false);
const showPricingModal = ref(false);
const contextCourt = ref(null);

const fetchCourts = async (page = 1) => {
  loading.value = true;
  try {
    const response = await axios.get('/courts/data', {
      params: { page, search: search.value },
      headers: { Accept: 'application/json' },
    });
    courts.value = response.data.data;
    pagination.value = response.data.meta;
  } finally {
    loading.value = false;
  }
};

let timeout = null;
watch(search, () => {
  clearTimeout(timeout);
  timeout = setTimeout(() => fetchCourts(1), 300);
});

onMounted(() => fetchCourts());

const openCreateModal = () => {
  selectedCourt.value = null;
  showModal.value = true;
};

const openEditModal = (court) => {
  selectedCourt.value = court;
  showModal.value = true;
};

const onSaved = () => {
  fetchCourts(pagination.value.current_page || 1);
};

const openOperatingHours = (court) => {
  contextCourt.value = court;
  showOperatingHourModal.value = true;
};

const openClosures = (court) => {
  contextCourt.value = court;
  showClosureModal.value = true;
};

const openPricing = (court) => {
  contextCourt.value = court;
  showPricingModal.value = true;
};
const openDefaults = () => {
  showDefaultModal.value = true;
};
</script>

<template>
  <Head title="Quản lý sân" />
  <AuthenticatedLayout>
    <template #header>
      <div class="flex justify-between items-center">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Quản lý sân</h2>
        <div class="flex gap-2">
          <PrimaryButton @click="openDefaults">⚙ Khung giờ mặc định</PrimaryButton>
          <PrimaryButton @click="openCreateModal">+ Thêm sân</PrimaryButton>
        </div>
      </div>
    </template>

    <div class="py-6">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
          <div class="mb-4 flex items-center justify-between">
            <TextInput v-model="search" type="text" class="w-64" placeholder="Tìm theo tên" />
            <div class="text-sm text-gray-500">Tổng: {{ pagination.total || courts.length }} sân</div>
          </div>
          <div v-if="loading" class="text-center py-6">Đang tải...</div>
          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left">
              <thead class="text-xs uppercase text-gray-600 border-b">
                <tr>
                  <th class="py-2">Tên</th>
                  <th class="py-2">Loại</th>
                  <th class="py-2">Thứ tự</th>
                  <th class="py-2">Trạng thái</th>
                  <th class="py-2 text-right">Thao tác</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="court in courts" :key="court.id" class="border-b">
                  <td class="py-3 font-medium">{{ court.name }}</td>
                  <td class="py-3">{{ court.sport_type }}</td>
                  <td class="py-3">{{ court.sort_order }}</td>
                  <td class="py-3">
                    <span v-if="court.is_active" class="text-green-600">Đang hoạt động</span>
                    <span v-else class="text-gray-400">Ngừng</span>
                  </td>
                  <td class="py-3 text-right space-x-3">
                    <a class="text-indigo-600 hover:text-indigo-900" :href="`/courts/${court.id}/edit`">Sửa</a>
                    <button class="text-green-600 hover:text-green-800" @click="openOperatingHours(court)">Khung giờ</button>
                    <button class="text-amber-600 hover:text-amber-800" @click="openPricing(court)">Bảng giá</button>
                    <button class="text-rose-600 hover:text-rose-800" @click="openClosures(court)">Lịch nghỉ</button>
                  </td>
                </tr>
                <tr v-if="courts.length === 0">
                  <td colspan="5" class="py-6 text-center text-gray-500">Chưa có sân</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <CourtModal :show="showModal" :court="selectedCourt" @close="showModal = false" @saved="onSaved" />
    <OperatingHourModal :show="showOperatingHourModal" :court="contextCourt" :courts="courts" @close="showOperatingHourModal = false" />
    <ClosureModal :show="showClosureModal" :court="contextCourt" @close="showClosureModal = false" />
    <DefaultOperatingHourModal :show="showDefaultModal" @close="showDefaultModal = false" />
    <PricingRuleModal :show="showPricingModal" :court="contextCourt" :courts="courts" @close="showPricingModal = false" />
  </AuthenticatedLayout>
</template>

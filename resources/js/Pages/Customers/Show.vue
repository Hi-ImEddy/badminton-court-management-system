<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, watch } from 'vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import axios from 'axios';

const props = defineProps({
  customer: Object,
  initialBookings: Object,
});

const bookings = ref(props.initialBookings?.data || []);
const pagination = ref(props.initialBookings?.meta || {});
const loading = ref(false);
const search = ref('');

const fetchBookings = async (page = 1) => {
  loading.value = true;
  try {
    const res = await axios.get(`/customers/${props.customer.data.id}/bookings`, {
      params: { page, search: search.value },
    });
    bookings.value = res.data.data;
    pagination.value = res.data.meta;
  } finally {
    loading.value = false;
  }
};

let timer = null;
watch(search, () => {
  clearTimeout(timer);
  timer = setTimeout(() => fetchBookings(1), 300);
});

const formatCurrency = (n) => Number(n || 0).toLocaleString('vi-VN') + ' đ';
const fmtTime = (iso) => (iso ? new Date(iso).toLocaleString('vi-VN') : '-');
const prevUrl = () => pagination.value?.prev_page_url;
const nextUrl = () => pagination.value?.next_page_url;
const bookingStatusLabel = (status) => {
  const map = {
    reserved: 'Đã đặt',
    checked_in: 'Đã nhận sân',
    playing: 'Đang chơi',
    completed: 'Đã thanh toán',
    cancelled: 'Đã hủy',
    no_show: 'Không đến',
  };
  return map[status] || 'Mới';
};
</script>

<template>
  <Head :title="`Khách hàng: ${customer.data.name}`" />
  <AuthenticatedLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
          Khách hàng: {{ customer.data.name }}
        </h2>
        <a href="/customers" class="text-sm text-indigo-600 hover:text-indigo-800">Quay lại danh sách</a>
      </div>
    </template>

    <div class="py-6">
      <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <!-- Customer Card -->
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
              <div class="text-gray-600 text-sm">Tên</div>
              <div class="text-lg font-medium">{{ customer.data.name || '-' }}</div>
            </div>
            <div>
              <div class="text-gray-600 text-sm">SĐT</div>
              <div class="text-lg font-medium">{{ customer.data.phone || '-' }}</div>
            </div>
            <div>
              <div class="text-gray-600 text-sm">Địa chỉ email</div>
              <div class="text-lg font-medium">{{ customer.data.email || '-' }}</div>
            </div>
            <div>
              <div class="text-gray-600 text-sm">Công nợ</div>
              <div :class="['text-lg font-bold', (customer.data.debt_balance || 0) > 0 ? 'text-red-600' : 'text-gray-800']">
                {{ formatCurrency(customer.data.debt_balance) }}
              </div>
            </div>
            <div>
              <div class="text-gray-600 text-sm">Số đơn đã đặt</div>
              <div class="text-lg font-medium">{{ customer.data.bookings_count ?? '-' }}</div>
            </div>
            <div class="md:col-span-2">
              <div class="text-gray-600 text-sm">Ngày tạo</div>
              <div class="text-lg font-medium">{{ new Date(customer.data.created_at).toLocaleString('vi-VN') }}</div>
            </div>
          </div>
        </div>

        <!-- Bookings List -->
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
          <div class="mb-4 flex items-center justify-between">
            <div class="flex items-center space-x-2">
              <InputLabel for="search" value="Tìm đặt sân" />
              <TextInput id="search" v-model="search" type="text" class="w-64" placeholder="Tìm theo mã/ghi chú..." />
            </div>
            <div class="text-sm text-gray-500">
              Tổng: {{ pagination.total || bookings.length }} đơn
            </div>
          </div>

          <div v-if="loading" class="py-6 text-center">Đang tải...</div>
          <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm text-left">
              <thead class="text-xs uppercase text-gray-600 border-b">
                <tr>
                  <th class="py-2">Mã</th>
                  <th class="py-2">Sân</th>
                  <th class="py-2">Bắt đầu</th>
                  <th class="py-2">Kết thúc</th>
                  <th class="py-2">Trạng thái</th>
                  <th class="py-2 text-right">Ghi chú</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="b in bookings" :key="b.id" class="border-b">
                  <td class="py-3 font-medium">{{ b.code || '#' + b.id }}</td>
                  <td class="py-3">{{ b.court?.name || '-' }}</td>
                  <td class="py-3">{{ fmtTime(b.start_time) }}</td>
                  <td class="py-3">{{ fmtTime(b.end_time) }}</td>
                  <td class="py-3">
                    <span v-if="b.status === 'completed'" class="text-green-600">Đã thanh toán</span>
                    <span v-else-if="b.status === 'checked_in'" class="text-blue-600">Đã nhận sân</span>
                    <span v-else-if="b.status === 'cancelled'" class="text-gray-400">Đã hủy</span>
                    <span v-else class="text-gray-700">{{ bookingStatusLabel(b.status) }}</span>
                  </td>
                  <td class="py-3 text-right">{{ b.note || '-' }}</td>
                </tr>
                <tr v-if="bookings.length === 0">
                  <td colspan="6" class="py-6 text-center text-gray-500">Chưa có đơn</td>
                </tr>
              </tbody>
            </table>

            <div class="mt-4 flex justify-between items-center" v-if="pagination.links && pagination.links.length > 3">
              <div class="text-sm text-gray-700">
                Trang {{ pagination.current_page }} / {{ pagination.last_page }}
              </div>
              <div class="space-x-2">
                <button
                  class="px-3 py-1 border rounded disabled:opacity-50"
                  :disabled="!prevUrl()"
                  @click="fetchBookings(pagination.current_page - 1)"
                >
                  Trước
                </button>
                <button
                  class="px-3 py-1 border rounded disabled:opacity-50"
                  :disabled="!nextUrl()"
                  @click="fetchBookings(pagination.current_page + 1)"
                >
                  Sau
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { computed, ref, onMounted, onUnmounted, watch } from 'vue';
import axios from 'axios';

const page = usePage();
const initialKpis = computed(() => page.props.kpis || {});
const kpis = ref({ ...initialKpis.value });
const upcoming = computed(() => page.props.upcomingBookings || []);
const payments = computed(() => page.props.recentPayments || []);
const kpiRefreshTimer = ref(null);

const formatCurrency = (v) => new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(v || 0);
const formatTime = (iso) => iso ? new Date(iso).toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }) : '';
const bookingStatusLabel = (status) => {
    const map = {
        reserved: 'Đã đặt',
        checked_in: 'Đã nhận sân',
        playing: 'Đang chơi',
        completed: 'Hoàn tất',
        cancelled: 'Đã hủy',
        no_show: 'Không đến',
    };
    return map[status] || 'Mới';
};
const paymentMethodLabel = (method) => {
    const map = {
        cash: 'Tiền mặt',
        transfer: 'Chuyển khoản',
        card: 'Thẻ',
        ewallet: 'Ví điện tử',
    };
    return map[method] || (method || 'Không xác định');
};
const fmtDateLocal = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

// Monthly calendar state
const today = new Date();
const monthCursor = ref(new Date(today.getFullYear(), today.getMonth(), 1));
const monthCells = ref([]);
const dailySummary = ref({});

const startOfCalendar = (date) => {
    const d = new Date(date.getFullYear(), date.getMonth(), 1);
    const day = d.getDay(); // 0 Sun ... 6 Sat
    const diff = (day + 6) % 7; // start from Monday
    d.setDate(d.getDate() - diff);
    return d;
};

const buildMonthCells = () => {
    const start = startOfCalendar(monthCursor.value);
    const cells = [];
    for (let i = 0; i < 42; i++) {
        const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
        const iso = fmtDateLocal(d);
        cells.push({
            date: d,
            iso,
            inMonth: d.getMonth() === monthCursor.value.getMonth(),
            isToday: iso === fmtDateLocal(today),
        });
    }
    monthCells.value = cells;
};

const fetchDailySummary = async () => {
    const start = monthCells.value[0]?.iso;
    const end = monthCells.value[41]?.iso;
    if (!start || !end) return;
    const res = await axios.get('/calendar/daily-summary', { params: { start, end } });
    const map = {};
    (res.data || []).forEach(row => {
        map[row.date] = row;
    });
    dailySummary.value = map;
};

const fetchLiveKpis = async () => {
    try {
        const res = await axios.get(route('dashboard.live-kpis'));
        kpis.value = {
            ...kpis.value,
            ...res.data,
            revenue_today: initialKpis.value.revenue_today || 0,
            outstanding_debt: initialKpis.value.outstanding_debt || 0,
        };
    } catch (error) {
        console.error('Error fetching live dashboard kpis:', error);
    }
};

watch(initialKpis, (next) => {
    kpis.value = { ...next };
}, { immediate: true });

watch(monthCursor, () => {
    buildMonthCells();
    fetchDailySummary();
}, { immediate: true });

onMounted(() => {
    buildMonthCells();
    fetchDailySummary();
    fetchLiveKpis();
    kpiRefreshTimer.value = setInterval(fetchLiveKpis, 15000);
});

onUnmounted(() => {
    if (kpiRefreshTimer.value) {
        clearInterval(kpiRefreshTimer.value);
    }
});

const prevMonth = () => {
    monthCursor.value = new Date(monthCursor.value.getFullYear(), monthCursor.value.getMonth() - 1, 1);
};
const nextMonth = () => {
    monthCursor.value = new Date(monthCursor.value.getFullYear(), monthCursor.value.getMonth() + 1, 1);
};
const goToCalendar = (iso) => {
    window.location.href = route('calendar') + `?date=${iso}`;
};
</script>

<template>
    <Head title="Tổng quan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Tổng quan vận hành sân cầu lông
                </h2>
                <div class="space-x-2">
                    <a :href="route('calendar')">
                        <PrimaryButton>Lịch sân</PrimaryButton>
                    </a>
                    <a :href="route('customers.index')">
                        <PrimaryButton>Khách hàng</PrimaryButton>
                    </a>
                    <a :href="route('items.index')">
                        <PrimaryButton>Sản phẩm</PrimaryButton>
                    </a>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-6">
                <!-- KPI Cards -->
                <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4">
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-gray-500 text-xs uppercase">Đặt sân hôm nay</div>
                        <div class="text-2xl font-bold mt-1">{{ kpis.bookings_today || 0 }}</div>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-gray-500 text-xs uppercase">Đang sử dụng</div>
                        <div class="text-2xl font-bold mt-1">{{ kpis.occupied_now || 0 }}</div>
                        <div class="text-xs text-gray-500 mt-1">{{ kpis.occupancy_rate || 0 }}%</div>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-gray-500 text-xs uppercase">Còn trống</div>
                        <div class="text-2xl font-bold mt-1">{{ kpis.available_now || 0 }}</div>
                        <div class="text-xs text-gray-500 mt-1">{{ kpis.available_rate || 0 }}%</div>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-gray-500 text-xs uppercase">Tổng sân</div>
                        <div class="text-2xl font-bold mt-1">{{ kpis.total_courts || 0 }}</div>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-gray-500 text-xs uppercase">Doanh thu hôm nay</div>
                        <div class="text-2xl font-bold mt-1">{{ formatCurrency(kpis.revenue_today) }}</div>
                    </div>
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="text-gray-500 text-xs uppercase">Công nợ</div>
                        <div class="text-2xl font-bold mt-1">{{ formatCurrency(kpis.outstanding_debt) }}</div>
                    </div>
                </div>

                <!-- Occupancy -->
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-gray-500 text-xs uppercase">Tỷ lệ lấp đầy hiện tại</div>
                            <div class="text-2xl font-bold mt-1">{{ (kpis.occupancy_rate || 0) }}%</div>
                        </div>
                        <a :href="route('calendar')">
                            <PrimaryButton>Xem lịch</PrimaryButton>
                        </a>
                    </div>
                    <div class="w-full bg-gray-200 rounded h-2 mt-4">
                        <div class="bg-green-500 h-2 rounded" :style="{ width: (kpis.occupancy_rate || 0) + '%' }"></div>
                    </div>
                    <div class="text-[11px] text-gray-500 mt-2">
                        Cập nhật lúc {{ formatTime(kpis.as_of) }}
                    </div>
                </div>

                <!-- Multi-day Calendar -->
                <div class="bg-white shadow-sm rounded-lg p-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="font-semibold">Lịch nhiều ngày</div>
                        <div class="space-x-2">
                            <button class="px-2 py-1 rounded border" @click="prevMonth">Tháng trước</button>
                            <div class="inline-block min-w-[160px] text-center font-medium">
                                {{ monthCursor.getMonth() + 1 }}/{{ monthCursor.getFullYear() }}
                            </div>
                            <button class="px-2 py-1 rounded border" @click="nextMonth">Tháng sau</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-7 gap-2">
                        <div class="text-xs text-gray-500 text-center">T2</div>
                        <div class="text-xs text-gray-500 text-center">T3</div>
                        <div class="text-xs text-gray-500 text-center">T4</div>
                        <div class="text-xs text-gray-500 text-center">T5</div>
                        <div class="text-xs text-gray-500 text-center">T6</div>
                        <div class="text-xs text-gray-500 text-center">T7</div>
                        <div class="text-xs text-gray-500 text-center">CN</div>

                        <template v-for="cell in monthCells" :key="cell.iso">
                            <div
                                class="border rounded p-2 cursor-pointer hover:bg-gray-50"
                                :class="{
                                    'bg-gray-100 text-gray-400': !cell.inMonth,
                                    'ring-2 ring-indigo-500': cell.isToday
                                }"
                                @click="goToCalendar(cell.iso)"
                            >
                                <div class="flex items-center justify-between">
                                    <div class="text-sm font-medium">{{ cell.date.getDate() }}</div>
                                    <div class="flex items-center space-x-1">
                                        <span v-if="(dailySummary[cell.iso]?.bookings || 0) > 0"
                                              class="text-[10px] px-1 rounded bg-blue-100 text-blue-700">
                                            {{ dailySummary[cell.iso]?.bookings }}
                                        </span>
                                        <span v-if="(dailySummary[cell.iso]?.closures || 0) > 0"
                                              class="text-[10px] px-1 rounded bg-yellow-100 text-yellow-800">
                                            nghỉ {{ dailySummary[cell.iso]?.closures }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Two columns -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Upcoming bookings -->
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div class="font-semibold">Sắp tới</div>
                            <a :href="route('calendar')"><span class="text-sm text-indigo-600">Xem tất cả</span></a>
                        </div>
                        <div v-if="upcoming.length === 0" class="text-gray-500 text-sm">Chưa có lịch sắp tới.</div>
                        <ul v-else class="divide-y">
                            <li v-for="b in upcoming" :key="b.id" class="py-2 flex items-center justify-between">
                                <div>
                                    <div class="font-medium">{{ b.customer || 'Khách lẻ' }}</div>
                                    <div class="text-xs text-gray-500">{{ b.court }} • {{ formatTime(b.start_time) }} - {{ formatTime(b.end_time) }}</div>
                                </div>
                                <span class="text-xs px-2 py-1 rounded bg-blue-50 text-blue-700">{{ bookingStatusLabel(b.status) }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Recent payments -->
                    <div class="bg-white shadow-sm rounded-lg p-4">
                        <div class="flex items-center justify-between mb-3">
                            <div class="font-semibold">Thanh toán gần đây</div>
                        </div>
                        <div v-if="payments.length === 0" class="text-gray-500 text-sm">Chưa có giao dịch.</div>
                        <ul v-else class="divide-y">
                            <li v-for="p in payments" :key="p.id" class="py-2 flex items-center justify-between">
                                <div>
                                    <div class="font-medium">{{ formatCurrency(p.amount) }}</div>
                                    <div class="text-xs text-gray-500">{{ p.customer || 'Khách' }} • {{ paymentMethodLabel(p.method) }} • {{ formatTime(p.paid_at) }}</div>
                                </div>
                                <div class="text-xs text-gray-500">{{ p.invoice_code }}</div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, computed, watch } from 'vue';
import BookingModal from './BookingModal.vue';
import RecurringBookingModal from './RecurringBookingModal.vue';
import CheckoutModal from '../Billing/CheckoutModal.vue';
import axios from 'axios';

const props = defineProps({
    courts: Array,
    initialDate: String,
});

const fmtDateLocal = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};
const currentDate = ref(props.initialDate || fmtDateLocal(new Date()));
const bookings = ref([]);
const closures = ref([]);
const showModal = ref(false);
const showRecurring = ref(false);
const showCheckoutModal = ref(false);
const selectedBooking = ref(null);
const selectedCourtId = ref(null);
const selectedStartTime = ref(null);

// Grid Config
const startHour = ref(5); // 5:00 AM
const endHour = ref(23);  // 11:00 PM
const hours = computed(() => Array.from({ length: endHour.value - startHour.value + 1 }, (_, i) => i + startHour.value));
const isMobile = ref(false);
const cellHeight = ref(60); // px per hour (dynamic for mobile)

// Mobile court filter
const mobileCourtId = ref(null);
const visibleCourts = computed(() => {
    if (!isMobile.value) return props.courts || [];
    const id = mobileCourtId.value || (props.courts?.[0]?.id ?? null);
    return (props.courts || []).filter(c => c.id === id);
});

const fetchBookings = async () => {
    try {
        const response = await axios.get('/calendar/events', {
            params: {
                start: `${currentDate.value} 00:00:00`,
                end: `${currentDate.value} 23:59:59`
            }
        });
        bookings.value = response.data;
    } catch (error) {
        console.error('Error fetching bookings:', error);
    }
};

const fetchClosures = async () => {
    try {
        const response = await axios.get('/calendar/closures', {
            params: {
                start: `${currentDate.value} 00:00:00`,
                end: `${currentDate.value} 23:59:59`
            }
        });
        closures.value = response.data;
    } catch (error) {
        console.error('Error fetching closures:', error);
    }
};

const fetchOperatingHours = async () => {
    try {
        const response = await axios.get('/calendar/operating-hours', {
            params: { date: currentDate.value }
        });
        startHour.value = response.data.start;
        endHour.value = response.data.end;
    } catch (error) {
        console.error('Error fetching operating hours:', error);
    }
};

watch(currentDate, () => {
    fetchOperatingHours();
    fetchBookings();
    fetchClosures();
});

onMounted(() => {
    const updateIsMobile = () => {
        isMobile.value = window.innerWidth < 768;
        cellHeight.value = isMobile.value ? 72 : 60;
        if (!mobileCourtId.value && props.courts && props.courts.length > 0) {
            mobileCourtId.value = props.courts[0].id;
        }
    };
    updateIsMobile();
    window.addEventListener('resize', updateIsMobile);
    fetchOperatingHours();
    fetchBookings();
    fetchClosures();
    onUnmounted(() => window.removeEventListener('resize', updateIsMobile));
});

const prevDay = () => {
    const date = new Date(currentDate.value + 'T00:00:00');
    date.setDate(date.getDate() - 1);
    currentDate.value = fmtDateLocal(date);
};

const nextDay = () => {
    const date = new Date(currentDate.value + 'T00:00:00');
    date.setDate(date.getDate() + 1);
    currentDate.value = fmtDateLocal(date);
};

const today = () => {
    currentDate.value = fmtDateLocal(new Date());
};

// Tính khoảng trống theo từng sân
const getFreeSlotsForCourt = (courtId) => {
    const courtEvents = bookings.value
        .filter(b => b.resourceId === courtId)
        .sort((a, b) => new Date(a.start) - new Date(b.start));

    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));
    const toHour = (iso) => {
        const d = new Date(iso);
        return d.getHours() + d.getMinutes() / 60;
    };

    const slots = [];
    let cursor = startHour.value;

    for (const ev of courtEvents) {
        const s = clamp(toHour(ev.start), startHour.value, endHour.value);
        const e = clamp(toHour(ev.end), startHour.value, endHour.value);
        if (s > cursor) {
            const top = (cursor - startHour.value) * cellHeight.value;
            const height = (s - cursor) * cellHeight.value;
            if (height > 2) {
                slots.push({
                    key: `${cursor}-${s}`,
                    label: `${String(Math.floor(cursor)).padStart(2, '0')}:${String(Math.round((cursor%1)*60)).padStart(2,'0')} - ${String(Math.floor(s)).padStart(2, '0')}:${String(Math.round((s%1)*60)).padStart(2,'0')}`,
                    style: { top: `${top}px`, height: `${height}px`, position: 'absolute', left: '2px', right: '2px' }
                });
            }
        }
        cursor = Math.max(cursor, e);
        if (cursor >= endHour.value) break;
    }

    if (cursor < endHour.value) {
        const top = (cursor - startHour.value) * cellHeight.value;
        const height = (endHour.value - cursor) * cellHeight.value;
        if (height > 2) {
            slots.push({
                key: `${cursor}-${endHour.value}`,
                label: `${String(Math.floor(cursor)).padStart(2, '0')}:${String(Math.round((cursor%1)*60)).padStart(2,'0')} - ${endHour.value}:00`,
                style: { top: `${top}px`, height: `${height}px`, position: 'absolute', left: '2px', right: '2px' }
            });
        }
    }

    return slots;
};

const getEventsForCourt = (courtId) => {
    const clamp = (v, min, max) => Math.max(min, Math.min(max, v));

    return bookings.value.filter(b => b.resourceId === courtId).map(b => {
        const start = new Date(b.start);
        const end = new Date(b.end);
        
        const rawStartH = start.getHours() + start.getMinutes() / 60;
        const rawEndH = end.getHours() + end.getMinutes() / 60;
        const startH = clamp(rawStartH, startHour.value, endHour.value);
        const endH = clamp(rawEndH, startHour.value, endHour.value);
        if (endH <= startH) {
            return null;
        }

        const top = (startH - startHour.value) * cellHeight.value;
        const height = Math.max((endH - startH) * cellHeight.value, 18);
        const displayMode = height < 36 ? 'compact' : (height < 62 ? 'normal' : 'detailed');
        
        return {
            ...b,
            displayMode,
            style: {
                top: `${top}px`,
                height: `${height}px`,
                position: 'absolute',
                left: '2px',
                right: '2px',
            }
        };
    }).filter(Boolean);
};

const getClosuresForCourt = (courtId) => {
    return closures.value.filter(c => c.resourceId === courtId).map(c => {
        const start = new Date(c.start);
        const end = new Date(c.end);
        const startH = start.getHours() + start.getMinutes() / 60;
        const endH = end.getHours() + end.getMinutes() / 60;
        const top = (startH - startHour.value) * cellHeight.value;
        const height = (endH - startH) * cellHeight.value;
        return {
            ...c,
            style: {
                top: `${top}px`,
                height: `${height}px`,
                position: 'absolute',
                left: '2px',
                right: '2px',
            }
        };
    });
};
const toSlotRange = (dateStr, hour, minute = 0) => {
    const hh = hour.toString().padStart(2, '0');
    const mm = minute.toString().padStart(2, '0');
    const start = new Date(`${dateStr} ${hh}:${mm}:00`);
    const end = new Date(start.getTime() + 30 * 60 * 1000);
    return { start, end };
};

const isClosedForSlot = (courtId, hour, minute = 0) => {
    const { start, end } = toSlotRange(currentDate.value, hour, minute);
    return closures.value.some(c => {
        if (c.resourceId !== courtId) return false;
        const cs = new Date(c.start);
        const ce = new Date(c.end);
        return cs < end && ce > start;
    });
};

const openCreateModal = (courtId, hour, minute = 0) => {
    if (isClosedForSlot(courtId, hour, minute)) {
        return;
    }
    selectedBooking.value = null;
    selectedCourtId.value = courtId;
    selectedStartTime.value = `${hour.toString().padStart(2, '0')}:${minute.toString().padStart(2, '0')}`;
    showModal.value = true;
};

const openEditModal = (booking) => {
    selectedBooking.value = booking;
    showModal.value = true;
};

const onBookingSaved = () => {
    fetchBookings();
};

const openCheckoutModal = (booking) => {
    selectedBooking.value = booking;
    showCheckoutModal.value = true;
};

const onPaymentSuccess = () => {
    showCheckoutModal.value = false;
    fetchBookings();
};

// Drag and Drop Logic (Simplified)
// Since HTML5 DnD is complex to implement robustly in one go, 
// we'll stick to Click-to-Create and Click-to-Edit for MVP.
</script>

<template>
    <Head title="Lịch sân" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Lịch sân</h2>
                <div class="hidden sm:flex items-center space-x-4">
                    <button @click="prevDay" class="p-2 hover:bg-gray-200 rounded">&lt;</button>
                    <input type="date" v-model="currentDate" class="border-gray-300 rounded-md shadow-sm">
                    <button @click="nextDay" class="p-2 hover:bg-gray-200 rounded">&gt;</button>
                    <button @click="today" class="px-3 py-1 bg-indigo-600 text-white rounded hover:bg-indigo-700">Hôm nay</button>
                    <button @click="showRecurring = true" class="px-3 py-1 bg-emerald-600 text-white rounded hover:bg-emerald-700">Đặt định kỳ</button>
                </div>
            </div>
            <div class="sm:hidden mt-2 grid grid-cols-2 gap-2">
                <select v-model="mobileCourtId" class="col-span-2 border-gray-300 rounded-md shadow-sm text-base py-2">
                    <option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
                <div class="flex items-center space-x-2 col-span-2">
                    <button @click="prevDay" class="w-12 shrink-0 py-2 rounded border text-xl" aria-label="Ngày trước">‹</button>
                    <input type="date" v-model="currentDate" class="flex-1 border-gray-300 rounded-md shadow-sm">
                    <button @click="nextDay" class="w-12 shrink-0 py-2 rounded border text-xl" aria-label="Ngày sau">›</button>
                </div>
                <div class="flex items-center space-x-2 col-span-2">
                    <button @click="today" class="flex-1 py-2 rounded bg-indigo-600 text-white">Hôm nay</button>
                    <button @click="showRecurring = true" class="flex-1 py-2 rounded bg-emerald-600 text-white">Đặt định kỳ</button>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg overflow-x-auto">
                    
                    <!-- Calendar Grid -->
                    <div class="relative" :class="isMobile ? 'min-w-full' : 'min-w-[800px]'">
                        <!-- Header Row (Courts) -->
                        <div class="flex border-b border-gray-200">
                            <div class="w-16 flex-shrink-0 border-r border-gray-200 bg-gray-50"></div> <!-- Time Column Header -->
                            <div v-for="court in visibleCourts" :key="court.id" class="flex-1 text-center py-2 font-bold border-r border-gray-200 bg-gray-50">
                                {{ court.name }}
                            </div>
                        </div>

                        <!-- Body -->
                        <div class="relative flex" :style="{ height: `${hours.length * cellHeight}px` }">
                            
                            <!-- Time Column -->
                            <div class="w-16 flex-shrink-0 border-r border-gray-200 bg-gray-50 sticky left-0 z-10">
                                <div v-for="hour in hours" :key="hour" class="relative">
                                    <div :style="{ height: `${cellHeight/2}px` }" class="text-[11px] sm:text-xs text-gray-600 sm:text-gray-500 text-right pr-2 pt-1 border-b border-gray-100 relative">
                                        <span class="absolute -top-2 right-2 bg-white px-1">{{ hour }}:00</span>
                                    </div>
                                    <div :style="{ height: `${cellHeight/2}px` }" class="text-[10px] text-gray-400 text-right pr-2 border-b border-gray-100 relative">
                                        <span class="absolute -top-2 right-2 bg-white px-1">:30</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Court Columns -->
                            <div v-for="court in visibleCourts" :key="court.id" class="flex-1 relative border-r border-gray-200">
                                <!-- Grid Lines -->
                                <div v-for="hour in hours" :key="hour" class="relative">
                                    <div 
                                        :style="{ height: `${cellHeight/2}px` }" 
                                        class="border-b border-gray-300 hover:bg-indigo-100 cursor-pointer transition-colors duration-150"
                                        @click="openCreateModal(court.id, hour, 0)"
                                    ></div>
                                    <div 
                                        :style="{ height: `${cellHeight/2}px` }" 
                                        class="border-b border-gray-300 hover:bg-indigo-100 cursor-pointer transition-colors duration-150"
                                        @click="openCreateModal(court.id, hour, 30)"
                                    ></div>
                                </div>

                                <!-- Closures -->
                                <div v-for="cls in getClosuresForCourt(court.id)" :key="'cls-'+cls.id"
                                     :style="cls.style"
                                     class="rounded px-1.5 py-0.5 text-[10px] font-semibold text-white bg-rose-600/90 border border-rose-800 shadow-sm ring-1 ring-rose-900/30 pointer-events-none z-20"
                                     :title="cls.reason ? `Nghỉ: ${cls.reason}` : 'Nghỉ'">
                                    <div class="truncate">⛔ Khóa {{ cls.start.substring(11,16) }}-{{ cls.end.substring(11,16) }}</div>
                                </div>

                                <!-- Free Slots -->
                                <div v-for="slot in getFreeSlotsForCourt(court.id)" :key="'free-'+slot.key"
                                     :style="slot.style"
                                 class="rounded px-1 text-[10px] text-green-700 bg-green-50/70 border border-dashed border-green-300 pointer-events-none z-0 hidden sm:block">
                                    <div class="truncate">Trống {{ slot.label }}</div>
                                </div>

                                <!-- Events -->
                            <div v-for="event in getEventsForCourt(court.id)" :key="event.id"
                                 :style="{ ...event.style, backgroundColor: event.backgroundColor }"
                                 class="rounded px-1.5 py-1 sm:px-2 sm:py-1 text-[11px] text-white cursor-pointer shadow-md z-10 hover:brightness-105 hover:ring-4 hover:ring-indigo-500/70 transition leading-tight overflow-hidden"
                                     @click.stop="openEditModal(event)"
                                >
                                    <div v-if="event.displayMode === 'compact'" class="font-semibold whitespace-nowrap overflow-hidden text-ellipsis">
                                        {{ event.start.substring(11,16) }} {{ event.title }}
                                    </div>
                                    <template v-else-if="event.displayMode === 'normal'">
                                        <div class="font-semibold whitespace-nowrap overflow-hidden text-ellipsis">{{ event.title }}</div>
                                        <div class="text-[10px] opacity-95">{{ event.start.substring(11,16) }} - {{ event.end.substring(11,16) }}</div>
                                    </template>
                                    <template v-else>
                                        <div class="font-bold whitespace-nowrap overflow-hidden text-ellipsis">{{ event.title }}</div>
                                        <div class="text-[10px] opacity-95">{{ event.start.substring(11,16) }} - {{ event.end.substring(11,16) }}</div>
                                        <div class="text-[10px] whitespace-nowrap overflow-hidden text-ellipsis" v-if="event.extendedProps?.customer_phone">
                                            {{ event.extendedProps.customer_phone }}
                                        </div>
                                        <div class="text-[10px]" v-if="event.extendedProps.status === 'checked_in'">✅ Đã nhận sân</div>
                                        <div class="text-[10px]" v-else-if="event.extendedProps.status === 'completed'">🏁 Đã thanh toán</div>
                                        <div class="text-[10px]" v-else>🟦 Đã đặt sân</div>
                                    </template>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </div>

        <BookingModal 
            :show="showModal" 
            :booking="selectedBooking"
            :courts="courts"
            :default-date="currentDate"
            :default-start-time="selectedStartTime"
            :default-court-id="selectedCourtId"
            @close="showModal = false"
            @saved="onBookingSaved"
            @checkout="openCheckoutModal"
        />
        <RecurringBookingModal
            :show="showRecurring"
            :courts="courts"
            :default-date="currentDate"
            @close="showRecurring = false"
            @saved="(res) => { showRecurring = false; fetchBookings(); }"
        />

        <CheckoutModal
            :show="showCheckoutModal"
            :booking="selectedBooking"
            @close="showCheckoutModal = false"
            @payment-success="onPaymentSuccess"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
/* Hide scrollbar for cleaner look if needed */
</style>

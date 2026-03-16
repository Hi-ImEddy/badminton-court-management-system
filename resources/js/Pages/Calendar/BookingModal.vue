<script setup>
import { ref, watch, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import axios from 'axios';

const props = defineProps({
    show: Boolean,
    booking: Object,
    courts: Array,
    defaultDate: String,
    defaultStartTime: String,
    defaultCourtId: [Number, String],
});

const emit = defineEmits(['close', 'saved', 'checkout']);

const form = useForm({
    id: null,
    customer_name: '',
    customer_phone: '',
    court_id: '',
    date: '',
    start_time: '',
    end_time: '',
    deposit_amount: 0,
    note: '',
});

const generalError = ref('');
const phoneLookupTimer = ref(null);
const lastLookupPhone = ref('');
const pricePreview = ref(null);
const priceLoading = ref(false);
const priceError = ref('');
let previewTimer = null;

const fmtDateLocal = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
};

// Watch for changes in props to populate form
watch(() => props.show, (newVal) => {
    if (newVal) {
        generalError.value = '';
        if (props.booking) {
            // Edit mode
            const start = new Date(props.booking.start);
            const end = new Date(props.booking.end);
            
            form.id = props.booking.id;
            form.customer_name = props.booking.title; // simplified
            form.customer_phone = props.booking.extendedProps?.customer_phone || '';
            form.court_id = props.booking.resourceId;
            form.date = fmtDateLocal(start);
            form.start_time = start.toTimeString().slice(0, 5);
            form.end_time = end.toTimeString().slice(0, 5);
            form.deposit_amount = 0;
            form.note = '';
        } else {
            // Create mode
            form.id = null;
            form.customer_name = '';
            form.customer_phone = '';
            form.court_id = props.defaultCourtId || (props.courts.length > 0 ? props.courts[0].id : '');
            form.date = props.defaultDate || fmtDateLocal(new Date());
            form.start_time = props.defaultStartTime || '07:00';
            // Default to 30 minutes duration to match grid slot
            form.end_time = addMinutes(form.start_time, 30);
            form.deposit_amount = 0;
            form.note = '';
        }
    }
});

watch(() => form.customer_phone, (val) => {
    if (phoneLookupTimer.value) {
        clearTimeout(phoneLookupTimer.value);
    }
    const normalized = (val || '').replace(/\D/g, '');
    if (normalized.length < 8) {
        return;
    }
    phoneLookupTimer.value = setTimeout(async () => {
        try {
            // Avoid duplicate lookup for same phone
            if (lastLookupPhone.value === normalized) return;
            lastLookupPhone.value = normalized;
            const res = await axios.get('/customers/lookup', { params: { phone: val } });
            if (res && res.status === 200 && res.data && res.data.data) {
                // Only auto-fill if empty or same as previous auto value
                form.customer_name = res.data.data.name || form.customer_name;
            }
        } catch (e) {
            // 204/404 -> ignore silently
        }
    }, 300);
});

const addMinutes = (timeStr, minutes) => {
    const [hh, mm] = timeStr.split(':').map(Number);
    const date = new Date();
    date.setHours(hh);
    date.setMinutes(mm + minutes);
    return date.toTimeString().slice(0, 5);
};

const buildStartEnd = () => {
    const startFull = `${form.date} ${form.start_time}:00`;
    const endFull = `${form.date} ${form.end_time}:00`;
    return { startFull, endFull };
};

const canPreview = () => {
    return Boolean(form.court_id && form.date && form.start_time && form.end_time);
};

const formatCurrency = (n) => {
    const num = Number(n || 0);
    return num.toLocaleString('vi-VN') + ' đ';
};

const expectedRemaining = computed(() => {
    const total = Number(pricePreview.value?.total_amount || 0);
    const deposit = Number(form.deposit_amount || 0);
    return Math.max(0, total - deposit);
});

const fetchPricePreview = async () => {
    if (!canPreview()) {
        pricePreview.value = null;
        priceError.value = '';
        return;
    }
    const { startFull, endFull } = buildStartEnd();
    priceLoading.value = true;
    priceError.value = '';
    try {
        const res = await axios.post('/pricing/preview', {
            court_id: form.court_id,
            start_time: startFull,
            end_time: endFull,
        });
        pricePreview.value = res.data;
    } catch (e) {
        priceError.value = e.response?.data?.message || 'Không thể tính giá.';
        pricePreview.value = null;
    } finally {
        priceLoading.value = false;
    }
};

watch([() => form.court_id, () => form.date, () => form.start_time, () => form.end_time], () => {
    if (previewTimer) clearTimeout(previewTimer);
    previewTimer = setTimeout(fetchPricePreview, 300);
});

// (Đã bỏ cơ chế tìm sân trống theo yêu cầu)

const submit = () => {
    // Combine date and time
    const { startFull, endFull } = buildStartEnd();

    const data = {
        court_id: form.court_id,
        customer_name: form.customer_name,
        customer_phone: form.customer_phone,
        start_time: startFull,
        end_time: endFull,
        deposit_amount: Number(form.deposit_amount || 0),
        note: form.note,
    };

    if (form.id) {
        // Update
        axios.put(`/bookings/${form.id}`, data)
            .then(response => {
                emit('saved');
                closeModal();
            })
            .catch(error => {
                console.error(error);
                if (error.response && error.response.data.errors) {
                    Object.keys(error.response.data.errors).forEach(key => {
                        form.setError(key, error.response.data.errors[key][0]);
                    });
                } else {
                    generalError.value = error.response?.data?.message || 'Có lỗi xảy ra khi cập nhật.';
                }
            });
    } else {
        // Create
        axios.post('/bookings', data)
            .then(response => {
                emit('saved');
                closeModal();
            })
            .catch(error => {
                console.error(error);
                // Handle errors (display validation errors)
                if (error.response && error.response.data.errors) {
                    // Manually set errors on form if using axios directly
                    Object.keys(error.response.data.errors).forEach(key => {
                        form.setError(key, error.response.data.errors[key][0]);
                    });
                } else {
                    generalError.value = error.response?.data?.message || 'Có lỗi xảy ra khi tạo mới.';
                }
            });
    }
};

const closeModal = () => {
    form.reset();
    form.clearErrors();
    emit('close');
};

const openCheckout = async () => {
    if (!form.id) return;
    try {
        const res = await axios.post(`/bookings/${form.id}/complete`);
        emit('saved');
        emit('checkout', res.data?.data || props.booking);
        closeModal();
    } catch (error) {
        if (error.response && error.response.data.errors) {
            Object.keys(error.response.data.errors).forEach(key => {
                form.setError(key, error.response.data.errors[key][0]);
            });
        } else {
            generalError.value = error.response?.data?.message || 'Không thể cập nhật trạng thái trả sân.';
        }
    }
};

const title = computed(() => props.booking ? 'Cập nhật đặt sân' : 'Đặt sân mới');
</script>

<template>
    <Modal :show="show" @close="closeModal">
        <div class="p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">
                {{ title }}
            </h2>

            <div v-if="generalError" class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <span class="block sm:inline">{{ generalError }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Customer Info -->
                <div class="col-span-2">
                    <InputLabel for="phone" value="Số điện thoại khách" />
                    <TextInput
                        id="phone"
                        v-model="form.customer_phone"
                        type="tel"
                        inputmode="tel"
                        autocomplete="tel"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                        placeholder="09xxx"
                        autofocus
                    />
                    <InputError :message="form.errors.customer_phone" class="mt-2" />
                </div>

                <div class="col-span-2">
                    <InputLabel for="name" value="Tên khách hàng" />
                    <TextInput
                        id="name"
                        v-model="form.customer_name"
                        type="text"
                        autocomplete="name"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                        placeholder="Nguyễn Văn A"
                    />
                    <InputError :message="form.errors.customer_name" class="mt-2" />
                </div>

                <!-- Booking Info -->
                <div class="col-span-2">
                    <InputLabel for="court" value="Sân" />
                    <select
                        id="court"
                        v-model="form.court_id"
                        class="mt-1 block w-full border-gray-300 focus:border-green-500 focus:ring-green-500 rounded-md shadow-sm"
                    >
                        <option v-for="court in courts" :key="court.id" :value="court.id">
                            {{ court.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.court_id" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="date" value="Ngày" />
                    <TextInput
                        id="date"
                        v-model="form.date"
                        type="date"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                    />
                    <InputError :message="form.errors.date" class="mt-2" />
                </div>

                <div></div> <!-- Spacer -->

                <div>
                    <InputLabel for="start_time" value="Giờ bắt đầu" />
                    <TextInput
                        id="start_time"
                        v-model="form.start_time"
                        type="time"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                    />
                    <InputError :message="form.errors.start_time" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="end_time" value="Giờ kết thúc" />
                    <TextInput
                        id="end_time"
                        v-model="form.end_time"
                        type="time"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                    />
                    <InputError :message="form.errors.end_time" class="mt-2" />
                </div>
                
                <div class="col-span-2">
                    <InputLabel for="note" value="Ghi chú" />
                    <TextInput
                        id="note"
                        v-model="form.note"
                        type="text"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                    />
                </div>

                <div class="col-span-2 md:col-span-1" v-if="!form.id">
                    <InputLabel for="deposit_amount" value="Thanh toán trước" />
                    <TextInput
                        id="deposit_amount"
                        v-model="form.deposit_amount"
                        type="number"
                        min="0"
                        step="1000"
                        class="mt-1 block w-full text-base md:text-sm py-3 md:py-2"
                    />
                    <InputError :message="form.errors.deposit_amount" class="mt-2" />
                </div>
            </div>

            <div class="mt-4">
                <div class="p-3 rounded border bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div class="font-medium">Tiền sân dự kiến</div>
                        <div v-if="priceLoading" class="text-sm text-gray-500">Đang tính...</div>
                    </div>
                    <div v-if="priceError" class="text-sm text-red-600 mt-1">{{ priceError }}</div>
                    <div v-else-if="pricePreview" class="mt-2">
                        <div class="text-lg font-bold text-green-700">{{ formatCurrency(pricePreview.total_amount) }}</div>
                        <div v-if="!form.id" class="text-sm text-gray-700 mt-1">
                            Còn lại sau thanh toán trước: <span class="font-semibold">{{ formatCurrency(expectedRemaining) }}</span>
                        </div>
                        <div class="mt-2 text-xs text-gray-600">Chi tiết</div>
                        <table class="min-w-full text-xs mt-1">
                            <thead class="text-gray-500">
                                <tr>
                                    <th class="py-1 text-left">Từ</th>
                                    <th class="py-1 text-left">Đến</th>
                                    <th class="py-1 text-right">Phút</th>
                                    <th class="py-1 text-right">Giá/giờ</th>
                                    <th class="py-1 text-right">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, idx) in pricePreview.breakdowns" :key="idx" class="border-t">
                                    <td class="py-1">{{ row.start_time.slice(11,16) }}</td>
                                    <td class="py-1">{{ row.end_time.slice(11,16) }}</td>
                                    <td class="py-1 text-right">{{ row.minutes }}</td>
                                    <td class="py-1 text-right">{{ formatCurrency(row.price_per_hour) }}</td>
                                    <td class="py-1 text-right font-medium">{{ formatCurrency(row.amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="text-sm text-gray-500 mt-1">Chọn sân và thời gian để tính phí.</div>
                </div>
            </div>

            <div class="mt-6 flex justify-between">
                <button
                    v-if="form.id && props.booking && props.booking.status !== 'completed' && props.booking.status !== 'cancelled'"
                    type="button"
                    class="text-green-600 hover:text-green-800 font-bold"
                    @click="openCheckout"
                >
                    💵 Thanh toán & Trả sân
                </button>
                <div v-if="props.booking && props.booking.status === 'completed'" class="text-green-600 font-bold">
                    ✅ Đã thanh toán
                </div>
                <div v-else></div> <!-- Spacer -->

                <div class="flex">
                    <SecondaryButton @click="closeModal">
                        Hủy
                    </SecondaryButton>

                    <PrimaryButton
                        class="ml-3"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="submit"
                    >
                        Lưu
                    </PrimaryButton>
                </div>
            </div>
        </div>
    </Modal>
</template>

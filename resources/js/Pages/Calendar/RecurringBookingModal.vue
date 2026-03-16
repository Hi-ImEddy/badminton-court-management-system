<script setup>
import { ref, watch, computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import axios from 'axios';

const props = defineProps({
    show: Boolean,
    courts: Array,
    defaultDate: String,
});

const emit = defineEmits(['close', 'saved']);

const form = ref({
    customer_phone: '',
    customer_name: '',
    court_id: null,
    start_date: '',
    months: 1,
    skip_conflicts: true,
    note: '',
    patterns: [
        { day_of_week: 3, start_time: '15:00', end_time: '17:00' }
    ],
});

const errors = ref({});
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

const dayOptions = [
    { label: 'CN', value: 0 },
    { label: 'T2', value: 1 },
    { label: 'T3', value: 2 },
    { label: 'T4', value: 3 },
    { label: 'T5', value: 4 },
    { label: 'T6', value: 5 },
    { label: 'T7', value: 6 },
];

watch(() => props.show, (v) => {
    if (v) {
        errors.value = {};
        if (!form.value.court_id) {
            form.value.court_id = props.courts?.[0]?.id || null;
        }
        form.value.start_date = props.defaultDate || fmtDateLocal(new Date());
        pricePreview.value = null;
        priceError.value = '';
    }
});

watch(() => form.value.customer_phone, (val) => {
    if (phoneLookupTimer.value) clearTimeout(phoneLookupTimer.value);
    const normalized = (val || '').replace(/\D/g, '');
    if (normalized.length < 8) return;
    phoneLookupTimer.value = setTimeout(async () => {
        try {
            if (lastLookupPhone.value === normalized) return;
            lastLookupPhone.value = normalized;
            const res = await axios.get('/customers/lookup', { params: { phone: val } });
            if (res?.status === 200 && res.data?.data) {
                form.value.customer_name = res.data.data.name || form.value.customer_name;
            }
        } catch (e) {}
    }, 300);
});

const addPattern = () => {
    form.value.patterns.push({ day_of_week: 1, start_time: '07:00', end_time: '08:00' });
};
const removePattern = (i) => {
    if (form.value.patterns.length > 1) {
        form.value.patterns.splice(i, 1);
    }
};

const canPreview = () => {
    if (!form.value.court_id || !form.value.start_date || !form.value.months) return false;
    if (!Array.isArray(form.value.patterns) || form.value.patterns.length === 0) return false;
    return form.value.patterns.every(p => p && p.start_time && p.end_time && typeof p.day_of_week !== 'undefined');
};

const formatCurrency = (n) => {
    const num = Number(n || 0);
    return num.toLocaleString('vi-VN') + ' đ';
};

const fetchPricePreview = async () => {
    if (!canPreview()) {
        pricePreview.value = null;
        priceError.value = '';
        return;
    }
    priceLoading.value = true;
    priceError.value = '';
    try {
        const payload = {
            court_id: form.value.court_id,
            start_date: form.value.start_date,
            months: form.value.months,
            patterns: form.value.patterns.map(p => ({
                day_of_week: p.day_of_week,
                start_time: p.start_time,
                end_time: p.end_time,
            })),
        };
        const res = await axios.post('/pricing/recurring-preview', payload);
        pricePreview.value = res.data;
    } catch (e) {
        priceError.value = e.response?.data?.message || 'Không thể tính giá.';
        pricePreview.value = null;
    } finally {
        priceLoading.value = false;
    }
};

watch(
    () => [form.value.court_id, form.value.start_date, form.value.months, JSON.stringify(form.value.patterns)],
    () => {
        if (previewTimer) clearTimeout(previewTimer);
        previewTimer = setTimeout(fetchPricePreview, 300);
    }
);

const submit = async () => {
    errors.value = {};
    try {
        const payload = { ...form.value };
        const res = await axios.post('/bookings/recurring', payload);
        emit('saved', res.data);
        closeModal();
    } catch (e) {
        if (e.response?.data?.errors) {
            errors.value = Object.fromEntries(Object.entries(e.response.data.errors).map(([k, v]) => [k, v[0]]));
        } else {
            errors.value = { general: e.response?.data?.message || 'Lỗi không xác định' };
        }
    }
};

const closeModal = () => {
    emit('close');
};
</script>

<template>
    <Modal :show="show" @close="closeModal">
        <div class="p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Đặt sân định kỳ</h2>

            <div v-if="errors.general" class="mb-3 text-sm text-red-600">{{ errors.general }}</div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <InputLabel for="phone" value="Số điện thoại" />
                    <TextInput id="phone" v-model="form.customer_phone" type="tel" inputmode="tel" autocomplete="tel" class="mt-1 block w-full text-base md:text-sm py-3 md:py-2" />
                    <InputError :message="errors.customer_phone" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                    <InputLabel for="name" value="Tên khách hàng" />
                    <TextInput id="name" v-model="form.customer_name" type="text" autocomplete="name" class="mt-1 block w-full text-base md:text-sm py-3 md:py-2" />
                    <InputError :message="errors.customer_name" class="mt-2" />
                </div>
                <div>
                    <InputLabel for="court" value="Sân" />
                    <select id="court" v-model="form.court_id" class="mt-1 block w-full border-gray-300 rounded-md text-base md:text-sm py-3 md:py-2">
                        <option v-for="c in courts" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <InputError :message="errors.court_id" class="mt-2" />
                </div>
                <div>
                    <InputLabel for="start_date" value="Bắt đầu từ ngày" />
                    <TextInput id="start_date" v-model="form.start_date" type="date" class="mt-1 block w-full text-base md:text-sm py-3 md:py-2" />
                    <InputError :message="errors.start_date" class="mt-2" />
                </div>
                <div>
                    <InputLabel value="Chu kỳ" />
                    <div class="mt-2 flex items-center space-x-4">
                        <label class="inline-flex items-center space-x-1">
                            <input type="radio" v-model="form.months" :value="1" />
                            <span>1 tháng</span>
                        </label>
                        <label class="inline-flex items-center space-x-1">
                            <input type="radio" v-model="form.months" :value="2" />
                            <span>2 tháng</span>
                        </label>
                    </div>
                    <InputError :message="errors.months" class="mt-2" />
                </div>
                <div class="flex items-center space-x-2 mt-6">
                    <input id="skip_conflicts" type="checkbox" v-model="form.skip_conflicts" />
                    <label for="skip_conflicts">Bỏ qua lịch trùng/đang nghỉ</label>
                </div>
                <div class="md:col-span-2">
                    <InputLabel value="Mẫu lặp" />
                    <div class="space-y-2 mt-2">
                        <div v-for="(p, i) in form.patterns" :key="i" class="flex items-center space-x-2">
                            <select v-model.number="p.day_of_week" class="border-gray-300 rounded-md text-base md:text-sm py-2">
                                <option v-for="opt in dayOptions" :key="opt.value" :value="opt.value">{{ opt.label }}</option>
                            </select>
                            <TextInput v-model="p.start_time" type="time" class="w-28 text-base md:text-sm py-2" />
                            <span>-</span>
                            <TextInput v-model="p.end_time" type="time" class="w-28 text-base md:text-sm py-2" />
                            <button class="px-3 py-2 border rounded" @click="removePattern(i)">Xóa</button>
                        </div>
                        <button class="px-3 py-2 border rounded" @click="addPattern">+ Thêm dòng</button>
                    </div>
                    <InputError :message="errors['patterns']" class="mt-2" />
                </div>
                <div class="md:col-span-2">
                    <InputLabel for="note" value="Ghi chú" />
                    <TextInput id="note" v-model="form.note" type="text" class="mt-1 block w-full text-base md:text-sm py-3 md:py-2" />
                    <InputError :message="errors.note" class="mt-2" />
                </div>
            </div>

            <div class="mt-4">
                <div class="p-3 rounded border bg-gray-50">
                    <div class="flex items-center justify-between">
                        <div class="font-medium">Tổng tiền dự kiến (định kỳ)</div>
                        <div v-if="priceLoading" class="text-sm text-gray-500">Đang tính...</div>
                    </div>
                    <div v-if="priceError" class="text-sm text-red-600 mt-1">{{ priceError }}</div>
                    <div v-else-if="pricePreview" class="mt-2">
                        <div class="text-lg font-bold text-green-700">
                            {{ formatCurrency(pricePreview.total_amount) }} ({{ pricePreview.occurrences_count }} buổi)
                        </div>
                        <div class="mt-2 text-xs text-gray-600">Một vài lịch sắp xếp</div>
                        <table class="min-w-full text-xs mt-1">
                            <thead class="text-gray-500">
                                <tr>
                                    <th class="py-1 text-left">Ngày</th>
                                    <th class="py-1 text-left">Giờ</th>
                                    <th class="py-1 text-right">Tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, idx) in pricePreview.by_date" :key="idx" class="border-t">
                                    <td class="py-1">{{ row.date }}</td>
                                    <td class="py-1">{{ row.start_time }}-{{ row.end_time }}</td>
                                    <td class="py-1 text-right">{{ formatCurrency(row.total_amount) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-else class="text-sm text-gray-500 mt-1">Chọn sân, ngày bắt đầu, chu kỳ và mẫu lặp để tính phí.</div>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <SecondaryButton @click="closeModal">Hủy</SecondaryButton>
                <PrimaryButton class="ml-3" @click="submit">Tạo lịch</PrimaryButton>
            </div>
        </div>
    </Modal>
></template>

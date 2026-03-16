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
});

const emit = defineEmits(['close', 'payment-success']);

const invoice = ref(null);
const loading = ref(false);

const form = useForm({
    invoice_id: null,
    amount: 0,
    method: 'cash',
    transaction_ref: '',
});

const fetchInvoice = async () => {
    if (!props.booking) return;
    
    loading.value = true;
    try {
        const response = await axios.get(`/bookings/${props.booking.id}/invoice`);
        invoice.value = response.data.data;
        
        // Auto-fill payment amount with remaining debt
        form.invoice_id = invoice.value.id;
        form.amount = invoice.value.debt_amount;
    } catch (error) {
        console.error('Error fetching invoice:', error);
    } finally {
        loading.value = false;
    }
};

watch(() => props.show, (newVal) => {
    if (newVal && props.booking) {
        fetchInvoice();
    } else {
        invoice.value = null;
        form.reset();
    }
});

const submitPayment = () => {
    form.post('/payments', {
        onSuccess: () => {
            emit('payment-success');
            closeModal();
        },
        onError: (errors) => {
            console.error(errors);
        }
    });
    // Note: Inertia form helper is for page visits usually. For API calls in modal, 
    // we might want to use axios manually or use useForm but handle request manually if we don't want page reload.
    // However, since we are in Inertia app, form.submit works but it expects a redirect or valid Inertia response.
    // Our API returns JSON. So use axios manually is safer for this 'SPA-like' interaction within Inertia.
};

const submitPaymentAxios = () => {
    form.processing = true;
    axios.post('/payments', form.data())
        .then(response => {
            form.processing = false;
            emit('payment-success');
            closeModal();
        })
        .catch(error => {
            form.processing = false;
            if (error.response?.data?.errors) {
                Object.keys(error.response.data.errors).forEach(key => {
                    form.setError(key, error.response.data.errors[key][0]);
                });
            }
        });
};

const closeModal = () => {
    emit('close');
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(value);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleString('vi-VN');
};
</script>

<template>
    <Modal :show="show" @close="closeModal">
        <div class="p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">
                Thanh toán & Trả sân
            </h2>

            <div v-if="loading" class="text-center py-4">
                Đang tính toán hóa đơn...
            </div>

            <div v-else-if="invoice" class="space-y-6">
                <!-- Invoice Summary -->
                <div class="bg-gray-50 p-4 rounded-lg space-y-2">
                    <div class="flex justify-between">
                        <span class="text-gray-600">Mã hóa đơn:</span>
                        <span class="font-bold">{{ invoice.code }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Khách hàng:</span>
                        <span>{{ invoice.customer_name }}</span>
                    </div>
                    <div class="border-t border-gray-200 my-2"></div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">Tiền sân:</span>
                        <span>{{ formatCurrency(invoice.subtotal_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-green-600" v-if="invoice.discount_amount > 0">
                        <span>Giảm giá:</span>
                        <span>-{{ formatCurrency(invoice.discount_amount) }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-lg">
                        <span>Tổng cộng:</span>
                        <span>{{ formatCurrency(invoice.final_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-blue-600" v-if="invoice.paid_amount > 0">
                        <span>Đã thanh toán:</span>
                        <span>-{{ formatCurrency(invoice.paid_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-red-600 font-bold text-xl border-t border-gray-200 pt-2">
                        <span>Còn lại:</span>
                        <span>{{ formatCurrency(invoice.debt_amount) }}</span>
                    </div>
                </div>

                <!-- Payment Form -->
                <div v-if="invoice.debt_amount > 0">
                    <h3 class="font-medium text-gray-900 mb-2">Thông tin thanh toán</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <InputLabel for="amount" value="Số tiền thanh toán" />
                            <TextInput
                                id="amount"
                                v-model="form.amount"
                                type="number"
                                class="mt-1 block w-full"
                            />
                            <InputError :message="form.errors.amount" class="mt-2" />
                        </div>

                        <div>
                            <InputLabel for="method" value="Phương thức" />
                            <select
                                id="method"
                                v-model="form.method"
                                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                            >
                                <option value="cash">Tiền mặt</option>
                                <option value="transfer">Chuyển khoản</option>
                                <option value="card">Thẻ</option>
                            </select>
                            <InputError :message="form.errors.method" class="mt-2" />
                        </div>
                        
                        <div>
                            <InputLabel for="ref" value="Mã giao dịch (nếu có)" />
                            <TextInput
                                id="ref"
                                v-model="form.transaction_ref"
                                type="text"
                                class="mt-1 block w-full"
                                placeholder="VD: FT23..."
                            />
                        </div>
                    </div>
                </div>

                <div v-else class="text-center text-green-600 font-bold py-4 bg-green-50 rounded">
                    Đã thanh toán đủ!
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <SecondaryButton @click="closeModal">
                    Đóng
                </SecondaryButton>

                <PrimaryButton
                    v-if="invoice && invoice.debt_amount > 0"
                    class="ml-3 bg-green-600 hover:bg-green-700 focus:bg-green-700 active:bg-green-900"
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    @click="submitPaymentAxios"
                >
                    Xác nhận thanh toán
                </PrimaryButton>
            </div>
        </div>
    </Modal>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, watch } from 'vue';
import CustomerModal from './CustomerModal.vue';
import axios from 'axios';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    initial: Object
});

const customers = ref(props.initial?.data || []);
const pagination = ref(props.initial?.meta || {});
const search = ref('');
const showModal = ref(false);
const selectedCustomer = ref(null);
const loading = ref(false);

const fetchCustomers = async (page = 1) => {
    loading.value = true;
    try {
        const response = await axios.get('/customers/data', {
            params: {
                page,
                search: search.value
            },
            headers: {
                'Accept': 'application/json' // Ensure we get JSON, though axios usually handles this.
                // Actually, since we are calling a route defined in web.php that returns a Resource Collection,
                // Laravel might try to render a view if it thinks it's a browser request unless we ask for JSON.
                // However, the controller returns `CustomerResource::collection`, which creates a JSON response.
                // BUT, wait. In web.php:
                // Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
                // The controller index method returns `CustomerResource::collection($customers)`.
                // BUT, we also have:
                // Route::get('/customers', function () { Inertia::render... }) -> REMOVED/REPLACED.
            }
        });
        customers.value = response.data.data;
        pagination.value = response.data.meta;
    } catch (error) {
        console.error('Error fetching customers:', error);
    } finally {
        loading.value = false;
    }
};

// Debounce search
let timeout = null;
watch(search, (newVal) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        fetchCustomers(1);
    }, 300);
});

onMounted(() => {
    if (!props.initial) {
        fetchCustomers();
    }
});

const openCreateModal = () => {
    selectedCustomer.value = null;
    showModal.value = true;
};

const openEditModal = (customer) => {
    selectedCustomer.value = customer;
    showModal.value = true;
};

const onSaved = () => {
    fetchCustomers(pagination.value.current_page);
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(value);
};
</script>

<template>
    <Head title="Quản lý khách hàng" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Quản lý khách hàng</h2>
                <PrimaryButton @click="openCreateModal">
                    + Thêm khách hàng
                </PrimaryButton>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        
                        <!-- Search -->
                        <div class="mb-4">
                            <TextInput
                                v-model="search"
                                type="text"
                                placeholder="Tìm kiếm tên, SĐT, email..."
                                class="w-full md:w-1/3"
                            />
                        </div>

                        <!-- Table -->
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tên</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">SĐT</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Địa chỉ email</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Công nợ</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Số lần đặt</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <tr v-if="loading">
                                        <td colspan="6" class="px-6 py-4 text-center">Đang tải...</td>
                                    </tr>
                                    <tr v-else-if="customers.length === 0">
                                        <td colspan="6" class="px-6 py-4 text-center">Không tìm thấy khách hàng nào.</td>
                                    </tr>
                                    <tr v-for="customer in customers" :key="customer.id" class="hover:bg-gray-50">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900">{{ customer.name }}</div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ customer.phone }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ customer.email || '-' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span :class="{'text-red-600 font-bold': customer.debt_balance > 0}">
                                                {{ formatCurrency(customer.debt_balance) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ customer.bookings_count }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-3">
                                            <a :href="`/customers/${customer.id}/page`" class="text-green-600 hover:text-green-800">Xem</a>
                                            <button @click="openEditModal(customer)" class="text-indigo-600 hover:text-indigo-900">Sửa</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-4 flex justify-between items-center" v-if="pagination.links && pagination.links.length > 3">
                            <div class="text-sm text-gray-700">
                                Hiển thị {{ pagination.from }} đến {{ pagination.to }} của {{ pagination.total }} kết quả
                            </div>
                            <div class="flex space-x-1">
                                <button 
                                    v-for="(link, i) in pagination.links" 
                                    :key="i"
                                    :disabled="!link.url || link.active"
                                    @click="fetchCustomers(link.url ? new URL(link.url).searchParams.get('page') : 1)"
                                    class="px-3 py-1 border rounded"
                                    :class="{
                                        'bg-indigo-600 text-white': link.active,
                                        'bg-white text-gray-700 hover:bg-gray-50': !link.active,
                                        'opacity-50 cursor-not-allowed': !link.url
                                    }"
                                    v-html="link.label"
                                ></button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <CustomerModal
            :show="showModal"
            :customer="selectedCustomer"
            @close="showModal = false"
            @saved="onSaved"
        />
    </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ref, onMounted, watch } from 'vue';
import ItemModal from './ItemModal.vue';
import axios from 'axios';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';

const items = ref([]);
const pagination = ref({});
const search = ref('');
const showModal = ref(false);
const selectedItem = ref(null);
const loading = ref(false);

const fetchItems = async (page = 1) => {
    loading.value = true;
    try {
        const response = await axios.get('/items/data', {
            params: {
                page,
                search: search.value
            },
            headers: {
                'Accept': 'application/json'
            }
        });
        items.value = response.data.data;
        pagination.value = response.data.meta;
    } catch (error) {
        console.error('Error fetching items:', error);
    } finally {
        loading.value = false;
    }
};

let timeout = null;
watch(search, () => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        fetchItems(1);
    }, 300);
});

onMounted(() => {
    fetchItems();
});

const openCreateModal = () => {
    selectedItem.value = null;
    showModal.value = true;
};

const openEditModal = (item) => {
    selectedItem.value = item;
    showModal.value = true;
};

const onSaved = () => {
    fetchItems(pagination.value.current_page || 1);
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(value);
};
</script>

<template>
    <Head title="Quản lý sản phẩm" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Quản lý sản phẩm</h2>
                <PrimaryButton @click="openCreateModal">
                    + Thêm sản phẩm
                </PrimaryButton>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <TextInput
                            v-model="search"
                            type="text"
                            class="w-64"
                            placeholder="Tìm theo tên"
                        />
                        <div class="text-sm text-gray-500">
                            Tổng: {{ pagination.total || items.length }} sản phẩm
                        </div>
                    </div>

                    <div v-if="loading" class="text-center py-6">Đang tải...</div>

                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full text-sm text-left">
                            <thead class="text-xs uppercase text-gray-600 border-b">
                                <tr>
                                    <th class="py-2">Tên</th>
                                    <th class="py-2">Loại</th>
                                    <th class="py-2">Giá bán</th>
                                    <th class="py-2">Tồn kho</th>
                                    <th class="py-2">Trạng thái</th>
                                    <th class="py-2 text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in items" :key="item.id" class="border-b">
                                    <td class="py-3 font-medium">{{ item.name }}</td>
                                    <td class="py-3">{{ item.type === 'service' ? 'Dịch vụ' : 'Sản phẩm' }}</td>
                                    <td class="py-3">{{ formatCurrency(item.sale_price) }}</td>
                                    <td class="py-3">{{ item.track_inventory ? item.stock_quantity : '-' }}</td>
                                    <td class="py-3">
                                        <span v-if="item.is_active" class="text-green-600">Đang bán</span>
                                        <span v-else class="text-gray-400">Ngừng</span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button
                                            class="text-indigo-600 hover:text-indigo-900"
                                            @click="openEditModal(item)"
                                        >
                                            Sửa
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="items.length === 0">
                                    <td colspan="6" class="py-6 text-center text-gray-500">Chưa có sản phẩm</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <ItemModal
            :show="showModal"
            :item="selectedItem"
            @close="showModal = false"
            @saved="onSaved"
        />
    </AuthenticatedLayout>
</template>

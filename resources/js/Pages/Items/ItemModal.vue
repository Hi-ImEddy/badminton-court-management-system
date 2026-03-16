<script setup>
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import { watch, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    show: Boolean,
    item: Object,
});

const emit = defineEmits(['close', 'saved']);

const form = useForm({
    id: null,
    type: 'product',
    name: '',
    sale_price: 0,
    cost_price: null,
    stock_quantity: 0,
    track_inventory: true,
    is_active: true,
});

watch(() => props.show, (newVal) => {
    if (newVal) {
        if (props.item) {
            form.id = props.item.id;
            form.type = props.item.type;
            form.name = props.item.name;
            form.sale_price = props.item.sale_price;
            form.cost_price = props.item.cost_price ?? null;
            form.stock_quantity = props.item.stock_quantity ?? 0;
            form.track_inventory = props.item.track_inventory;
            form.is_active = props.item.is_active;
        } else {
            form.reset();
            form.id = null;
            form.type = 'product';
            form.track_inventory = true;
            form.is_active = true;
        }
        form.clearErrors();
    }
});

const submit = () => {
    const data = form.data();

    if (!data.track_inventory) {
        data.stock_quantity = 0;
    }

    if (form.id) {
        axios.put(`/items/${form.id}`, data)
            .then(() => {
                emit('saved');
                closeModal();
            })
            .catch(error => {
                if (error.response?.data?.errors) {
                    Object.keys(error.response.data.errors).forEach(key => {
                        form.setError(key, error.response.data.errors[key][0]);
                    });
                }
            });
    } else {
        axios.post('/items', data)
            .then(() => {
                emit('saved');
                closeModal();
            })
            .catch(error => {
                if (error.response?.data?.errors) {
                    Object.keys(error.response.data.errors).forEach(key => {
                        form.setError(key, error.response.data.errors[key][0]);
                    });
                }
            });
    }
};

const closeModal = () => {
    emit('close');
};

const title = computed(() => props.item ? 'Cập nhật sản phẩm' : 'Thêm sản phẩm');
</script>

<template>
    <Modal :show="show" @close="closeModal">
        <div class="p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">{{ title }}</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <InputLabel for="type" value="Loại" />
                    <select
                        id="type"
                        v-model="form.type"
                        class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                    >
                        <option value="product">Sản phẩm</option>
                        <option value="service">Dịch vụ</option>
                    </select>
                    <InputError :message="form.errors.type" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="name" value="Tên" />
                    <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" />
                    <InputError :message="form.errors.name" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="sale_price" value="Giá bán" />
                    <TextInput id="sale_price" v-model="form.sale_price" type="number" class="mt-1 block w-full" />
                    <InputError :message="form.errors.sale_price" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="cost_price" value="Giá vốn" />
                    <TextInput id="cost_price" v-model="form.cost_price" type="number" class="mt-1 block w-full" />
                    <InputError :message="form.errors.cost_price" class="mt-2" />
                </div>

                <div class="col-span-2">
                    <label class="inline-flex items-center">
                        <input type="checkbox" v-model="form.track_inventory" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                        <span class="ml-2 text-sm text-gray-700">Theo dõi tồn kho</span>
                    </label>
                </div>

                <div>
                    <InputLabel for="stock_quantity" value="Số lượng tồn" />
                    <TextInput id="stock_quantity" v-model="form.stock_quantity" type="number" class="mt-1 block w-full" :disabled="!form.track_inventory" />
                    <InputError :message="form.errors.stock_quantity" class="mt-2" />
                </div>

                <div class="flex items-center">
                    <label class="inline-flex items-center">
                        <input type="checkbox" v-model="form.is_active" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                        <span class="ml-2 text-sm text-gray-700">Đang bán</span>
                    </label>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <SecondaryButton @click="closeModal">Hủy</SecondaryButton>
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
    </Modal>
</template>

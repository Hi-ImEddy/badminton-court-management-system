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
    customer: Object,
});

const emit = defineEmits(['close', 'saved']);

const form = useForm({
    id: null,
    name: '',
    phone: '',
    email: '',
});

watch(() => props.show, (newVal) => {
    if (newVal) {
        if (props.customer) {
            form.id = props.customer.id;
            form.name = props.customer.name;
            form.phone = props.customer.phone;
            form.email = props.customer.email || '';
        } else {
            form.reset();
            form.id = null;
        }
        form.clearErrors();
    }
});

const submit = () => {
    if (form.id) {
        axios.put(`/customers/${form.id}`, form.data())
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
        axios.post('/customers', form.data())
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

const title = computed(() => props.customer ? 'Cập nhật khách hàng' : 'Thêm khách hàng mới');
</script>

<template>
    <Modal :show="show" @close="closeModal">
        <div class="p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">
                {{ title }}
            </h2>

            <div class="space-y-4">
                <div>
                    <InputLabel for="name" value="Tên khách hàng" />
                    <TextInput
                        id="name"
                        v-model="form.name"
                        type="text"
                        class="mt-1 block w-full"
                        autofocus
                    />
                    <InputError :message="form.errors.name" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="phone" value="Số điện thoại" />
                    <TextInput
                        id="phone"
                        v-model="form.phone"
                        type="tel"
                        class="mt-1 block w-full"
                    />
                    <InputError :message="form.errors.phone" class="mt-2" />
                </div>

                <div>
                    <InputLabel for="email" value="Địa chỉ email" />
                    <TextInput
                        id="email"
                        v-model="form.email"
                        type="email"
                        class="mt-1 block w-full"
                    />
                    <InputError :message="form.errors.email" class="mt-2" />
                </div>
            </div>

            <div class="mt-6 flex justify-end">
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
    </Modal>
</template>

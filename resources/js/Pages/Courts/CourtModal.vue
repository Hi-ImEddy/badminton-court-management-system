<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import axios from 'axios';

const props = defineProps({
  show: Boolean,
  court: Object,
});

const emit = defineEmits(['close', 'saved']);

const form = ref({
  name: '',
  sport_type: 'badminton',
  is_active: true,
  sort_order: 0,
});
const errors = ref({});
const saving = ref(false);

watch(() => props.show, (val) => {
  if (val) {
    errors.value = {};
    if (props.court) {
      form.value = {
        name: props.court.name,
        sport_type: props.court.sport_type,
        is_active: props.court.is_active,
        sort_order: props.court.sort_order ?? 0,
      };
    } else {
      form.value = {
        name: '',
        sport_type: 'badminton',
        is_active: true,
        sort_order: 0,
      };
    }
  }
});

const submit = async () => {
  saving.value = true;
  errors.value = {};
  try {
    if (props.court) {
      await axios.put(`/courts/${props.court.id}`, form.value);
    } else {
      await axios.post('/courts', form.value);
    }
    emit('saved');
    emit('close');
  } catch (e) {
    if (e.response?.data?.errors) {
      errors.value = e.response.data.errors;
    }
  } finally {
    saving.value = false;
  }
};

const close = () => emit('close');
</script>

<template>
  <Modal :show="show" @close="close">
    <div class="p-6">
      <h2 class="text-lg font-medium text-gray-900 mb-4">
        {{ court ? 'Sửa sân' : 'Thêm sân' }}
      </h2>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
          <InputLabel for="name" value="Tên sân" />
          <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" />
          <InputError :message="errors.name?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="sport_type" value="Loại" />
          <select id="sport_type" v-model="form.sport_type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
            <option value="badminton">Cầu lông</option>
          </select>
          <InputError :message="errors.sport_type?.[0]" class="mt-2" />
        </div>
        <div>
          <InputLabel for="sort_order" value="Thứ tự" />
          <TextInput id="sort_order" v-model="form.sort_order" type="number" class="mt-1 block w-full" />
          <InputError :message="errors.sort_order?.[0]" class="mt-2" />
        </div>
        <div class="md:col-span-2">
          <label class="inline-flex items-center mt-4">
            <input type="checkbox" v-model="form.is_active" class="rounded border-gray-300">
            <span class="ml-2">Đang hoạt động</span>
          </label>
          <InputError :message="errors.is_active?.[0]" class="mt-2" />
        </div>
      </div>

      <div class="mt-6 flex justify-end">
        <SecondaryButton @click="close">Hủy</SecondaryButton>
        <PrimaryButton class="ml-3" :disabled="saving" @click="submit">
          Lưu
        </PrimaryButton>
      </div>
    </div>
  </Modal>
  </template>

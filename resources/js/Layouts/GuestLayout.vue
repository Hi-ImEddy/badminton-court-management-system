<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-gray-50 pt-6 sm:justify-center sm:pt-0">
        <div class="flex items-center gap-3">
            <Link href="/" class="flex items-center gap-2">
                <div class="h-10 w-10 rounded-full bg-green-600 text-white flex items-center justify-center font-bold">
                    BC
                </div>
                <div class="font-semibold text-gray-800">Quản lý sân cầu lông</div>
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-6 shadow-md sm:max-w-md sm:rounded-lg mx-4 sm:mx-0"
        >
            <slot />
        </div>
    </div>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: {
        type: Boolean,
    },
    canRegister: {
        type: Boolean,
    },
});
</script>

<template>
    <Head title="Trang chủ" />
    <div class="min-h-screen bg-gray-50 text-gray-800">
        <div class="mx-auto max-w-6xl px-6 py-10">
            <header class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-full bg-green-600 text-white flex items-center justify-center font-bold">BC</div>
                    <div class="font-semibold">Quản lý sân cầu lông</div>
                </div>
                <div class="flex items-center gap-3" v-if="canLogin">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="px-4 py-2 rounded-md bg-green-600 text-white hover:bg-green-700"
                    >
                        Vào tổng quan
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="px-4 py-2 rounded-md bg-green-600 text-white hover:bg-green-700"
                        >
                            Đăng nhập
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="px-4 py-2 rounded-md border border-green-600 text-green-700 hover:bg-green-50"
                        >
                            Đăng ký
                        </Link>
                    </template>
                </div>
            </header>

            <main class="mt-10 grid gap-6 md:grid-cols-2">
                <section class="rounded-xl bg-white p-6 shadow-sm">
                    <h1 class="text-3xl font-bold leading-tight">
                        Nền tảng quản lý vận hành sân cầu lông
                    </h1>
                    <p class="mt-4 text-gray-600">
                        Quản lý lịch sân, khách hàng, hóa đơn và thanh toán trên
                        một hệ thống thống nhất, trực quan và dễ sử dụng.
                    </p>
                    <ul class="mt-6 space-y-2 text-sm text-gray-700">
                        <li>• Theo dõi trạng thái sân theo thời gian thực</li>
                        <li>• Tính giá tự động theo khung giờ và quy tắc giá</li>
                        <li>• Quản lý công nợ và lịch sử thanh toán rõ ràng</li>
                    </ul>
                </section>
                <section class="rounded-xl bg-white p-6 shadow-sm">
                    <h2 class="text-xl font-semibold">Thông điệp sử dụng</h2>
                    <p class="mt-4 text-gray-600">
                        Hệ thống đã được Việt hóa toàn bộ để phù hợp với người
                        dùng Việt Nam, giúp thao tác nhanh và hạn chế nhầm lẫn
                        trong quá trình vận hành hằng ngày.
                    </p>
                    <div class="mt-6 grid grid-cols-1 gap-3">
                        <div class="rounded-lg border border-gray-100 p-3">
                            <div class="text-xs uppercase text-gray-500">Trạng thái</div>
                            <div class="font-medium mt-1">Đang sử dụng / Còn trống</div>
                        </div>
                        <div class="rounded-lg border border-gray-100 p-3">
                            <div class="text-xs uppercase text-gray-500">Thông báo</div>
                            <div class="font-medium mt-1">Lỗi, cảnh báo, thành công bằng tiếng Việt</div>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>
</template>

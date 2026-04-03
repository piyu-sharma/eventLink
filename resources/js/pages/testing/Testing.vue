<script setup lang="ts">
import NuxtWrapper from '@/layouts/NuxtWrapper.vue';
import Sidebar from '@/components/Sidebar.vue';
</script>

<template>
    <NuxtWrapper>
        <div class="flex h-screen bg-gray-100">
            <!-- Sidebar -->
            <Sidebar />

            <!-- Main Content -->
            <main class="flex-1 overflow-auto p-8">
                <h1 class="text-2xl font-bold text-gray-800">Welcome Page</h1>
                <p class="mt-4 text-gray-600">This is a demo of the simplified sidebar component.</p>
                <div class="mt-8 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-700">Sidebar Features</h2>
                    <ul class="mt-4 space-y-2 text-gray-600">
                        <li>• Click the circle button on the sidebar edge to collapse/expand</li>
                        <li>• Collapsed: 50x50px nav containers, 55x55px event selector</li>
                        <li>• 18px border radius on all interactive elements</li>
                        <li>• Tooltips appear on hover when collapsed</li>
                    </ul>
                </div>
            </main>
        </div>
    </NuxtWrapper>
</template>

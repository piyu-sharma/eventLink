<script setup lang="ts">
import VueBarcode from '@chenfengyuan/vue-barcode';

defineProps<{
    ticketCode: string;
}>();
</script>

<template>
    <div class="flex w-full flex-col gap-5 rounded-[20px] bg-white p-5 shadow-[0_5px_25px_0_rgba(0,0,0,0.15)]">
        <!-- Serial Number -->
        <div class="flex flex-col items-center gap-2">
            <p class="text-sm font-normal text-gray-600">Serial No. {{ ticketCode }}</p>

            <!-- Barcode -->
            <div class="flex w-full items-center justify-center overflow-hidden bg-white">
                <vue-barcode
                    class="w-full"
                    :value="ticketCode"
                    :options="{
                        format: 'CODE128',
                        height: 80,
                        width: 3,
                        margin: 0,
                        displayValue: false,
                        background: '#FFFFFF',
                        lineColor: '#000000',
                    }"
                />
            </div>
        </div>
    </div>
</template>

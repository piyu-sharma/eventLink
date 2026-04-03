<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import { Icon } from '@iconify/vue';
import { ref } from 'vue';

const startDate = defineModel<string>('startDate', { default: '' });
const endDate = defineModel<string>('endDate', { default: '' });

interface Props {
    errors?: Record<string, string>;
}

defineProps<Props>();

const expandedCard = ref<'start' | 'end' | null>('start');

const tempStart = ref('');
const tempEnd = ref('');

const openCard = (card: 'start' | 'end') => {
    if (expandedCard.value === card) {
        return;
    }
    expandedCard.value = card;
    if (card === 'start') {
        tempStart.value = startDate.value;
    } else {
        tempEnd.value = endDate.value;
    }
};

const confirmStart = () => {
    startDate.value = tempStart.value;
    expandedCard.value = null;
};

const cancelStart = () => {
    tempStart.value = startDate.value;
    expandedCard.value = null;
};

const confirmEnd = () => {
    endDate.value = tempEnd.value;
    expandedCard.value = null;
};

const cancelEnd = () => {
    tempEnd.value = endDate.value;
    expandedCard.value = null;
};
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col items-center justify-center gap-2 pt-[80px]">
            <p class="font-mediumn text-[22px] text-primary">3.</p>
            <div class="flex flex-col">
                <h2 class="text-[28px] font-normal text-black">When is your event?</h2>
            </div>
        </div>

        <div class="mt-[20px] mb-[80px] grid grid-cols-1 gap-4 px-[100px] sm:grid-cols-2">
            <!-- Event Starts Card -->
            <div
                :class="['overflow-hidden rounded-xl bg-white', expandedCard === 'start' && 'border border-gray-100 shadow-md']"
                @click="expandedCard !== 'start' && openCard('start')"
            >
                <button type="button" class="flex w-full items-center gap-2 px-[24px] py-[16px]" @click="openCard('start')">
                    <div class="flex-1">
                        <p class="text-left text-[22px] font-normal text-black">Event Starts:</p>
                    </div>
                    <Icon icon="mdi:calendar-today" class="h-5 w-5 text-[#49454F]" />
                </button>

                <div class="px-[24px] pt-[10px] pb-[28px]">
                    <input
                        v-if="expandedCard === 'start'"
                        v-model="tempStart"
                        type="datetime-local"
                        class="date-input w-full rounded-lg border border-[#D9D9D9] bg-white px-3 py-2 text-sm focus:border-[#D9D9D9] focus:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus:outline-none"
                    />
                    <input
                        v-else
                        :value="startDate"
                        type="datetime-local"
                        readonly
                        class="date-input pointer-events-none w-full rounded-lg border border-[#D9D9D9] bg-gray-50 px-3 py-2 text-sm text-gray-500"
                    />
                </div>
                <div v-if="expandedCard === 'start'" class="flex justify-end gap-2 px-[24px] pb-[16px]">
                    <Button variant="ghost" size="xs" class="text-[#323232]" @click.stop="cancelStart"> Cancel </Button>
                    <Button variant="ghost" class="font-medium text-[#323232]" size="xs" @click.stop="confirmStart"> OK </Button>
                </div>
            </div>

            <!-- Event Ends Card -->
            <div
                :class="['overflow-hidden rounded-xl bg-white', expandedCard === 'end' && 'border border-gray-100 shadow-md']"
                @click="expandedCard !== 'end' && openCard('end')"
            >
                <button type="button" class="flex w-full items-center gap-2 px-[24px] py-[16px]" @click="openCard('end')">
                    <div class="flex-1">
                        <p class="text-left text-[22px] font-normal text-black">Event Ends:</p>
                    </div>
                    <Icon icon="mdi:calendar-today" class="h-5 w-5 text-[#49454F]" />
                </button>

                <div class="px-[24px] pt-[10px] pb-[28px]">
                    <input
                        v-if="expandedCard === 'end'"
                        v-model="tempEnd"
                        type="datetime-local"
                        class="date-input w-full rounded-lg border border-[#D9D9D9] bg-white px-3 py-2 text-sm focus:border-[#D9D9D9] focus:shadow-[0_0_0_2px_rgba(75,41,118,0.3)] focus:outline-none"
                    />
                    <input
                        v-else
                        :value="endDate"
                        type="datetime-local"
                        readonly
                        class="date-input pointer-events-none w-full rounded-lg border border-[#D9D9D9] bg-gray-50 px-3 py-2 text-sm text-gray-500"
                    />
                </div>
                <div v-if="expandedCard === 'end'" class="flex justify-end gap-2 px-[24px] pb-[16px]">
                    <Button variant="ghost" size="xs" class="text-[#323232]" @click.stop="cancelEnd"> Cancel </Button>
                    <Button variant="ghost" class="font-medium text-[#323232]" size="xs" @click.stop="confirmEnd"> OK </Button>
                </div>
            </div>
        </div>

        <span v-if="errors?.start_date" class="text-xs text-red-500">{{ errors.start_date }}</span>
        <span v-if="errors?.end_date" class="text-xs text-red-500">{{ errors.end_date }}</span>
    </div>
</template>

<style scoped>
.date-input {
    position: relative;
}

.date-input::-webkit-calendar-picker-indicator {
    opacity: 0;
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}
</style>

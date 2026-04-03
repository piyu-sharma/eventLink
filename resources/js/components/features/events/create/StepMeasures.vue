<script setup lang="ts">
import Button from '@/components/ui/Button.vue';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import type { EventMeasureInput, Kpi } from '@/types';
import { Icon } from '@iconify/vue';
import { computed, nextTick, ref } from 'vue';

interface Props {
    kpis: Kpi[];
}

const props = defineProps<Props>();

const measures = defineModel<EventMeasureInput[]>({ default: () => [] });

const ghostValue = ref<string | null>(null);
const justPromotedIndex = ref<number | null>(null);

const kpiOptions = computed(() =>
    props.kpis.map((kpi) => ({
        label: kpi.name,
        value: kpi.id,
    })),
);

const getUnitOptions = (kpiId: string) => {
    const kpi = props.kpis.find((k) => k.id === kpiId);
    if (!kpi) return [];
    return kpi.kpi_units.map((unit) => ({
        label: unit.symbol ? `${unit.name} (${unit.symbol})` : unit.name,
        value: unit.id,
    }));
};

const promoteGhostRow = async () => {
    if (!ghostValue.value && ghostValue.value !== '0') return;
    justPromotedIndex.value = measures.value.length;
    measures.value = [...measures.value, { target_value: Number(ghostValue.value), kpi_id: '', kpi_unit_id: '' }];
    ghostValue.value = null;

    await nextTick();
    justPromotedIndex.value = null;
};

const removeRow = (index: number) => {
    if (measures.value.length <= 1) return;
    measures.value = measures.value.filter((_, i) => i !== index);
};

const updateMeasure = (index: number, field: keyof EventMeasureInput, value: any) => {
    const updated = [...measures.value];
    updated[index] = { ...updated[index], [field]: value };

    // Reset unit when category changes
    if (field === 'kpi_id') {
        updated[index].kpi_unit_id = '';
    }

    measures.value = updated;
};

// Start with one empty row if empty
if (measures.value.length === 0) {
    measures.value = [{ target_value: null, kpi_id: '', kpi_unit_id: '' }];
}
</script>

<template>
    <div class="flex flex-col items-center gap-5">
        <div class="flex flex-col items-center justify-center gap-2 pt-[80px]">
            <p class="text-[22px] font-medium text-primary">5.</p>
            <div class="flex flex-col">
                <h2 class="text-[28px] font-normal text-black">How will you measure success? (max 4)</h2>
            </div>
        </div>

        <div class="mt-[20px] mb-[40px] flex w-[700px] flex-col gap-3">
            <!-- Active rows -->
            <div v-for="(measure, index) in measures" :key="index" class="flex items-start gap-3">
                <span class="mt-1.5 w-5 shrink-0 text-sm font-medium text-gray-500">{{ index + 1 }}.</span>

                <div class="grid flex-1 grid-cols-3 gap-3">
                    <Input
                        :model-value="measure.target_value"
                        type="number"
                        placeholder="Number only"
                        @update:model-value="updateMeasure(index, 'target_value', $event ? Number($event) : null)"
                    />

                    <Select
                        :model-value="measure.kpi_id"
                        placeholder="Category"
                        :items="kpiOptions"
                        value-key="value"
                        label-key="label"
                        :default-open="justPromotedIndex === index"
                        @update:model-value="updateMeasure(index, 'kpi_id', $event)"
                    />

                    <Select
                        :model-value="measure.kpi_unit_id"
                        placeholder="Unit"
                        :items="getUnitOptions(measure.kpi_id)"
                        value-key="value"
                        label-key="label"
                        :disabled="!measure.kpi_id"
                        @update:model-value="updateMeasure(index, 'kpi_unit_id', $event)"
                    />
                </div>

                <Button
                    v-if="measures.length > 1"
                    variant="ghost"
                    size="xs"
                    leading-icon="heroicons:x-mark-20-solid"
                    icon-only
                    class="mt-1 shrink-0 text-[#323232]"
                    @click="removeRow(index)"
                />
                <div v-else class="w-6 shrink-0" />
            </div>

            <!-- Ghost row -->
            <div v-if="measures.length < 4" class="flex items-start gap-3 opacity-50">
                <span class="mt-1.5 flex w-5 shrink-0 items-center justify-center">
                    <Icon icon="heroicons:plus-20-solid" class="size-4 text-gray-400" />
                </span>

                <div class="grid flex-1 grid-cols-3 gap-3">
                    <Input v-model="ghostValue" type="number" placeholder="Number only" @keydown.enter="promoteGhostRow" @focusout="promoteGhostRow" />

                    <Select placeholder="Category" disabled />

                    <Select placeholder="Unit" disabled />
                </div>

                <div class="w-6 shrink-0" />
            </div>
        </div>
    </div>
</template>

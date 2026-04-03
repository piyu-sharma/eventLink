<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue';
import Textarea from '@/components/ui/Textarea.vue';

const description = defineModel<string>('description', { default: '' });
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-col items-center justify-center gap-2 pt-[80px]">
            <p class="font-mediumn text-[22px] text-primary">1.</p>
            <div class="flex flex-col">
                <h2 class="text-[28px] font-normal text-black">Please describe the event you want to create.</h2>
                <p class="text-[14px] font-light text-gray-500">
                    The longer the description, the more accurate your AI will be. You can make changes later.
                </p>
            </div>
        </div>
        <div class="mt-[20px] flex flex-col gap-3 px-22 pb-[40px]">
            <Textarea
                v-model="description"
                :rows="3"
                placeholder='Example: "Hackathon + networking. Help students meet mentors. Participants leave with 3-5 new connections."'
            />

            <Badge class="w-fit" variant="primary" size="sm" icon="mdi:sparkles">For AI Prompting</Badge>
        </div>
    </div>
</template>

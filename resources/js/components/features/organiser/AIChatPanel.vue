<script setup lang="ts">
import { Icon } from '@iconify/vue';
import { ref } from 'vue';

interface ChatMessage {
    type: 'ai' | 'user';
    text: string;
    author?: string;
    timestamp?: string;
}

const inputText = ref('');

const chatMessages: ChatMessage[] = [
    {
        type: 'ai',
        text: 'Changes made to AI information permission. [Agenda updated on 2025-10-20, 5:50 pm]',
    },
    {
        type: 'ai',
        text: 'Regenerated. [Agenda updated on 2025-10-20, 5:50 pm]',
    },
    {
        type: 'user',
        text: 'Put in more break time in the agenda and try to ensure the most similar sessions are held parallel.',
        author: 'Airada S.',
        timestamp: '25-10-20, 5:55 pm',
    },
    {
        type: 'ai',
        text: "I've adjusted the agenda based on your agenda. What do you think about the new agenda? [Agenda updated on 2025-10-20, 5:55 pm]",
    },
];
</script>

<template>
    <div class="flex h-full w-1/2 min-w-[400px] flex-col">
        <!-- Header -->
        <div class="flex h-[58px] items-center justify-center rounded-tl-[20px] bg-eventlink">
            <h3 class="text-[20px] font-medium text-white">AI Task Suggestions | Operation Team</h3>
        </div>

        <!-- Chat Area -->
        <div class="flex flex-1 flex-col bg-[#F8F8F8]">
            <!-- Messages -->
            <div class="flex-1 space-y-4 overflow-y-auto px-10 py-5">
                <template v-for="(message, index) in chatMessages" :key="index">
                    <!-- AI Message -->
                    <div v-if="message.type === 'ai'" class="flex items-center gap-2">
                        <!-- AI Avatar -->
                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#4B2976]">
                            <Icon icon="mdi:robot" class="h-4 w-4 text-white" />
                        </div>
                        <!-- Message Bubble -->
                        <div class="relative">
                            <div class="rounded-[10px] bg-[#E8E8E8] px-3 py-2">
                                <p class="text-sm text-black">{{ message.text }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- User Message -->
                    <div v-else class="flex flex-col items-end gap-1">
                        <div class="flex items-center gap-2">
                            <!-- Message Bubble -->
                            <div class="relative">
                                <div class="rounded-[10px] bg-[#4B2976] px-3 py-2">
                                    <p class="text-sm text-white">{{ message.text }}</p>
                                </div>
                            </div>
                            <!-- User Avatar -->
                            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#4B2976]">
                                <Icon icon="mdi:account" class="h-4 w-4 text-white" />
                            </div>
                        </div>
                        <!-- Timestamp -->
                        <p v-if="message.timestamp" class="pr-9 text-xs text-[#777]">
                            Prompt submitted by {{ message.author }} | {{ message.timestamp }}.
                        </p>
                    </div>
                </template>
            </div>

            <!-- Input Area -->
            <div class="px-10 pb-5">
                <div class="flex items-center gap-2 rounded-[20px] border border-[#D9D9D9] bg-white px-3 py-2">
                    <button type="button" class="text-[#777]">
                        <Icon icon="mdi:plus" class="h-6 w-6" />
                    </button>

                    <input
                        v-model="inputText"
                        type="text"
                        placeholder="Any other prompts for AgendaAI?"
                        class="flex-1 bg-transparent text-sm text-black outline-none placeholder:text-[#777]"
                    />
                    <div class="flex items-center gap-1">
                        <!-- <button type="button" class="text-[#777]">
                            <Icon icon="mdi:microphone" class="h-6 w-6" />
                        </button> -->
                        <button type="button" class="flex h-6 w-6 cursor-pointer items-center justify-center rounded-full bg-[#4B2976]">
                            <Icon icon="mdi:send" class="h-4 w-4 text-white" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

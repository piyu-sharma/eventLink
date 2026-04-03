<script setup lang="ts">
import AIChatPanel from './AIChatPanel.vue';
import AITaskSuggestionsTable from './AITaskSuggestionsTable.vue';

interface SuggestedTask {
    time: string;
    milestone: string;
    description: string;
}

const emit = defineEmits<{
    addTask: [task: SuggestedTask];
}>();

const handleAddTask = (task: SuggestedTask): void => {
    emit('addTask', task);
};
</script>

<template>
    <div class="flex h-[382px] overflow-hidden rounded-[20px] shadow-[0px_5px_25px_0px_rgba(0,0,0,0.3)]">
        <!-- Left Panel - Chat -->
        <AIChatPanel />

        <!-- Right Panel - Task Suggestions -->
        <AITaskSuggestionsTable @add-task="handleAddTask" />
    </div>
</template>

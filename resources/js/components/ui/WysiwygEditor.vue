<script setup lang="ts">
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import Placeholder from '@tiptap/extension-placeholder';
import Underline from '@tiptap/extension-underline';
import TextAlign from '@tiptap/extension-text-align';
import { Icon } from '@iconify/vue';
import { ref, watch, onBeforeUnmount } from 'vue';

interface Props {
    modelValue: string;
    placeholder?: string;
}

const props = withDefaults(defineProps<Props>(), {
    placeholder: 'Write something...',
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
    'files-selected': [files: File[]];
}>();

const fileInputRef = ref<HTMLInputElement | null>(null);

const handleAddMedia = () => {
    fileInputRef.value?.click();
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files.length > 0) {
        emit('files-selected', Array.from(target.files));
        // Reset the input so the same file can be selected again
        if (target) target.value = '';
    }
};

const editor = useEditor({
    extensions: [
        StarterKit,
        Placeholder.configure({
            placeholder: props.placeholder,
        }),
        Underline,
        TextAlign.configure({
            types: ['heading', 'paragraph'],
        }),
    ],
    content: props.modelValue,
    editorProps: {
        attributes: {
            class: 'prose prose-sm max-w-none focus:outline-none min-h-[220px] px-4 py-3',
        },
    },
    onUpdate: ({ editor }) => {
        const html = editor.getHTML();
        emit('update:modelValue', html);
    },
});

watch(
    () => props.modelValue,
    (value) => {
        const isSame = editor.value?.getHTML() === value;
        if (!isSame && editor.value) {
            editor.value.commands.setContent(value, false);
        }
    }
);

onBeforeUnmount(() => {
    editor.value?.destroy();
});
</script>

<template>
    <div class="flex h-full flex-col overflow-hidden rounded-lg border-2 border-gray-300 bg-white focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20">
        <!-- Hidden file input -->
        <input
            ref="fileInputRef"
            type="file"
            multiple
            accept="*/*"
            class="hidden"
            @change="handleFileChange"
        />

        <!-- Editor Content -->
        <div class="flex-1 overflow-y-auto">
            <EditorContent :editor="editor" />
        </div>

        <!-- Toolbar at Bottom -->
        <div v-if="editor" class="flex flex-wrap gap-1 border-t border-gray-200 bg-gray-50 p-2">
            <button
                @click="editor.chain().focus().toggleBold().run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive('bold')
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Bold"
            >
                <Icon icon="mdi:format-bold" class="h-4 w-4" />
            </button>
            <button
                @click="editor.chain().focus().toggleItalic().run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive('italic')
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Italic"
            >
                <Icon icon="mdi:format-italic" class="h-4 w-4" />
            </button>
            <button
                @click="editor.chain().focus().toggleStrike().run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive('strike')
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Strikethrough"
            >
                <Icon icon="mdi:format-strikethrough" class="h-4 w-4" />
            </button>
            <button
                @click="editor.chain().focus().toggleUnderline().run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive('underline')
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Underline"
            >
                <Icon icon="mdi:format-underline" class="h-4 w-4" />
            </button>

            <div class="mx-0.5 w-px bg-gray-300"></div>

            <button
                @click="editor.chain().focus().toggleBulletList().run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive('bulletList')
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Bullet List"
            >
                <Icon icon="mdi:format-list-bulleted" class="h-4 w-4" />
            </button>
            <button
                @click="editor.chain().focus().toggleOrderedList().run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive('orderedList')
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Ordered List"
            >
                <Icon icon="mdi:format-list-numbered" class="h-4 w-4" />
            </button>

            <div class="mx-0.5 w-px bg-gray-300"></div>

            <button
                @click="editor.chain().focus().setTextAlign('left').run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive({ textAlign: 'left' })
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Align Left"
            >
                <Icon icon="mdi:format-align-left" class="h-4 w-4" />
            </button>
            <button
                @click="editor.chain().focus().setTextAlign('center').run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive({ textAlign: 'center' })
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Align Center"
            >
                <Icon icon="mdi:format-align-center" class="h-4 w-4" />
            </button>
            <button
                @click="editor.chain().focus().setTextAlign('right').run()"
                :class="[
                    'rounded p-1 transition-colors',
                    editor.isActive({ textAlign: 'right' })
                        ? 'bg-primary text-white'
                        : 'text-gray-700 hover:bg-gray-200'
                ]"
                type="button"
                title="Align Right"
            >
                <Icon icon="mdi:format-align-right" class="h-4 w-4" />
            </button>

            <button
                type="button"
                class="ml-auto rounded bg-cyan-500 px-3 py-1 text-xs font-semibold text-white hover:bg-cyan-600"
                @click="handleAddMedia"
            >
                Add media
            </button>
        </div>
    </div>
</template>

<style>
/* Placeholder styles */
.tiptap p.is-editor-empty:first-child::before {
    color: #9ca3af;
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
}

/* Additional prose styling */
.tiptap {
    min-height: 220px;
}

.tiptap p {
    margin: 0.25rem 0;
    font-size: 0.875rem;
    line-height: 1.5;
}

.tiptap p:first-child {
    margin-top: 0;
}

.tiptap p:last-child {
    margin-bottom: 0;
}

.tiptap ul,
.tiptap ol {
    padding-left: 1.5rem;
    margin: 0.25rem 0;
    font-size: 0.875rem;
}

.tiptap blockquote {
    border-left: 3px solid #e5e7eb;
    padding-left: 1rem;
    margin: 0.25rem 0;
    color: #6b7280;
    font-size: 0.875rem;
}

.tiptap pre {
    background: #1f2937;
    color: #f3f4f6;
    font-family: 'JetBrainsMono', monospace;
    padding: 0.75rem 1rem;
    border-radius: 0.5rem;
    margin: 0.25rem 0;
    font-size: 0.8125rem;
}

.tiptap code {
    background: #1f2937;
    color: #f3f4f6;
    padding: 0.1rem 0.3rem;
    border-radius: 0.25rem;
    font-size: 0.8125rem;
}

.tiptap pre code {
    padding: 0;
    background: none;
    color: inherit;
    font-size: 0.75rem;
}

.tiptap u {
    text-decoration: underline;
}
</style>

<script setup lang="ts">
import { EditorContent, useEditor } from '@tiptap/vue-3';
import Placeholder from '@tiptap/extension-placeholder';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Heading1,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Quote,
    Redo2,
    RemoveFormatting,
    Strikethrough,
    Underline,
    Undo2,
    Unlink,
} from '@lucide/vue';
import { watch } from 'vue';

const props = withDefaults(
    defineProps<{
        modelValue: string;
        id?: string;
        placeholder?: string;
        ariaLabel?: string;
    }>(),
    {
        id: undefined,
        placeholder: 'Write here...',
        ariaLabel: 'Rich text editor',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const editor = useEditor({
    extensions: [
        StarterKit.configure({
            heading: { levels: [1, 2, 3] },
            link: {
                openOnClick: false,
                autolink: true,
                HTMLAttributes: {
                    rel: 'noopener noreferrer nofollow',
                    target: '_blank',
                },
            },
        }),
        Placeholder.configure({
            placeholder: props.placeholder,
        }),
    ],
    content: props.modelValue || '',
    editorProps: {
        attributes: {
            ...(props.id ? { id: props.id } : {}),
            class: 'rich-content',
            'aria-label': props.ariaLabel,
        },
    },
    onUpdate: ({ editor: instance }) => {
        emit('update:modelValue', instance.isEmpty ? '' : instance.getHTML());
    },
});

watch(
    () => props.modelValue,
    (value) => {
        const instance = editor.value;

        if (!instance) {
            return;
        }

        const current = instance.isEmpty ? '' : instance.getHTML();

        if ((value ?? '') !== current) {
            instance.commands.setContent(value || '', { emitUpdate: false });
        }
    },
);

const setLink = () => {
    const instance = editor.value;

    if (!instance) {
        return;
    }

    const previousUrl = String(instance.getAttributes('link').href ?? '');
    const url = window.prompt('Link URL', previousUrl || 'https://');

    if (url === null) {
        return;
    }

    if (url.trim() === '') {
        instance.chain().focus().extendMarkRange('link').unsetLink().run();

        return;
    }

    const href = /^(https?:|mailto:|tel:)/i.test(url)
        ? url.trim()
        : `https://${url.trim()}`;

    instance.chain().focus().extendMarkRange('link').setLink({ href }).run();
};
</script>

<template>
    <div
        class="rich-editor border-input bg-background focus-within:border-ring focus-within:ring-ring/50 overflow-hidden rounded-md border shadow-xs transition-[color,box-shadow] focus-within:ring-[3px]"
    >
        <div
            v-if="editor"
            class="bg-muted/40 flex flex-wrap items-center gap-0.5 border-b px-2 py-1.5"
            role="toolbar"
            aria-label="Formatting"
        >
            <button
                type="button"
                title="Bold"
                aria-label="Bold"
                :aria-pressed="editor.isActive('bold')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('bold')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleBold().run()"
            >
                <Bold class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Italic"
                aria-label="Italic"
                :aria-pressed="editor.isActive('italic')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('italic')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleItalic().run()"
            >
                <Italic class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Underline"
                aria-label="Underline"
                :aria-pressed="editor.isActive('underline')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('underline')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleUnderline().run()"
            >
                <Underline class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Strikethrough"
                aria-label="Strikethrough"
                :aria-pressed="editor.isActive('strike')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('strike')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleStrike().run()"
            >
                <Strikethrough class="h-4 w-4" />
            </button>

            <span class="bg-border mx-1 h-5 w-px" />

            <button
                type="button"
                title="Heading 1"
                aria-label="Heading 1"
                :aria-pressed="editor.isActive('heading', { level: 1 })"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('heading', { level: 1 })
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="
                    editor.chain().focus().toggleHeading({ level: 1 }).run()
                "
            >
                <Heading1 class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Heading 2"
                aria-label="Heading 2"
                :aria-pressed="editor.isActive('heading', { level: 2 })"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('heading', { level: 2 })
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="
                    editor.chain().focus().toggleHeading({ level: 2 }).run()
                "
            >
                <Heading2 class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Heading 3"
                aria-label="Heading 3"
                :aria-pressed="editor.isActive('heading', { level: 3 })"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('heading', { level: 3 })
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="
                    editor.chain().focus().toggleHeading({ level: 3 }).run()
                "
            >
                <Heading3 class="h-4 w-4" />
            </button>

            <span class="bg-border mx-1 h-5 w-px" />

            <button
                type="button"
                title="Bullet list"
                aria-label="Bullet list"
                :aria-pressed="editor.isActive('bulletList')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('bulletList')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleBulletList().run()"
            >
                <List class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Numbered list"
                aria-label="Numbered list"
                :aria-pressed="editor.isActive('orderedList')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('orderedList')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleOrderedList().run()"
            >
                <ListOrdered class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Quote"
                aria-label="Quote"
                :aria-pressed="editor.isActive('blockquote')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('blockquote')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="editor.chain().focus().toggleBlockquote().run()"
            >
                <Quote class="h-4 w-4" />
            </button>

            <span class="bg-border mx-1 h-5 w-px" />

            <button
                type="button"
                title="Add or edit link"
                aria-label="Add or edit link"
                :aria-pressed="editor.isActive('link')"
                class="hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                :class="
                    editor.isActive('link')
                        ? 'bg-primary text-primary-foreground hover:bg-primary/90'
                        : 'text-muted-foreground'
                "
                @click="setLink"
            >
                <Link2 class="h-4 w-4" />
            </button>
            <button
                v-if="editor.isActive('link')"
                type="button"
                title="Remove link"
                aria-label="Remove link"
                class="text-muted-foreground hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                @click="
                    editor
                        .chain()
                        .focus()
                        .extendMarkRange('link')
                        .unsetLink()
                        .run()
                "
            >
                <Unlink class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Clear formatting"
                aria-label="Clear formatting"
                class="text-muted-foreground hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors"
                @click="
                    editor.chain().focus().unsetAllMarks().clearNodes().run()
                "
            >
                <RemoveFormatting class="h-4 w-4" />
            </button>

            <span class="bg-border mx-1 h-5 w-px" />

            <button
                type="button"
                title="Undo"
                aria-label="Undo"
                :disabled="!editor.can().undo()"
                class="text-muted-foreground hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors disabled:pointer-events-none disabled:opacity-40"
                @click="editor.chain().focus().undo().run()"
            >
                <Undo2 class="h-4 w-4" />
            </button>
            <button
                type="button"
                title="Redo"
                aria-label="Redo"
                :disabled="!editor.can().redo()"
                class="text-muted-foreground hover:bg-muted inline-flex h-8 w-8 items-center justify-center rounded-md transition-colors disabled:pointer-events-none disabled:opacity-40"
                @click="editor.chain().focus().redo().run()"
            >
                <Redo2 class="h-4 w-4" />
            </button>
        </div>

        <EditorContent :editor="editor" />
    </div>
</template>

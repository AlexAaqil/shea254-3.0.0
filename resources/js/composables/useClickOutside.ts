import { onBeforeUnmount, onMounted, type Ref } from 'vue';

export function useClickOutside(
    elementRef: Ref<HTMLElement | null>,
    callback: () => void,
): void {
    const handler = (event: MouseEvent | TouchEvent) => {
        const el = elementRef.value;
        if (!el || el.contains(event.target as Node)) {
            return;
        }
        callback();
    };

    onMounted(() => {
        document.addEventListener('mousedown', handler);
        document.addEventListener('touchstart', handler);
    });

    onBeforeUnmount(() => {
        document.removeEventListener('mousedown', handler);
        document.removeEventListener('touchstart', handler);
    });
}

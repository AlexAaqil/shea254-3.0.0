type MetaEventData = Record<string, unknown>;

declare global {
    interface Window {
        fbq?: (...args: unknown[]) => void;
    }
}

export function trackMetaEvent(
    eventName: string,
    data: MetaEventData = {},
    eventId?: string,
): void {
    if (typeof window === 'undefined' || typeof window.fbq !== 'function') {
        return;
    }

    const options = eventId ? { eventID: eventId } : undefined;

    if (options) {
        window.fbq('track', eventName, data, options);
    } else {
        window.fbq('track', eventName, data);
    }
}

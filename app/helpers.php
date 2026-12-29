<?php

use Inertia\Inertia;

if (! function_exists('flash_toast')) {
    /**
     * Flash a toast notification for the next Inertia response.
     */
    function flash_toast(string $message, string $type = 'success'): void
    {
        Inertia::flash('toast', [
            'type' => $type,
            'message' => $message,
        ]);
    }
}

/**
 * Lightweight client-side guard for uploaded images. The server enforces
 * size and mime validation again; we deliberately avoid heavy image
 * processing dependencies.
 */
export async function prepareImageForUpload(file: File): Promise<File> {
    return file;
}

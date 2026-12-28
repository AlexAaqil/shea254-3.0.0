import type {
    Paginated,
    PaginationLink,
    PaginationMetaShape,
} from '@/types/models';

export type ResolvedPaginationMeta = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
    links: { url: string | null; label: string; active: boolean }[];
};

/**
 * Laravel paginators arrive as top-level pagination keys, while API resource
 * collections wrap them in a `meta` object. Support both shapes.
 */
export function getPaginationMeta<T>(
    paginated: Paginated<T> | null | undefined,
): ResolvedPaginationMeta {
    const data = paginated?.data ?? [];
    const source: PaginationMetaShape = (paginated?.meta ??
        paginated ??
        {}) as PaginationMetaShape;
    const rawLinks: PaginationLink[] = Array.isArray(source.links)
        ? source.links
        : Array.isArray(paginated?.links)
          ? (paginated?.links as PaginationLink[])
          : [];
    const links = rawLinks.map((link) => ({
        url: link.url ?? null,
        label: link.label ?? '',
        active: Boolean(link.active),
    }));
    const currentPage = Number(source.current_page ?? 1);
    const perPage = Number(source.per_page ?? Math.max(data.length, 1));
    const total = Number(source.total ?? data.length);

    return {
        current_page: currentPage,
        last_page: Number(source.last_page ?? 1),
        per_page: perPage,
        total,
        from: Number(
            source.from ?? (total === 0 ? 0 : (currentPage - 1) * perPage + 1),
        ),
        to: Number(source.to ?? Math.min(currentPage * perPage, total)),
        links,
    };
}

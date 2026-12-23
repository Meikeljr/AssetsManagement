export function formatRupiah(value: number | string | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '-';
    }

    const number = typeof value === 'string' ? Number(value) : value;

    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(number);
}

export function statusClass(status: string): string {
    switch (status) {
        case 'Available':
        case 'Selesai':
        case 'Tepat Waktu':
            return 'border-moss-200 bg-moss-50 text-moss-800';
        case 'Used':
        case 'Perbaikan':
        case 'Draf':
            return 'border-ember-200 bg-ember-50 text-ember-800';
        case 'Dimusnahkan':
        case 'Rusak':
        case 'Terlambat':
            return 'border-clay-200 bg-clay-50 text-clay-800';
        case 'Terjadwal':
        default:
            return 'border-ink-200 bg-ink-50 text-ink-700';
    }
}

export function qualityClass(quality: string): string {
    return quality === 'Baik'
        ? 'border-moss-200 bg-moss-50 text-moss-800'
        : 'border-clay-200 bg-clay-50 text-clay-800';
}

export function activeClass(isActive: boolean): string {
    return isActive
        ? 'border-moss-200 bg-moss-50 text-moss-800'
        : 'border-ink-200 bg-ink-50 text-ink-600';
}

export function buildQuery(
    filters: Record<string, string | number | null | undefined>,
): Record<string, string | number> {
    const query: Record<string, string | number> = {};

    Object.entries(filters).forEach(([key, value]) => {
        if (value !== null && value !== undefined && value !== '') {
            query[key] = value;
        }
    });

    return query;
}

export function queryString(filters: Record<string, string | number | null | undefined>): string {
    const params = new URLSearchParams();

    Object.entries(buildQuery(filters)).forEach(([key, value]) => {
        params.set(key, String(value));
    });

    const result = params.toString();

    return result === '' ? '' : `?${result}`;
}

export function withQuery(
    url: string,
    filters: Record<string, string | number | null | undefined>,
): string {
    const query = new URLSearchParams(
        Object.entries(buildQuery(filters)).map(([key, value]) => [key, String(value)]),
    ).toString();

    return query === '' ? url : `${url}?${query}`;
}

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
            return 'border-blue-200 bg-blue-100 text-blue-700';
        case 'Used':
            return 'border-amber-200 bg-amber-100 text-amber-700';
        case 'Perbaikan':
            return 'border-purple-200 bg-purple-100 text-purple-700';
        case 'Dimusnahkan':
        case 'Rusak':
        case 'Terlambat':
            return 'border-red-200 bg-red-100 text-red-700';
        case 'Selesai':
        case 'Tepat Waktu':
            return 'border-emerald-200 bg-emerald-100 text-emerald-700';
        case 'Draf':
            return 'border-yellow-200 bg-yellow-100 text-yellow-800';
        case 'Terjadwal':
            return 'border-slate-200 bg-slate-100 text-slate-700';
        default:
            return 'border-slate-200 bg-slate-100 text-slate-700';
    }
}

export function buildQuery(filters: Record<string, string | number | null | undefined>): Record<string, string | number> {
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

export function download(url: string): void {
    window.location.href = url;
}

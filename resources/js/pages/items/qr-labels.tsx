import AppLayout from '@/components/app-layout';
import { Button, ButtonLink, Card } from '@/components/ui';
import { index } from '@/routes/items';

type Props = {
    labels: {
        id: number;
        code: string;
        name: string;
        url: string;
        svg: string;
    }[];
};

export default function ItemQrLabels({ labels }: Props) {
    return (
        <AppLayout
            title="Label QR Item"
            breadcrumb={['Transaksi Item', 'Penambahan Item', 'Label QR']}
            actions={
                <>
                    <Button
                        variant="secondary"
                        onClick={() => window.print()}
                        disabled={labels.length === 0}
                        className="print:hidden"
                    >
                        Cetak Label
                    </Button>
                    <ButtonLink
                        href={index().url}
                        variant="secondary"
                        className="print:hidden"
                    >
                        Kembali
                    </ButtonLink>
                </>
            }
        >
            <Card className="p-4 print:rounded-none print:border-0 print:p-0">
                <p className="mb-4 text-sm text-ink-600 print:hidden">
                    Label berikut berisi QR yang mengarah ke halaman scan item. Klik Cetak
                    Label untuk mencetak.
                </p>
                {labels.length === 0 ? (
                    <div className="px-4 py-12 text-center">
                        <h2 className="font-semibold text-ink-950">Belum ada label QR</h2>
                        <p className="mt-1 text-sm text-ink-600">
                            Tambahkan item terlebih dahulu sebelum mencetak label.
                        </p>
                    </div>
                ) : (
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                        {labels.map((label) => (
                            <div
                                key={label.id}
                                className="qr-label break-inside-avoid rounded-md border border-ink-300 bg-white p-3 text-center"
                            >
                                <div
                                    role="img"
                                    aria-label={`Kode QR untuk ${label.code}, ${label.name}`}
                                    className="mx-auto w-full max-w-[150px]"
                                    dangerouslySetInnerHTML={{ __html: label.svg }}
                                />
                                <p className="mt-2">
                                    <span className="code-tag">{label.code}</span>
                                </p>
                                <p className="mt-1 line-clamp-2 text-xs text-ink-700">
                                    {label.name}
                                </p>
                            </div>
                        ))}
                    </div>
                )}
            </Card>
        </AppLayout>
    );
}

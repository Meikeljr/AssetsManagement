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
                    <Button variant="secondary" onClick={() => window.print()}>
                        Cetak Label
                    </Button>
                    <ButtonLink href={index().url} variant="secondary" className="print:hidden">Kembali</ButtonLink>
                </>
            }
        >
            <Card className="p-4 print:border-0 print:shadow-none">
                <p className="mb-4 text-sm text-slate-600 print:hidden">
                    Label berikut berisi QR yang mengarah ke halaman scan item. Klik Cetak Label untuk mencetak.
                </p>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
                    {labels.map((label) => (
                        <div key={label.id} className="break-inside-avoid rounded-lg border border-slate-300 bg-white p-3 text-center">
                            <div className="mx-auto flex h-[150px] w-[150px] items-center justify-center" dangerouslySetInnerHTML={{ __html: label.svg }} />
                            <p className="mt-1 font-mono text-xs font-bold text-slate-800">{label.code}</p>
                            <p className="line-clamp-2 text-[11px] text-slate-600">{label.name}</p>
                        </div>
                    ))}
                </div>
            </Card>
        </AppLayout>
    );
}

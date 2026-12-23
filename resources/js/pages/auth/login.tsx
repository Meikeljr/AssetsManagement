import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { store as loginStore } from '@/routes/login';
import { Alert, Button, Field, inputClass } from '@/components/ui';

export default function Login() {
    const { appName } = usePage<{ appName: string }>().props;
    const form = useForm({
        identifier: '',
        password: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(loginStore().url, {
            onFinish: () => form.reset('password'),
        });
    };

    return (
        <>
            <Head title="Login" />
            <div className="min-h-screen bg-paper-100 lg:grid lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)]">
                <section
                    aria-labelledby="login-heading"
                    className="flex flex-col gap-10 bg-ink-950 px-6 py-10 text-paper-50 sm:px-10 lg:justify-between lg:px-14 lg:py-12"
                >
                    <div>
                        <div className="flex items-center gap-3">
                            <span
                                className="flex h-10 w-10 items-center justify-center rounded-md bg-ember-500 text-sm font-semibold text-ink-950"
                                aria-hidden="true"
                            >
                                IT
                            </span>
                            <span className="text-lg font-semibold">{appName}</span>
                        </div>

                        <div className="mt-12 max-w-xl">
                            <p className="text-sm font-medium text-ember-300">
                                Sistem inventaris internal
                            </p>
                            <h1
                                id="login-heading"
                                className="mt-3 text-3xl leading-tight font-semibold sm:text-4xl lg:text-[2.75rem]"
                            >
                                Inventaris aset IT yang tertib dan mudah ditelusuri.
                            </h1>
                            <p className="mt-4 max-w-lg text-base leading-relaxed text-paper-300">
                                Satu tempat untuk item, mutasi, maintenance, dan report
                                operasional tim IT.
                            </p>
                        </div>

                        <ul className="mt-8 grid max-w-xl gap-3 text-sm text-paper-200 sm:grid-cols-2">
                            {[
                                'Registri item dan item group',
                                'Mutasi dan pengembalian aset',
                                'Jadwal serta realisasi maintenance',
                                'Report dan export XLSX',
                            ].map((capability) => (
                                <li key={capability} className="flex items-start gap-2.5">
                                    <span
                                        className="mt-2 h-1.5 w-1.5 shrink-0 rounded-sm bg-ember-400"
                                        aria-hidden="true"
                                    />
                                    {capability}
                                </li>
                            ))}
                        </ul>
                    </div>

                    <p className="text-xs text-paper-300">
                        Akses sesuai peran: Admin IT, Teknisi, dan Viewer.
                    </p>
                </section>

                <main className="flex items-center justify-center bg-white px-5 py-10 sm:px-8 lg:px-12">
                    <div className="w-full max-w-sm">
                        <h2 className="text-2xl font-semibold text-ink-950">
                            Masuk ke aplikasi
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-ink-600">
                            Gunakan username atau email dan password akun Anda.
                        </p>

                        {form.errors.identifier && (
                            <Alert tone="danger" className="mt-6">
                                {form.errors.identifier}
                            </Alert>
                        )}

                        <form onSubmit={submit} className="mt-6 space-y-4">
                            <Field label="Username atau Email" required>
                                <input
                                    type="text"
                                    className={inputClass}
                                    value={form.data.identifier}
                                    onChange={(event) =>
                                        form.setData('identifier', event.target.value)
                                    }
                                    placeholder="admin atau admin@itam.test"
                                    autoComplete="username"
                                    autoFocus
                                    required
                                />
                            </Field>
                            <Field label="Password" required error={form.errors.password}>
                                <input
                                    type="password"
                                    className={inputClass}
                                    value={form.data.password}
                                    onChange={(event) =>
                                        form.setData('password', event.target.value)
                                    }
                                    placeholder="Masukkan password"
                                    autoComplete="current-password"
                                    required
                                />
                            </Field>
                            <Button
                                type="submit"
                                className="w-full"
                                disabled={form.processing}
                            >
                                {form.processing ? 'Memproses...' : 'Login'}
                            </Button>
                        </form>

                        <p className="mt-6 text-xs leading-relaxed text-ink-600">
                            Akun dikunci sementara setelah 5 kali percobaan gagal. Sesi
                            berakhir setelah 30 menit tidak aktif.
                        </p>
                    </div>
                </main>
            </div>
        </>
    );
}

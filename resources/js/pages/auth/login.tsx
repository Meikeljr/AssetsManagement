import { Head, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { store as loginStore } from '@/routes/login';
import { Button, Field, inputClass } from '@/components/ui';

export default function Login() {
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
            <div className="flex min-h-screen bg-slate-100">
                <div className="hidden w-1/2 flex-col justify-between bg-gradient-to-br from-slate-900 via-slate-800 to-blue-900 p-12 text-white lg:flex">
                    <div>
                        <div className="mb-10 flex items-center gap-3">
                            <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600 font-bold">IT</span>
                            <span className="text-xl font-semibold">IT Assets Management</span>
                        </div>
                        <h1 className="max-w-md text-4xl leading-tight font-bold">
                            Kelola aset IT, riwayat pemakaian, dan maintenance dalam satu tempat.
                        </h1>
                        <p className="mt-4 max-w-md text-slate-300">
                            Pantau stok item group secara otomatis, catat serah terima dan perpindahan aset, serta jadwalkan maintenance berkala.
                        </p>
                    </div>
                    <div className="grid grid-cols-3 gap-4 text-sm text-slate-300">
                        <div className="rounded-lg bg-white/5 p-4">
                            <p className="text-2xl font-bold text-white">1</p>
                            <p>Kode aset unik</p>
                        </div>
                        <div className="rounded-lg bg-white/5 p-4">
                            <p className="text-2xl font-bold text-white">100%</p>
                            <p>Riwayat mutasi tercatat</p>
                        </div>
                        <div className="rounded-lg bg-white/5 p-4">
                            <p className="text-2xl font-bold text-white">4x</p>
                            <p>Maintenance per tahun</p>
                        </div>
                    </div>
                </div>

                <div className="flex flex-1 items-center justify-center p-6">
                    <div className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 shadow-lg">
                        <div className="mb-6 lg:hidden">
                            <div className="flex items-center gap-2">
                                <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-sm font-bold text-white">IT</span>
                                <span className="font-semibold text-slate-800">IT Assets Management</span>
                            </div>
                        </div>
                        <h2 className="text-2xl font-bold text-slate-800">Masuk ke Aplikasi</h2>
                        <p className="mt-1 mb-6 text-sm text-slate-500">Gunakan username atau email dan password akun Anda.</p>

                        {form.errors.identifier && (
                            <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                                {form.errors.identifier}
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <Field label="Username atau Email" required error={form.errors.identifier}>
                                <input
                                    type="text"
                                    className={inputClass}
                                    value={form.data.identifier}
                                    onChange={(event) => form.setData('identifier', event.target.value)}
                                    placeholder="contoh: admin atau admin@itam.test"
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
                                    onChange={(event) => form.setData('password', event.target.value)}
                                    placeholder="Masukkan password"
                                    autoComplete="current-password"
                                    required
                                />
                            </Field>
                            <Button type="submit" className="w-full py-2.5" disabled={form.processing}>
                                {form.processing ? 'Memproses...' : 'Login'}
                            </Button>
                        </form>

                        <p className="mt-6 text-center text-xs text-slate-400">
                            Akun akan dikunci sementara setelah 5 kali percobaan gagal. Sesi berakhir setelah 30 menit tidak aktif.
                        </p>
                    </div>
                </div>
            </div>
        </>
    );
}

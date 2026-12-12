import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/native-select';
import { t } from '@/lib/i18n';

type Method = { id: number; code: string; name_en: string; name_bn: string; type: string; requires_trx_id: boolean; fee_percent: number; is_active: boolean; is_system: boolean; branches: { id: number }[] };

export default function PaymentMethodsIndex({ methods, branches, accounts }: { methods: Method[]; branches: {id:number;name:string}[]; accounts:any[] }) {
    const [editing, setEditing] = useState<Method | null>(null);
    const [dialogOpen, setDialogOpen] = useState(false);
    const form = useForm<any>({ code: '', name_en: '', name_bn: '', type: 'cash', fee_percent: 0, customer_pays_fee: false, requires_trx_id: false, branch_ids: branches.map((b) => b.id), accounting_account_id: '' });

    function open(method?: Method) {
        if (method) {
            form.setData({ name_en: method.name_en, name_bn: method.name_bn, type: method.type, fee_percent: method.fee_percent, requires_trx_id: method.requires_trx_id, customer_pays_fee: false, branch_ids: method.branches.map((b) => b.id), accounting_account_id: '', is_active: method.is_active });
            setEditing(method);
            setDialogOpen(true);
        } else {
            form.reset();
            setEditing(null);
            setDialogOpen(true);
        }
    }

    function submit() {
        if (editing) router.post(`/payment-methods/${editing.id}`, { _method: 'put', ...form.data });
        else router.post('/payment-methods', form.data);
    }

    return (
        <>
            <Head title={t('Payment methods')} />
            <main className="space-y-6 p-4 md:p-8">
                <div className="flex items-center justify-between gap-3">
                    <PageHeader title={t('Payment methods')} description={t('Branch payment methods and linked accounts')} />
                    <Button onClick={() => open()}>{t('Add payment method')}</Button>
                </div>
                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {methods.map((method) => (
                        <Card key={method.id} className="rounded-2xl">
                            <CardHeader><CardTitle className="flex justify-between gap-3 text-base"><span>{method.name_en}</span><span className={method.is_active ? 'text-emerald-600' : 'text-muted-foreground'}>{method.is_active ? t('Active') : t('Inactive')}</span></CardTitle></CardHeader>
                            <CardContent className="space-y-2 text-sm">
                                <p>{method.type} · {method.requires_trx_id ? t('TrxID required') : t('No TrxID')}</p>
                                <p>{t('Fee')}: {method.fee_percent}%</p>
                                <Button variant="outline" onClick={() => open(method)}>{t('Edit')}</Button>
                            </CardContent>
                        </Card>
                    ))}
                </section>
            </main>
            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent className="max-w-lg rounded-2xl">
                    <DialogTitle>{editing ? t('Edit payment method') : t('Add payment method')}</DialogTitle>
                    <div className="grid gap-3">
                        {!editing && <Input placeholder={t('Code')} value={form.data.code} onChange={(e) => form.setData('code', e.target.value)} />}
                        <Input placeholder={t('Name (English)')} value={form.data.name_en} onChange={(e) => form.setData('name_en', e.target.value)} />
                        <Input placeholder={t('Name (Bangla)')} value={form.data.name_bn} onChange={(e) => form.setData('name_bn', e.target.value)} />
                        <NativeSelect value={form.data.type} onChange={(e) => form.setData('type', e.target.value)}>
                            {['cash','card','mobile_wallet','bank','credit'].map((type) => <option key={type} value={type}>{type}</option>)}
                        </NativeSelect>
                        <NativeSelect value={String(form.data.accounting_account_id)} onChange={(e) => form.setData('accounting_account_id', e.target.value ? Number(e.target.value) : '')}>
                            <option value="">—</option>
                            {accounts.map((account) => <option key={account.id} value={account.id}>{account.code} · {account.name}</option>)}
                        </NativeSelect>
                        <label className="flex items-center gap-2"><input type="checkbox" checked={!!form.data.requires_trx_id} onChange={(e) => form.setData('requires_trx_id', e.target.checked)} /> {t('Requires transaction ID')}</label>
                        <Button onClick={submit}>{editing ? t('Save changes') : t('Add')}</Button>
                    </div>
                </DialogContent>
            </Dialog>
        </>
    );
}

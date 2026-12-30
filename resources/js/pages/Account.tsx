import { useForm, usePage } from '@inertiajs/react';
import { Button, Errors, Layout, Panel, label, type Shared } from '../components/common';

export default function Account() {
    const { auth } = usePage<Shared>().props;
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });
    return <Layout title="Account settings"><div className="content-columns"><Panel title="Account details"><dl className="facts"><div><dt>Name</dt><dd>{auth.user?.name}</dd></div><div><dt>Email</dt><dd>{auth.user?.email}</dd></div><div><dt>Role</dt><dd>{label(auth.user?.role)}</dd></div>{auth.user?.branch && <div><dt>Branch</dt><dd>{auth.user.branch.name}</dd></div>}</dl></Panel><Panel title="Change password"><form className="form-stack panel-body" onSubmit={(event) => { event.preventDefault(); form.patch('/settings/password', { onSuccess: () => form.reset() }); }}><Errors errors={form.errors} />
        <label>Current password<input type="password" autoComplete="current-password" value={form.data.current_password} onChange={(event) => form.setData('current_password', event.target.value)} required /></label>
        <label>New password<input type="password" autoComplete="new-password" value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} minLength={12} required /></label>
        <label>Confirm new password<input type="password" autoComplete="new-password" value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} required /></label>
        <div><Button disabled={form.processing}>Change password</Button></div>
    </form></Panel></div></Layout>;
}

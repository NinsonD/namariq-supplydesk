import { Head, Link, useForm } from '@inertiajs/react';
import { Brand, Button, Errors } from '../components/common';
import '../../css/master-data.css';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    return <div className="reset-page">
        <Head title="Set password" />
        <main className="panel">
            <div className="panel-body form-stack">
                <Brand />
                <h1>Set your password</h1>
                <form className="form-stack" onSubmit={(event) => { event.preventDefault(); form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') }); }}>
                    <Errors errors={form.errors} />
                    <label>Email<input required type="email" autoComplete="username" value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} /></label>
                    <label>New password<input required type="password" autoComplete="new-password" minLength={12} maxLength={72} value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} /></label>
                    <label>Confirm password<input required type="password" autoComplete="new-password" minLength={12} maxLength={72} value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} /></label>
                    <div className="action-row"><Button type="submit" disabled={form.processing}>Set password</Button><Link className="text-link" href="/login">Back to sign in</Link></div>
                </form>
            </div>
        </main>
    </div>;
}

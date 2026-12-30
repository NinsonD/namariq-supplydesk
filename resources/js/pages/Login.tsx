import { Head, useForm, usePage } from '@inertiajs/react';
import { ArrowRight, ClipboardList, LockKeyhole, Package, Truck } from 'lucide-react';
import { Brand, Button, Errors, type Shared } from '../components/common';

export default function Login() {
    const { flash } = usePage<Shared>().props;
    const form = useForm({ email: '', password: '' });
    return <div className="login-shell"><Head title="Sign in" />
        <section className="login-story" aria-label="About SupplyDesk">
            <Brand />
            <div className="login-story-copy"><p>AL NAMARIQ GROUP · HUMAN RESOURCES</p><h1>Branch supplies,<br />from request to receipt.</h1><div>Request office materials and follow each delivery from Sharjah Head Office in one place.</div></div>
            <ol className="login-lanes"><li><ClipboardList size={22} /><span>Request</span></li><li><Package size={22} /><span>Prepare</span></li><li><Truck size={22} /><span>Dispatch</span></li></ol>
        </section>
        <main className="login-main"><form className="login-form" onSubmit={(event) => { event.preventDefault(); form.post('/login', { onFinish: () => form.reset('password') }); }}>
            <div className="login-mobile-brand"><Brand /></div><div className="login-icon"><LockKeyhole size={22} /></div><h2>Sign in</h2><p>Use your assigned branch or staff account.</p>
            {flash?.error && <div className="alert alert-error" role="alert">{flash.error}</div>}<Errors errors={form.errors} />
            <label>Email address<input type="email" autoComplete="username" value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} required /></label>
            <label>Password<input type="password" autoComplete="current-password" value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} required /></label>
            <Button disabled={form.processing}>{form.processing ? 'Signing in…' : 'Sign in'} <ArrowRight size={17} /></Button>
            <small>Need access? Contact your SupplyDesk administrator.</small>
        </form></main>
    </div>;
}

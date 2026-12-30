import { useForm } from '@inertiajs/react';
import { Button, Empty, Errors, label, Layout, Panel } from '../../components/common';
import '../../../css/master-data.css';

type Staff = { id: number; name: string; email: string; role: string };

export default function SystemSettings({ staff, recipient_ids }: { staff: Staff[]; recipient_ids: number[] }) {
    const form = useForm({ recipient_ids: recipient_ids.filter((id) => staff.some((person) => person.id === id)) });

    return <Layout title="System settings">
        <Panel title="HR notification recipients">
            <form className="panel-body form-stack" onSubmit={(event) => { event.preventDefault(); form.patch('/admin/settings', { preserveScroll: true }); }}>
                <p>Choose staff to receive request and delivery updates sent to HR. Leave all accounts unchecked to notify every active staff account.</p>
                <Errors errors={form.errors} />
                {staff.length ? <div className="settings-checklist">{staff.map((person) => <label key={person.id}>
                    <input type="checkbox" checked={form.data.recipient_ids.includes(person.id)} onChange={(event) => form.setData('recipient_ids', event.target.checked ? [...form.data.recipient_ids, person.id] : form.data.recipient_ids.filter((id) => id !== person.id))} />
                    <span><strong>{person.name}</strong><small>{person.email} · {label(person.role)}</small></span>
                </label>)}</div> : <Empty title="No active staff accounts" />}
                <div className="action-row"><Button type="submit" disabled={form.processing}>Save recipients</Button></div>
            </form>
        </Panel>
    </Layout>;
}

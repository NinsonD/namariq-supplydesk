import { Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Button, ExportLink, label, Layout, Pagination, Panel, RequestTable, type Option, type Paginator, type RequestRow } from '../../components/common';

type Filter = { search?: string; status?: string; priority?: string; branch_id?: string; from?: string; to?: string; sort?: string };
const sections = { approvals: 'Pending approvals', preparing: 'Preparing materials', dispatches: 'Dispatches', 'delivery-issues': 'Delivery issues', completed: 'Completed requests' };
type Props = { requests: Paginator<RequestRow>; filters: Filter; statuses: string[]; priorities: string[]; branches?: Option[]; base: string; section?: keyof typeof sections | null };

export default function Index({ requests, filters, statuses, priorities, branches, base, section }: Props) {
    const admin = base.startsWith('/admin');
    const [fields, setFields] = useState({ search: '', status: '', priority: '', branch_id: '', from: '', to: '', sort: '', ...filters });
    const set = (key: keyof Filter, value: string) => setFields((previous) => ({ ...previous, [key]: value }));
    const url = section ? `/admin/${section}` : base;
    const title = section ? sections[section] : admin ? 'All requests' : 'My requests';
    const exportParams = new URLSearchParams({ ...Object.fromEntries(Object.entries(filters).filter(([, value]) => Boolean(value))), format: 'xlsx' });
    return <Layout title={title} subtitle={admin ? 'Review and track material requests across branches.' : 'Track requests, approvals and deliveries for your branch.'} action={admin ? <div className="action-row"><ExportLink href={`${section ? `/admin/${section}` : base}?${exportParams}`}>Export Excel</ExportLink></div> : <Link className="button" href="/requests/create"><Plus size={17} /> New request</Link>}>
        <Panel><form className="toolbar" onSubmit={(event) => { event.preventDefault(); router.get(url, Object.fromEntries(Object.entries(fields).filter(([, value]) => value !== '')), { preserveScroll: true }); }}>
            <label>Search<input type="search" value={fields.search} onChange={(event) => set('search', event.target.value)} placeholder={admin ? 'Reference or employee' : 'Request reference'} /></label>
            {statuses.length > 1 && <label>Status<select value={fields.status} onChange={(event) => set('status', event.target.value)}><option value="">All statuses</option>{statuses.map((value) => <option key={value} value={value}>{label(value)}</option>)}</select></label>}
            <label>Priority<select value={fields.priority} onChange={(event) => set('priority', event.target.value)}><option value="">All priorities</option>{priorities.map((value) => <option key={value} value={value}>{label(value)}</option>)}</select></label>
            {admin && branches && <label>Branch<select value={fields.branch_id} onChange={(event) => set('branch_id', event.target.value)}><option value="">All branches</option>{branches.map((branch) => <option key={branch.id} value={branch.id}>{branch.name}</option>)}</select></label>}
            <label>From<input type="date" value={fields.from} onChange={(event) => set('from', event.target.value)} /></label>
            <label>To<input type="date" value={fields.to} min={fields.from || undefined} onChange={(event) => set('to', event.target.value)} /></label>
            {admin && <label>Sort<select value={fields.sort} onChange={(event) => set('sort', event.target.value)}><option value="">Newest first</option><option value="oldest">Oldest first</option><option value="updated">Recently updated</option><option value="reference">Request reference</option></select></label>}
            <div className="action-row"><Button><Search size={15} /> Apply</Button><Link className="text-link" href={url}>Clear</Link></div>
        </form><RequestTable requests={requests.data} base={base} admin={admin} /><Pagination page={requests} /></Panel>
    </Layout>;
}

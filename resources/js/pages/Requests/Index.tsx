import '../../../css/requests.css';
import { Link, router, usePage } from '@inertiajs/react';
import { Plus, Search, SlidersHorizontal } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button, Errors, ExportLink, label, Layout, Pagination, Panel, RequestTable, type Option, type Paginator, type RequestRow, type Shared } from '../../components/common';

type Filter = { search?: string; status?: string; priority?: string; branch_id?: string; from?: string; to?: string; sort?: string };
const sections = { approvals: 'Pending approvals', preparing: 'Preparing materials', dispatches: 'Dispatches', 'delivery-issues': 'Delivery issues', completed: 'Completed requests' };
type Props = { requests: Paginator<RequestRow>; filters: Filter; statuses: string[]; priorities: string[]; branches?: Option[]; base: string; section?: keyof typeof sections | null };

export default function Index({ requests, filters, statuses, priorities, branches, base, section }: Props) {
    const admin = base.startsWith('/admin');
    const { errors } = usePage<Shared>().props;
    const [fields, setFields] = useState({
        search: filters.search ?? '',
        status: filters.status ?? '',
        priority: filters.priority ?? '',
        branch_id: filters.branch_id ?? '',
        from: filters.from ?? '',
        to: filters.to ?? '',
        sort: filters.sort ?? '',
    });
    const [filtering, setFiltering] = useState(false);
    const set = (key: keyof Filter, value: string) => setFields((previous) => ({ ...previous, [key]: value }));
    const url = section ? `/admin/${section}` : base;
    const title = section ? sections[section] : admin ? 'All requests' : 'My requests';
    const exportParams = new URLSearchParams({ ...Object.fromEntries(Object.entries(filters).filter(([, value]) => Boolean(value))), format: 'xlsx' });
    const extraFilters = [filters.priority, filters.from, filters.to, filters.sort].filter(Boolean).length;
    const hasFilters = Object.values(filters).some(Boolean);

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(url, Object.fromEntries(Object.entries(fields).filter(([, value]) => value !== '')), {
            preserveScroll: true,
            onStart: () => setFiltering(true),
            onFinish: () => setFiltering(false),
        });
    };

    return (
        <Layout title={title} action={admin
            ? <ExportLink href={`${url}?${exportParams}`}>Export Excel</ExportLink>
            : <Link className="button" href="/requests/create"><Plus size={17} /> New request</Link>
        }>
            <Errors errors={errors} />
            <Panel>
                <form className="request-list-filters" aria-label="Request filters" onSubmit={applyFilters}>
                    <div className="request-filter-row">
                        <label>Search
                            <input type="search" value={fields.search} onChange={(event) => set('search', event.target.value)} placeholder={admin ? 'Reference, employee or branch' : 'Request reference'} />
                        </label>
                        {statuses.length > 1 && <label>Status<select value={fields.status} onChange={(event) => set('status', event.target.value)}><option value="">All statuses</option>{statuses.map((value) => <option key={value} value={value}>{label(value)}</option>)}</select></label>}
                        {admin && branches && <label>Branch<select value={fields.branch_id} onChange={(event) => set('branch_id', event.target.value)}><option value="">All branches</option>{branches.map((branch) => <option key={branch.id} value={branch.id}>{branch.name}</option>)}</select></label>}
                        <div className="action-row">
                            <Button disabled={filtering}><Search size={15} /> Apply</Button>
                            {hasFilters && <Link className="text-link" href={url}>Clear filters</Link>}
                        </div>
                    </div>
                    <details className="request-more-filters">
                        <summary><SlidersHorizontal size={15} /> More filters{extraFilters > 0 && ` (${extraFilters} active)`}</summary>
                        <div className="form-grid">
                            <label>Priority<select value={fields.priority} onChange={(event) => set('priority', event.target.value)}><option value="">All priorities</option>{priorities.map((value) => <option key={value} value={value}>{label(value)}</option>)}</select></label>
                            <label>From<input type="date" value={fields.from} onChange={(event) => set('from', event.target.value)} /></label>
                            <label>To<input type="date" value={fields.to} min={fields.from || undefined} onChange={(event) => set('to', event.target.value)} /></label>
                            {admin && <label>Sort<select value={fields.sort} onChange={(event) => set('sort', event.target.value)}><option value="">Newest first</option><option value="oldest">Oldest first</option><option value="updated">Recently updated</option><option value="reference">Request reference</option></select></label>}
                        </div>
                    </details>
                </form>
                <RequestTable requests={requests.data} base={base} admin={admin} />
                {requests.last_page > 1 ? <Pagination page={requests} /> : requests.total > 0 &&
                    <div className="pagination"><span>{requests.total} {requests.total === 1 ? 'request' : 'requests'}</span></div>}
            </Panel>
        </Layout>
    );
}

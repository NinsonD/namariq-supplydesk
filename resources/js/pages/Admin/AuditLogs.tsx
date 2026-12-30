import { Link, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Button, date, Empty, Layout, Pagination, Panel, type Paginator } from '../../components/common';
import '../../../css/master-data.css';

type Entry = {
    id: number; action: string; entity_type: string; entity_id: number; user?: { name: string } | null;
    before_values: unknown; after_values: unknown; ip_address?: string | null; created_at: string;
};

export default function AuditLogs({ records, filters }: { records: Paginator<Entry>; filters: { search: string } }) {
    const [search, setSearch] = useState(filters.search);

    return <Layout title="Audit logs">
        <Panel>
            <form className="toolbar" onSubmit={(event) => { event.preventDefault(); router.get('/admin/audit-logs', search.trim() ? { search: search.trim() } : {}, { preserveState: true }); }}>
                <label className="sr-only" htmlFor="audit-search">Action, entity, or actor</label>
                <input id="audit-search" value={search} maxLength={100} placeholder="Search action, entity, or actor" onChange={(event) => setSearch(event.target.value)} />
                <Button type="submit" secondary><Search size={16} /> Search</Button>
                {filters.search && <Link className="text-link" href="/admin/audit-logs">Clear search</Link>}
            </form>
            {!records.data.length ? <Empty title="No audit events found" /> : <div className="table-wrap"><table>
                <thead><tr><th>Date and time</th><th>Action</th><th>Actor</th><th>Entity</th><th>Details</th></tr></thead>
                <tbody>{records.data.map((entry) => <tr key={entry.id}>
                    <td className="no-wrap">{date(entry.created_at, true)}</td><td>{entry.action}</td><td>{entry.user?.name ?? 'System'}</td><td>{entry.entity_type} #{entry.entity_id}</td>
                    <td><details className="audit-details"><summary>View details</summary><p>IP address: {entry.ip_address ?? '—'}</p><strong>Before</strong><pre>{JSON.stringify(entry.before_values, null, 2)}</pre><strong>After</strong><pre>{JSON.stringify(entry.after_values, null, 2)}</pre></details></td>
                </tr>)}</tbody>
            </table></div>}
            <Pagination page={records} />
        </Panel>
    </Layout>;
}

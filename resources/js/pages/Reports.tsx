import { Link, router, usePage } from '@inertiajs/react';
import { Printer, Search } from 'lucide-react';
import { useState } from 'react';
import { Button, Empty, Errors, ExportLink, label, Layout, Panel, type Option, type Shared } from '../components/common';

type Filters = { report: string; start_date?: string | null; end_date?: string | null; branch_id?: string | number | null; category_id?: string | number | null; material_id?: string | number | null; status?: string | null; priority?: string | null };
type Props = { filters: Filters; reportTypes: Record<string, string>; columns: string[]; rows: (string | number | null)[][]; branches: Option[]; categories: Option[]; materials: Option[]; truncated: boolean };
const statuses = ['PENDING', 'APPROVED', 'PARTIALLY_APPROVED', 'PREPARING', 'PARTIALLY_DISPATCHED', 'DISPATCHED', 'DELIVERY_ISSUE', 'COMPLETED', 'REJECTED', 'CANCELLED'];
const priorities = ['NORMAL', 'HIGH', 'URGENT'];

export default function Reports({ filters, reportTypes, columns, rows, branches, categories, materials, truncated }: Props) {
    const [data, setData] = useState(filters);
    const { errors } = usePage<Shared>().props;
    const set = (key: keyof Filters, value: string) => setData((previous) => ({ ...previous, [key]: value }));
    const query = (values: Filters) => Object.fromEntries(Object.entries(values).filter(([, value]) => value !== '' && value != null).map(([key, value]) => [key, String(value)]));
    const exportQuery = new URLSearchParams(query(filters));
    return <Layout title="Reports and analytics" subtitle="Review request and delivery records. Filters apply to the results and exports.">
        <Errors errors={errors} />
        <Panel><form className="toolbar" onSubmit={(event) => { event.preventDefault(); router.get('/admin/reports', query(data)); }}>
            <label>Report<select value={data.report} onChange={(event) => set('report', event.target.value)}>{Object.entries(reportTypes).map(([key, name]) => <option value={key} key={key}>{name}</option>)}</select></label>
            <label>From<input type="date" value={data.start_date ?? ''} onChange={(event) => set('start_date', event.target.value)} /></label><label>To<input type="date" value={data.end_date ?? ''} min={data.start_date ?? undefined} onChange={(event) => set('end_date', event.target.value)} /></label>
            <OptionField title="Branch" value={data.branch_id} entries={branches} change={(value) => set('branch_id', value)} />
            <OptionField title="Category" value={data.category_id} entries={categories} change={(value) => set('category_id', value)} />
            <OptionField title="Material" value={data.material_id} entries={materials} change={(value) => set('material_id', value)} />
            <label>Status<select value={data.status ?? ''} onChange={(event) => set('status', event.target.value)}><option value="">All statuses</option>{statuses.map((status) => <option value={status} key={status}>{label(status)}</option>)}</select></label>
            <label>Priority<select value={data.priority ?? ''} onChange={(event) => set('priority', event.target.value)}><option value="">All priorities</option>{priorities.map((priority) => <option value={priority} key={priority}>{label(priority)}</option>)}</select></label>
            <div className="action-row"><Button><Search size={15} /> Apply</Button><Link className="text-link" href="/admin/reports">Clear filters</Link></div>
        </form></Panel>
        <Panel title={reportTypes[filters.report]} action={<div className="action-row export-actions"><ExportLink href={`/admin/reports?${exportQuery}&format=xlsx`}>Excel</ExportLink><ExportLink href={`/admin/reports?${exportQuery}&format=pdf`}>PDF</ExportLink><Button secondary onClick={() => window.print()}><Printer size={15} /> Print</Button></div>}>
            {truncated && <div className="panel-body" role="status">This preview shows the first {rows.length.toLocaleString()} rows. Narrow the filters to review the full result on screen.</div>}
            {rows.length ? <div className="table-wrap"><table><thead><tr>{columns.map((column) => <th key={column}>{column}</th>)}</tr></thead><tbody>{rows.map((row, index) => <tr key={index}>{row.map((value, column) => <td key={column}>{value ?? '—'}</td>)}</tr>)}</tbody></table></div> : <Empty title="No results for these filters" />}
        </Panel>
    </Layout>;
}

function OptionField({ title, value, entries, change }: { title: string; value?: string | number | null; entries: Option[]; change: (value: string) => void }) {
    return <label>{title}<select value={value ?? ''} onChange={(event) => change(event.target.value)}><option value="">All</option>{entries.map((entry) => <option value={entry.id} key={entry.id}>{entry.name}</option>)}</select></label>;
}

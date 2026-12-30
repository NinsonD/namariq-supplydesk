import { Link, router, useForm } from '@inertiajs/react';
import { KeyRound, Pencil, Plus, Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button, Empty, Errors, label, Layout, Pagination, Panel, type Option, type Paginator } from '../../components/common';

type Kind = 'branches' | 'categories' | 'materials' | 'users';
type Record = {
    id: number; code?: string; name: string; legal_entity?: string | null; email?: string | null;
    contact_person?: string | null; contact_number?: string | null; delivery_address?: string | null;
    description?: string | null; display_order?: number; category_id?: number; category?: Option;
    unit?: string; max_quantity?: number | null; image_url?: string | null; is_active?: boolean;
    branch_id?: number | null; branch?: Option | null; role?: string; active?: boolean; account?: Option | null;
};
type Props = {
    kind: Kind; records: Paginator<Record>; filters: { search?: string }; canManage: boolean;
    categories?: Option[]; branches?: (Option & { code: string })[]; units?: string[]; roles?: string[];
};
const titles: { [K in Kind]: string } = { branches: 'Branches', categories: 'Categories', materials: 'Materials', users: 'Users' };
const singular: { [K in Kind]: string } = { branches: 'branch', categories: 'category', materials: 'material', users: 'user' };

function Editor({ kind, record, categories, branches, units, roles, close }: Omit<Props, 'records' | 'filters' | 'canManage'> & { record?: Record; close: () => void }) {
    const endpoint = '/admin/' + kind;
    const form = useForm({
        name: record?.name ?? '', code: record?.code ?? '', legal_entity: record?.legal_entity ?? '',
        email: record?.email ?? '', contact_person: record?.contact_person ?? '',
        contact_number: record?.contact_number ?? '', delivery_address: record?.delivery_address ?? '',
        description: record?.description ?? '', display_order: record?.display_order ?? 0,
        category_id: record?.category_id?.toString() ?? '', unit: record?.unit ?? '',
        max_quantity: record?.max_quantity?.toString() ?? '', image: null as File | null,
        is_active: record?.is_active ?? true, active: record?.active ?? true,
        branch_id: record?.branch_id?.toString() ?? '', role: record?.role ?? 'BRANCH_USER',
    });
    const details = kind === 'materials' || kind === 'categories';
    const set = form.setData;

    const save = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: close };
        form.transform((data) => ({
            ...data,
            branch_id: kind === 'users' && data.role === 'BRANCH_USER' ? data.branch_id : null,
            ...(record && data.image ? { _method: 'PATCH' } : {}),
        }));
        if (!record || form.data.image) {
            form.post(record ? endpoint + '/' + record.id : endpoint, options);
        } else {
            form.patch(endpoint + '/' + record.id, options);
        }
    };

    return <Panel title={(record ? 'Edit ' : 'Add ') + singular[kind]}>
        <form className="panel-body form-stack" onSubmit={save}>
            <Errors errors={form.errors} />
            <div className="form-grid">
                <label>Name<input required value={form.data.name} maxLength={255} onChange={(event) => set('name', event.target.value)} /></label>
                {(kind === 'branches' || kind === 'materials') && <label>Code<input required value={form.data.code} maxLength={24} pattern="[A-Za-z0-9_\-]+" onChange={(event) => set('code', event.target.value)} /></label>}
                {kind === 'branches' && <>
                    <label>Legal entity<input value={form.data.legal_entity} maxLength={255} onChange={(event) => set('legal_entity', event.target.value)} /></label>
                    <label>Contact person<input value={form.data.contact_person} maxLength={255} onChange={(event) => set('contact_person', event.target.value)} /></label>
                    <label>Contact number<input type="tel" value={form.data.contact_number} maxLength={40} onChange={(event) => set('contact_number', event.target.value)} /></label>
                </>}
                {(kind === 'branches' || kind === 'users') && <label>Email<input required={kind === 'users'} type="email" value={form.data.email} maxLength={255} onChange={(event) => set('email', event.target.value)} /></label>}
                {kind === 'users' && <>
                    <label>Role<select value={form.data.role} onChange={(event) => set('role', event.target.value)}>{roles?.map((role) => <option key={role} value={role}>{label(role)}</option>)}</select></label>
                    {form.data.role === 'BRANCH_USER' && <label>Branch<select required value={form.data.branch_id} onChange={(event) => set('branch_id', event.target.value)}><option value="">Select branch</option>{branches?.map((branch) => <option key={branch.id} value={branch.id}>{branch.name} ({branch.code})</option>)}</select></label>}
                </>}
                {kind === 'materials' && <>
                    <label>Category<select required value={form.data.category_id} onChange={(event) => set('category_id', event.target.value)}><option value="">Select category</option>{categories?.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}</select></label>
                    <label>Unit<select required value={form.data.unit} onChange={(event) => set('unit', event.target.value)}><option value="">Select unit</option>{units?.map((unit) => <option key={unit}>{unit}</option>)}</select></label>
                    <label>Maximum quantity per request<input type="number" min={1} max={1000000} value={form.data.max_quantity} onChange={(event) => set('max_quantity', event.target.value)} /></label>
                    <label>Material image<input type="file" accept=".png,.jpg,.jpeg,.webp" onChange={(event) => set('image', event.target.files?.[0] ?? null)} />{record?.image_url && <small>An image is currently set. Upload a new image to replace it.</small>}</label>
                </>}
                {details && <label>Display order<input required type="number" min={0} max={1000000} value={form.data.display_order} onChange={(event) => set('display_order', event.target.valueAsNumber)} /></label>}
                <label>Status<select value={String(kind === 'users' ? form.data.active : form.data.is_active)} onChange={(event) => set(kind === 'users' ? 'active' : 'is_active', event.target.value === 'true')}><option value="true">Active</option><option value="false">Inactive</option></select></label>
            </div>
            {kind === 'branches' && <label>Delivery address<textarea value={form.data.delivery_address} maxLength={3000} onChange={(event) => set('delivery_address', event.target.value)} /></label>}
            {details && <label>Description<textarea value={form.data.description} maxLength={3000} onChange={(event) => set('description', event.target.value)} /></label>}
            {kind === 'users' && !record && <p>Active users receive a link to set their own password.</p>}
            <div className="action-row"><Button type="submit" disabled={form.processing}>{record ? 'Save changes' : 'Create ' + singular[kind]}</Button><Button type="button" secondary onClick={close}>Cancel</Button></div>
        </form>
    </Panel>;
}

export default function Master({ kind, records, filters, canManage, ...options }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [editor, setEditor] = useState<Record | 'new' | null>(null);
    const [reset, setReset] = useState<Record | null>(null);
    const [sending, setSending] = useState(false);
    const endpoint = '/admin/' + kind;

    function sendReset() {
        if (!reset) return;
        router.post(endpoint + '/' + reset.id + '/reset', {}, {
            preserveScroll: true,
            onStart: () => setSending(true),
            onSuccess: () => setReset(null),
            onFinish: () => setSending(false),
        });
    }

    return <Layout title={titles[kind]} action={canManage && <Button type="button" onClick={() => setEditor('new')}><Plus size={16} /> Add {singular[kind]}</Button>}>
        {editor && <Editor key={editor === 'new' ? 'new' : editor.id} kind={kind} record={editor === 'new' ? undefined : editor} close={() => setEditor(null)} {...options} />}
        {reset && <Panel title="Send password reset link"><div className="panel-body form-stack"><p>Send a new reset link to {reset.email}? This invalidates any previously issued reset link for this account.</p><div className="action-row"><Button disabled={sending} onClick={sendReset}>Send link</Button><Button secondary onClick={() => setReset(null)}>Cancel</Button></div></div></Panel>}
        <Panel>
            <form className="toolbar" onSubmit={(event) => { event.preventDefault(); router.get(endpoint, search.trim() ? { search: search.trim() } : {}, { preserveState: true }); }}>
                <label className="sr-only" htmlFor="master-search">Search {titles[kind].toLowerCase()}</label>
                <input id="master-search" placeholder={'Search ' + titles[kind].toLowerCase()} value={search} maxLength={100} onChange={(event) => setSearch(event.target.value)} />
                <Button type="submit" secondary><Search size={16} /> Search</Button>
                {filters.search && <Link className="text-link" href={endpoint}>Clear search</Link>}
            </form>
            {!records.data.length ? <Empty title={'No ' + titles[kind].toLowerCase() + ' found'} /> : <div className="table-wrap"><table>
                <thead><tr><th>Name</th>{kind !== 'categories' && <th>{kind === 'users' ? 'Email' : 'Code'}</th>}{kind !== 'categories' && <th>{kind === 'materials' ? 'Category' : kind === 'users' ? 'Role' : 'Legal entity'}</th>}{kind !== 'categories' && <th>{kind === 'materials' ? 'Unit' : kind === 'users' ? 'Branch' : 'Shared account'}</th>}<th>Status</th>{kind === 'branches' && <th>Contact and delivery</th>}{canManage && <th>Actions</th>}</tr></thead>
                <tbody>{records.data.map((record) => <tr key={record.id}>
                    <td><strong>{record.name}</strong></td>
                    {kind !== 'categories' && <td>{(kind === 'users' ? record.email : record.code) ?? '—'}</td>}
                    {kind !== 'categories' && <td>{(kind === 'materials' ? record.category?.name : kind === 'users' ? label(record.role) : record.legal_entity) ?? '—'}</td>}
                    {kind !== 'categories' && <td>{(kind === 'materials' ? record.unit : kind === 'users' ? record.branch?.name : record.account?.name) ?? '—'}</td>}
                    <td>{(kind === 'users' ? record.active : record.is_active) ? 'Active' : 'Inactive'}</td>
                    {kind === 'branches' && <td><details>
                        <summary>View details</summary>
                        <dl>
                            <dt>Contact person</dt><dd>{record.contact_person ?? '—'}</dd>
                            <dt>Email</dt><dd>{record.email ?? '—'}</dd>
                            <dt>Phone</dt><dd>{record.contact_number ?? '—'}</dd>
                            <dt>Delivery address</dt><dd>{record.delivery_address ?? '—'}</dd>
                        </dl>
                    </details></td>}
                    {canManage && <td><div className="action-row">
                        <Button secondary onClick={() => setEditor(record)} aria-label={'Edit ' + record.name}><Pencil size={15} /> Edit</Button>
                        {kind === 'users' && record.active && <Button secondary onClick={() => setReset(record)} aria-label={'Reset password for ' + record.name}><KeyRound size={15} /> Reset</Button>}
                    </div></td>}
                </tr>)}</tbody>
            </table></div>}
            <Pagination page={records} />
        </Panel>
    </Layout>;
}

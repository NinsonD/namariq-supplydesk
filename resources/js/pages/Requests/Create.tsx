import '../../../css/requests.css';
import { Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button, Errors, label, Layout, Panel, type Option, type Shared } from '../../components/common';

type Material = Option & { code: string; category_id: number; description?: string; unit: string; max_quantity?: number | null };
type Line = { material_id: number | null; material_name: string; unit: string; quantity: number };
type Draft = { id: number; requested_by: string; priority: string; remarks?: string | null; items: (Omit<Line, 'quantity'> & { requested_quantity: number })[] };
type Props = { materials: Material[]; categories: Option[]; draft?: Draft; priorities: string[] };

export default function Create({ materials, categories, draft, priorities }: Props) {
    const { url, props: { auth } } = usePage<Shared>();
    const materialId = new URL(url, 'https://supplydesk.local').searchParams.get('material_id');
    const selected = draft ? undefined : materials.find((material) => String(material.id) === materialId);
    const [submissionKey] = useState(() => draft ? '' : crypto.randomUUID?.() ?? fallbackUuid());
    const initialItems: Line[] = draft?.items.map(({ requested_quantity, ...item }) => ({ ...item, quantity: requested_quantity }))
        ?? (selected ? [lineFor(selected)] : []);
    const form = useForm({
        requested_by: draft?.requested_by ?? '',
        priority: draft?.priority ?? priorities[0] ?? 'NORMAL',
        remarks: draft?.remarks ?? '',
        items: initialItems,
    });
    const [search, setSearch] = useState('');
    const [catalogueChoice, setCatalogueChoice] = useState('');
    const [message, setMessage] = useState('');
    const [validation, setValidation] = useState('');
    const [custom, setCustom] = useState({ material_name: '', unit: 'Piece' });
    const filtered = materials.filter((material) =>
        `${material.name} ${material.code} ${material.description ?? ''}`.toLowerCase().includes(search.trim().toLowerCase()),
    );
    const choice = filtered.find((material) => String(material.id) === catalogueChoice);
    const maxQuantity = (id: number | null) => materials.find((material) => material.id === id)?.max_quantity ?? 1000000;

    const add = (material: Material) => {
        const existing = form.data.items.find((item) => item.material_id === material.id);
        if (existing) {
            setMessage(`${material.name} is already listed. Change its quantity in the table.`);
            return;
        }
        if (!addLine(lineFor(material))) return;
        setSearch('');
        setCatalogueChoice('');
    };

    const addLine = (line: Line) => {
        if (form.data.items.length >= 100) {
            setValidation('A request can contain up to 100 material rows.');
            return false;
        }
        form.setData('items', [...form.data.items, line]);
        setValidation('');
        setMessage(`${line.material_name} added.`);
        return true;
    };

    const save = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const submit = (event.nativeEvent as SubmitEvent).submitter?.getAttribute('value') === 'submit';
        if (submit && !form.data.items.length) {
            setValidation('Add at least one material before submitting.');
            return;
        }
        setValidation('');
        form.transform((data) => ({
            ...data,
            ...(!draft && { submission_key: submissionKey }),
            submit,
            items: data.items.map(({ material_id, quantity, material_name, unit }) => material_id
                ? { material_id, quantity }
                : { material_name, unit, quantity }),
        }));
        const options = { preserveScroll: true };
        if (draft) form.put(`/requests/${draft.id}`, options);
        else form.post('/requests', options);
    };

    const updateQuantity = (index: number, quantity: number) => {
        form.setData('items', form.data.items.map((item, position) => position === index ? { ...item, quantity } : item));
    };

    return (
        <Layout title={draft ? 'Edit draft' : 'New request'} action={
            <Link className="button button-secondary" href={draft ? `/requests/${draft.id}` : '/requests'}>
                <ArrowLeft size={16} /> {draft ? 'Back to draft' : 'My requests'}
            </Link>
        }>
            <Errors errors={{ ...form.errors, materials: validation }} />
            <form id="material-request-form" className="request-stack" onSubmit={save}>
                <Panel title="Request details" action={auth.user?.branch && <span className="request-branch">{auth.user.branch.name}</span>}>
                    <div className="panel-body form-stack">
                        <div className="form-grid">
                            <label>Requested by
                                <input autoComplete="name" required maxLength={120} value={form.data.requested_by} onChange={(event) => form.setData('requested_by', event.target.value)} />
                            </label>
                            <label>Priority
                                <select value={form.data.priority} onChange={(event) => form.setData('priority', event.target.value)}>
                                    {priorities.map((priority) => <option key={priority} value={priority}>{label(priority)}</option>)}
                                </select>
                            </label>
                        </div>
                        <label>Remarks <small>Optional</small>
                            <textarea rows={2} maxLength={4000} value={form.data.remarks} onChange={(event) => form.setData('remarks', event.target.value)} />
                        </label>
                    </div>
                </Panel>
                <Panel title="Materials">
                    <div className="panel-body request-material-picker">
                        <label>Search materials
                            <input type="search" value={search} onChange={(event) => {
                                setSearch(event.target.value);
                                setCatalogueChoice('');
                            }} placeholder="Name or code" onKeyDown={(event) => {
                                if (event.key === 'Enter') {
                                    event.preventDefault();
                                    const material = choice ?? (filtered.length === 1 ? filtered[0] : undefined);
                                    if (material) add(material);
                                }
                            }} />
                        </label>
                        <label>Catalogue material
                            <select value={catalogueChoice} onChange={(event) => setCatalogueChoice(event.target.value)}>
                                <option value="">{filtered.length ? 'Select a material' : 'No matching materials'}</option>
                                {categories.map((category) => {
                                    const options = filtered.filter((material) => material.category_id === category.id);
                                    return options.length > 0 && <optgroup key={category.id} label={category.name}>
                                        {options.map((material) => <option value={material.id} key={material.id}>{material.name} ({material.code})</option>)}
                                    </optgroup>;
                                })}
                            </select>
                        </label>
                        <Button type="button" secondary disabled={!choice || form.processing} onClick={() => choice && add(choice)}>
                            <Plus size={16} /> Add material
                        </Button>
                    </div>
                    <p className="request-material-message" role="status">{message}</p>
                    {form.data.items.length ? (
                        <div className="table-wrap"><table className="request-items-table">
                            <thead><tr><th scope="col">Material</th><th scope="col">Unit</th><th scope="col">Quantity</th><th scope="col"><span className="sr-only">Actions</span></th></tr></thead>
                            <tbody>{form.data.items.map((item, index) => (
                                <tr key={item.material_id ?? `custom-${index}`}>
                                    <td><strong>{item.material_name}</strong>{!item.material_id && <small className="request-item-note">Custom</small>}</td>
                                    <td>{item.unit}</td>
                                    <td><input className="quantity" type="number" min={1} max={maxQuantity(item.material_id)} step={1} required aria-label={`Request quantity for ${item.material_name}`} value={item.quantity || ''} onChange={(event) => updateQuantity(index, event.target.valueAsNumber || 0)} /></td>
                                    <td><button className="icon-button" type="button" aria-label={`Remove ${item.material_name}`} onClick={() => {
                                        form.setData('items', form.data.items.filter((_, position) => position !== index));
                                        setMessage(`${item.material_name} removed.`);
                                    }}><Trash2 size={16} /></button></td>
                                </tr>
                            ))}</tbody>
                        </table></div>
                    ) : <p className="panel-body request-empty-items">No materials added yet.</p>}
                </Panel>
            </form>
            <details className="panel request-custom">
                <summary>Add a custom material</summary>
                <form className="panel-body request-material-picker" onSubmit={(event) => {
                    event.preventDefault();
                    const material_name = custom.material_name.trim();
                    const unit = custom.unit.trim();
                    if (!material_name || !unit) {
                        setValidation('Enter a material name and unit.');
                        return;
                    }
                    if (addLine({ material_id: null, material_name, unit, quantity: 1 })) {
                        setCustom({ material_name: '', unit: 'Piece' });
                        event.currentTarget.closest('details')?.removeAttribute('open');
                    }
                }}>
                    <label>Material name<input value={custom.material_name} onChange={(event) => setCustom({ ...custom, material_name: event.target.value })} required maxLength={160} /></label>
                    <label>Unit<input value={custom.unit} onChange={(event) => setCustom({ ...custom, unit: event.target.value })} required maxLength={60} /></label>
                    <Button secondary disabled={form.processing}>Add custom material</Button>
                </form>
            </details>
            <div className="request-form-actions action-row">
                <Button secondary form="material-request-form" type="submit" value="draft" disabled={form.processing}>Save draft</Button>
                <Button form="material-request-form" type="submit" value="submit" disabled={form.processing}>Submit request</Button>
            </div>
        </Layout>
    );
}

function lineFor(material: Material): Line {
    return { material_id: material.id, material_name: material.name, unit: material.unit, quantity: 1 };
}

function fallbackUuid() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

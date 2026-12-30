import { Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Package, Plus, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button, Empty, Errors, label, Layout, Panel, type Option } from '../../components/common';

type Material = Option & { code: string; category_id: number; description?: string; unit: string; image_url?: string | null; max_quantity?: number | null };
type Line = { material_id: number | null; material_name: string; unit: string; quantity: number };
type Draft = { id: number; requested_by: string; priority: string; remarks?: string | null; items: (Omit<Line, 'quantity'> & { requested_quantity: number })[] };
type Props = { materials: Material[]; categories: Option[]; draft?: Draft; priorities: string[] };

export default function Create({ materials, categories, draft, priorities }: Props) {
    const selected = !draft ? materials.find((material) => String(material.id) === new URLSearchParams(window.location.search).get('material_id')) : undefined;
    const form = useForm({
        requested_by: draft?.requested_by ?? '', priority: draft?.priority ?? priorities[0] ?? 'NORMAL', remarks: draft?.remarks ?? '',
        items: draft?.items.map((item) => ({ material_id: item.material_id, material_name: item.material_name, unit: item.unit, quantity: item.requested_quantity })) ?? (selected ? [{ material_id: selected.id, material_name: selected.name, unit: selected.unit, quantity: 1 }] : [] as Line[]),
        submission_key: crypto.randomUUID?.() ?? fallbackUuid(), submit: false,
    });
    const [search, setSearch] = useState('');
    const [category, setCategory] = useState('');
    const [quantities, setQuantities] = useState<Record<number, number>>({});
    const [cartMessage, setCartMessage] = useState(selected ? `${selected.name} added to the request.` : '');
    const [custom, setCustom] = useState({ material_name: '', unit: 'Piece', quantity: 1 });
    const dialog = useRef<HTMLDialogElement>(null);
    const filtered = materials.filter((material) => (!category || String(material.category_id) === category) && `${material.name} ${material.code} ${material.description ?? ''}`.toLowerCase().includes(search.trim().toLowerCase()));
    const add = (material: Material) => {
        const index = form.data.items.findIndex((item) => item.material_id === material.id);
        const quantity = quantities[material.id] ?? 1;
        if (!Number.isInteger(quantity) || quantity < 1 || (form.data.items[index]?.quantity ?? 0) + quantity > (material.max_quantity ?? 999999)) {
            setCartMessage(`Enter a valid quantity for ${material.name}${material.max_quantity ? ` (limit ${material.max_quantity} per request)` : ''}.`);
            return;
        }
        const next = { material_id: material.id, material_name: material.name, unit: material.unit, quantity: (form.data.items[index]?.quantity ?? 0) + quantity };
        form.setData('items', index === -1 ? [...form.data.items, next] : form.data.items.map((entry, itemIndex) => itemIndex === index ? next : entry));
        setCartMessage(`${material.name} added to the request.`);
    };
    const save = (submit: boolean) => {
        form.transform(({ submission_key, ...data }) => ({ ...data, ...(!draft && { submission_key }), submit, items: data.items.map((item) => item.material_id ? { material_id: item.material_id, quantity: item.quantity } : { material_name: item.material_name, unit: item.unit, quantity: item.quantity }) }));
        const options = { preserveScroll: true, onError: () => dialog.current?.close() };
        if (draft) form.put(`/requests/${draft.id}`, options);
        else form.post('/requests', options);
    };
    return <Layout title={draft ? 'Edit draft' : 'New request'} subtitle="Select materials and send your request to Sharjah Head Office." action={<Link className="button button-secondary" href={draft ? `/requests/${draft.id}` : '/requests'}><ArrowLeft size={16} /> Back to requests</Link>}>
        <Errors errors={form.errors} />
        <div className="content-columns request-builder"><Panel title="Material catalogue">
            <div className="toolbar"><label>Search materials<input type="search" value={search} onChange={(event) => setSearch(event.target.value)} placeholder="Name or material code" /></label><label>Category<select value={category} onChange={(event) => setCategory(event.target.value)}><option value="">All categories</option>{categories.map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select></label></div>
            {filtered.length ? <div className="card-grid">{filtered.map((material) => <article className="material-card" key={material.id}>{material.image_url ? <img className="material-image" src={material.image_url} alt="" /> : <div className="material-placeholder"><Package size={22} /></div>}<small>{material.code} · {material.unit}{material.max_quantity ? ` · Limit ${material.max_quantity}` : ''}</small><h3>{material.name}</h3>{material.description && <p>{material.description}</p>}<div className="action-row"><input className="quantity" type="number" min={1} max={material.max_quantity ?? undefined} aria-label={`Quantity for ${material.name}`} value={quantities[material.id] ?? 1} onChange={(event) => setQuantities({ ...quantities, [material.id]: event.target.valueAsNumber || 0 })} /><Button secondary onClick={() => add(material)}><Plus size={15} /> Add</Button></div></article>)}</div> : <Empty title="No matching materials">Try another search or category.</Empty>}
            <details className="flow-form"><summary>Request a custom material</summary><form className="form-grid" onSubmit={(event) => { event.preventDefault(); form.setData('items', [...form.data.items, { material_id: null, ...custom }]); setCartMessage(`${custom.material_name} added to the request.`); setCustom({ material_name: '', unit: 'Piece', quantity: 1 }); }}>
                <label>Material name<input value={custom.material_name} onChange={(event) => setCustom({ ...custom, material_name: event.target.value })} required maxLength={180} /></label><label>Unit<input value={custom.unit} onChange={(event) => setCustom({ ...custom, unit: event.target.value })} required maxLength={40} /></label><label>Quantity<input type="number" min={1} value={custom.quantity} onChange={(event) => setCustom({ ...custom, quantity: event.target.valueAsNumber || 0 })} required /></label><div><Button secondary>Add custom item</Button></div>
            </form></details>
        </Panel><Panel title={`Request cart (${form.data.items.length})`}>
            {cartMessage && <div className="panel-body" role="status">{cartMessage}</div>}
            {form.data.items.length ? <ul className="cart-list">{form.data.items.map((item, index) => <li key={`${item.material_id}-${index}`}><div><strong>{item.material_name}</strong><br /><small>{item.unit}</small></div><input className="quantity" type="number" min={1} max={materials.find((material) => material.id === item.material_id)?.max_quantity ?? undefined} aria-label={`Request quantity for ${item.material_name}`} value={item.quantity} onChange={(event) => form.setData('items', form.data.items.map((entry, itemIndex) => itemIndex === index ? { ...entry, quantity: event.target.valueAsNumber || 0 } : entry))} /><button type="button" className="icon-button" aria-label={`Remove ${item.material_name}`} onClick={() => form.setData('items', form.data.items.filter((_, itemIndex) => itemIndex !== index))}><Trash2 size={16} /></button></li>)}</ul> : <Empty title="No materials selected">Add a catalogue or custom item.</Empty>}
            <form className="panel-body form-stack" onSubmit={(event) => { event.preventDefault(); if (form.data.items.length && form.data.items.every((item) => Number.isInteger(item.quantity) && item.quantity > 0)) dialog.current?.showModal(); else setCartMessage('Add at least one material with a quantity of 1 or more.'); }}>
                <label>Requested by<input autoComplete="name" required value={form.data.requested_by} onChange={(event) => form.setData('requested_by', event.target.value)} maxLength={150} /><small>Enter your name; branch accounts are shared.</small></label>
                <label>Priority<select value={form.data.priority} onChange={(event) => form.setData('priority', event.target.value)}>{priorities.map((priority) => <option key={priority} value={priority}>{label(priority)}</option>)}</select></label>
                <label>Additional remarks<textarea value={form.data.remarks} onChange={(event) => form.setData('remarks', event.target.value)} maxLength={2000} /></label>
                <div className="action-row"><Button secondary type="button" disabled={form.processing} onClick={() => save(false)}>Save draft</Button><Button disabled={form.processing}>Review request</Button></div>
            </form>
        </Panel></div>
        <dialog ref={dialog} className="dialog"><div className="panel-heading"><h2>Review request</h2></div><div className="panel-body form-stack"><p>{form.data.requested_by} · {label(form.data.priority)} priority</p><ul className="ranking">{form.data.items.map((item, index) => <li key={index}><span>{item.material_name}</span><strong>{item.quantity} {item.unit}</strong></li>)}</ul>{form.data.remarks && <p>{form.data.remarks}</p>}<div className="action-row"><Button secondary type="button" onClick={() => dialog.current?.close()}>Back to request</Button><Button type="button" disabled={form.processing} onClick={() => save(true)}>Submit request</Button></div></div></dialog>
    </Layout>;
}

function fallbackUuid() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}

import '../../../css/requests.css';
import { Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, Clock3, Pencil } from 'lucide-react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { Button, date, Empty, Errors, ExportLink, isBranch, label, Layout, Panel, Status, today, type RequestRow, type Shared } from '../../components/common';

type Item = {
    id: number;
    material_name: string;
    unit: string;
    requested_quantity: number;
    approved_quantity: number | null;
    dispatched_quantity: number;
    received_quantity: number;
    closed_quantity: number;
    approval_remarks?: string;
};
type Log = { id: number; action: string; remarks?: string; created_at: string; user?: { name: string } };
type DispatchItem = { id: number; request_item_id: number; quantity: number };
type Receipt = { received_by: string; receipt_date: string; remarks?: string; items: { dispatch_item_id: number; received_quantity: number; damaged_quantity: number; missing_quantity: number }[] };
type Dispatch = { id: number; reference: string; dispatch_date: string; prepared_by: string; dispatcher?: { name: string }; delivery_method: string; driver_name?: string; vehicle_number?: string; tracking_reference?: string; expected_delivery_date?: string; remarks?: string; items: DispatchItem[]; receipt?: Receipt };
type Issue = { id: number; status: string; resolution_remarks?: string; resolved_at?: string; receipt_item?: { damaged_quantity: number; missing_quantity: number; dispatch_item?: { request_item_id: number } } };
type BranchDetails = { name: string };
type Detail = RequestRow & { branch: BranchDetails; branch_snapshot?: BranchDetails; remarks?: string; approval_remarks?: string; items: Item[]; logs: Log[]; dispatches: Dispatch[]; issues: Issue[] };
type Actions = Partial<Record<'edit' | 'submit' | 'cancel' | 'approve' | 'reject' | 'prepare' | 'dispatch' | 'closeBalance', boolean>>;
type Props = { request: Detail; base: string; actions: Actions };
type ItemPayload = (fields: FormData) => Record<string, number | string>[];

export default function Show({ request, base, actions = {} }: Props) {
    const { auth, errors } = usePage<Shared>().props;
    const branch = isBranch(auth.user?.role);
    const path = `${base}/${request.id}`;
    const branchName = (request.branch_snapshot ?? request.branch)?.name;
    const [busy, setBusy] = useState(false);
    const materialName = (id: number) => request.items.find((item) => item.id === id)?.material_name ?? 'Material';
    const dispatchable = request.items.filter((item) => remaining(item) > 0);

    const submit = (event: FormEvent<HTMLFormElement>, action: string, items?: ItemPayload) => {
        event.preventDefault();
        const fields = new FormData(event.currentTarget);
        const payload = Object.fromEntries(Array.from(fields)
            .filter(([key]) => !key.includes(':'))
            .map(([key, value]) => [key, String(value)]));
        router.post(`${path}/${action}`, items ? { ...payload, items: items(fields) } : payload, {
            preserveScroll: true,
            onStart: () => setBusy(true),
            onFinish: () => setBusy(false),
        });
    };

    const approve = (event: FormEvent<HTMLFormElement>) => submit(event, 'approve', (fields) =>
        request.items.map(({ id }) => ({
            id,
            quantity: Number(fields.get(`quantity:${id}`)),
            remarks: String(fields.get(`remarks:${id}`) ?? ''),
        })),
    );

    return (
        <Layout title={request.reference ?? 'Draft request'} action={
            <div className="action-row">
                <Link className="button button-secondary" href={base}><ArrowLeft size={16} /> {branch ? 'My requests' : 'All requests'}</Link>
                {request.reference && <ExportLink href={`${path}/pdf`}>Requisition</ExportLink>}
                {actions.edit && <Link className="button" href={`${path}/edit`}><Pencil size={15} /> Edit draft</Link>}
            </div>
        }>
            <Errors errors={errors} />
            <Panel title="Request details" action={<Status value={request.status} />}>
                <dl className="facts">
                    <div><dt>Branch</dt><dd>{branchName ?? '—'}</dd></div>
                    <div><dt>Requested by</dt><dd>{request.requested_by || '—'}</dd></div>
                    <div><dt>Submitted</dt><dd>{date(request.submitted_at, true)}</dd></div>
                    <div><dt>Priority</dt><dd>{label(request.priority)}</dd></div>
                    {request.remarks && <div><dt>Branch remarks</dt><dd>{request.remarks}</dd></div>}
                    {request.approval_remarks && <div><dt>HR remarks</dt><dd>{request.approval_remarks}</dd></div>}
                </dl>
            </Panel>
            <Panel title="Materials">
                {actions.approve ? (
                    <form onSubmit={approve}>
                        <MaterialTable items={request.items} editing />
                        <div className="panel-body request-stack">
                            <Remarks label="Approval remarks" />
                            <small>If you approve fewer than requested, enter a reason here or on that row.</small>
                            <div><Button disabled={busy}>Approve request</Button></div>
                        </div>
                    </form>
                ) : <MaterialTable items={request.items} />}
                {actions.reject && <WorkflowForm title="Reject request" collapsed busy={busy} onSubmit={(event) => submit(event, 'reject')} button="Confirm rejection">
                    <Remarks label="Rejection reason" required />
                </WorkflowForm>}
            </Panel>
            {(actions.submit || actions.cancel || actions.prepare || actions.dispatch || actions.closeBalance) && (
                <Panel title={actions.dispatch ? 'Record dispatch' : actions.prepare ? 'Prepare materials' : 'Request actions'}>
                    {actions.submit && <WorkflowForm busy={busy} onSubmit={(event) => submit(event, 'submit')} button="Submit request">
                        <p>Send this draft to Head Office HR for approval.</p>
                    </WorkflowForm>}
                    {actions.cancel && <WorkflowForm title="Cancel request" collapsed busy={busy} onSubmit={(event) => submit(event, 'cancel')} button="Confirm cancellation">
                        <p>Cancelled requests cannot be reopened.</p>
                        <Remarks label="Cancellation remarks" />
                    </WorkflowForm>}
                    {actions.prepare && <WorkflowForm busy={busy} onSubmit={(event) => submit(event, 'prepare')} button="Mark as preparing">
                        <Remarks label="Preparation remarks" />
                    </WorkflowForm>}
                    {actions.dispatch && <WorkflowForm key={request.dispatches.length} busy={busy} onSubmit={(event) => submit(event, 'dispatch', (fields) =>
                        dispatchable.map(({ id }) => ({ id, quantity: Number(fields.get(`quantity:${id}`)) })).filter((item) => item.quantity > 0)
                    )} button="Create dispatch">
                        <div className="form-grid">
                            <label>Dispatch date<input type="date" name="dispatch_date" defaultValue={today()} required /></label>
                            <label>Prepared by<input name="prepared_by" defaultValue={auth.user?.name} required maxLength={120} /></label>
                            <label>Delivery method<input name="delivery_method" required maxLength={80} placeholder="e.g. Company vehicle" /></label>
                        </div>
                        <div className="table-wrap"><table>
                            <thead><tr><th scope="col">Material</th><th scope="col">Remaining</th><th scope="col">This dispatch</th></tr></thead>
                            <tbody>{dispatchable.map((item) => <tr key={item.id}>
                                <td>{item.material_name}</td><td>{remaining(item)} {item.unit}</td>
                                <td><input className="quantity" aria-label={`Dispatch quantity for ${item.material_name}`} name={`quantity:${item.id}`} type="number" min={0} max={remaining(item)} defaultValue={0} required /></td>
                            </tr>)}</tbody>
                        </table></div>
                        <details className="request-optional">
                            <summary>Optional delivery details</summary>
                            <div className="form-grid">
                                <label>Driver or courier<input name="driver_name" maxLength={120} /></label>
                                <label>Vehicle number<input name="vehicle_number" maxLength={80} /></label>
                                <label>Tracking reference<input name="tracking_reference" maxLength={120} /></label>
                                <label>Expected delivery date<input type="date" name="expected_delivery_date" /></label>
                            </div>
                            <Remarks label="Dispatch remarks" />
                        </details>
                    </WorkflowForm>}
                    {actions.closeBalance && <WorkflowForm title="Close unfulfilled balance" collapsed busy={busy} onSubmit={(event) => submit(event, 'close-balance')} button="Close balance">
                        <p>This closes the outstanding quantity without recording it as received.</p>
                        <Remarks label="Reason for closure" required />
                    </WorkflowForm>}
                </Panel>
            )}
            {request.dispatches.map((dispatch) => (
                <Panel key={dispatch.id} title={dispatch.reference} action={<ExportLink href={`${path}/dispatches/${dispatch.id}/pdf`}>Delivery note</ExportLink>}>
                    <dl className="facts">
                        <div><dt>Dispatch date</dt><dd>{date(dispatch.dispatch_date)}</dd></div>
                        <div><dt>Prepared by</dt><dd>{dispatch.prepared_by}</dd></div>
                        <div><dt>Dispatched by</dt><dd>{dispatch.dispatcher?.name ?? '—'}</dd></div>
                        <div><dt>Delivery method</dt><dd>{dispatch.delivery_method}</dd></div>
                        {dispatch.driver_name && <div><dt>Driver or courier</dt><dd>{dispatch.driver_name}</dd></div>}
                        {dispatch.vehicle_number && <div><dt>Vehicle</dt><dd>{dispatch.vehicle_number}</dd></div>}
                        {dispatch.tracking_reference && <div><dt>Tracking reference</dt><dd>{dispatch.tracking_reference}</dd></div>}
                        {dispatch.expected_delivery_date && <div><dt>Expected delivery</dt><dd>{date(dispatch.expected_delivery_date)}</dd></div>}
                        {dispatch.remarks && <div><dt>Remarks</dt><dd>{dispatch.remarks}</dd></div>}
                        {dispatch.receipt && <>
                            <div><dt>Received by</dt><dd>{dispatch.receipt.received_by}</dd></div>
                            <div><dt>Receipt date</dt><dd>{date(dispatch.receipt.receipt_date)}</dd></div>
                            {dispatch.receipt.remarks && <div><dt>Receipt remarks</dt><dd>{dispatch.receipt.remarks}</dd></div>}
                        </>}
                    </dl>
                    {branch && !dispatch.receipt ? (
                        <WorkflowForm title="Acknowledge receipt" collapsed busy={busy} onSubmit={(event) => submit(event, `dispatches/${dispatch.id}/receipt`, (fields) =>
                            dispatch.items.map(({ id }) => ({
                                id,
                                received_quantity: Number(fields.get(`received:${id}`)),
                                damaged_quantity: Number(fields.get(`damaged:${id}`)),
                                missing_quantity: Number(fields.get(`missing:${id}`)),
                            })),
                        )} button="Confirm receipt">
                            <div className="form-grid">
                                <label>Received by<input name="received_by" autoComplete="name" maxLength={120} required /></label>
                                <label>Receipt date<input name="receipt_date" type="date" defaultValue={today()} required /></label>
                            </div>
                            <p>Good, damaged and missing quantities must add up to the dispatched quantity.</p>
                            <DispatchTable dispatch={dispatch} materialName={materialName} editing />
                            <Remarks label="Receipt remarks" />
                        </WorkflowForm>
                    ) : <DispatchTable dispatch={dispatch} materialName={materialName} />}
                </Panel>
            ))}
            {!!request.issues.length && <Panel title="Delivery issues">
                {request.issues.map((issue) => <div key={issue.id} className="flow-form">
                    <div className="action-row">
                        <strong>{issue.receipt_item?.dispatch_item ? materialName(issue.receipt_item.dispatch_item.request_item_id) : 'Delivery discrepancy'}</strong>
                        <Status value={issue.status} />
                    </div>
                    {issue.receipt_item && <p>{issue.receipt_item.damaged_quantity} damaged · {issue.receipt_item.missing_quantity} missing</p>}
                    {issue.resolution_remarks && <p>{issue.resolution_remarks} · {date(issue.resolved_at)}</p>}
                    {!branch && issue.status === 'OPEN' && <WorkflowForm title="Resolve issue" collapsed busy={busy} onSubmit={(event) => submit(event, `issues/${issue.id}/resolve`)} button="Save resolution">
                        <label>Resolution<select name="resolution" required><option value="RECOVERED">Shortfall recovered</option><option value="CLOSED">Close without recovery</option></select></label>
                        <Remarks label="Resolution remarks" required />
                    </WorkflowForm>}
                </div>)}
            </Panel>}
            <Panel title="Request timeline" action={<small>Dubai time</small>}>
                {request.logs.length ? <ol className="timeline">
                    {request.logs.map((entry) => <li key={entry.id}>
                        <Clock3 size={16} />
                        <div>
                            <strong>{label(entry.action)}</strong>
                            <small>{date(entry.created_at, true)}{entry.user?.name ? ` · ${entry.user.name}` : ''}</small>
                            {entry.remarks && <p>{entry.remarks}</p>}
                        </div>
                    </li>)}
                </ol> : <Empty title="No activity yet" />}
            </Panel>
        </Layout>
    );
}

function remaining(item: Item) {
    return Math.max(0, (item.approved_quantity ?? 0) - item.dispatched_quantity - item.closed_quantity);
}

function MaterialTable({ items, editing = false }: { items: Item[]; editing?: boolean }) {
    if (!items.length) return <Empty title="No materials added yet" />;
    const showClosed = items.some((item) => item.closed_quantity > 0);
    const showRemarks = editing || items.some((item) => item.approval_remarks);

    return (
        <div className="table-wrap"><table className="request-items-table">
            <thead><tr>
                <th scope="col">Material</th><th scope="col">Requested</th><th scope="col">Approved</th>
                <th scope="col">Dispatched</th><th scope="col">Received</th>
                {showClosed && <th scope="col">Closed balance</th>}
                {showRemarks && <th scope="col">Item remarks</th>}
            </tr></thead>
            <tbody>{items.map((item) => <tr key={item.id}>
                <td><strong>{item.material_name}</strong><small className="request-item-note">{item.unit}</small></td>
                <td>{item.requested_quantity}</td>
                <td>{editing ? <input className="quantity" aria-label={`Approved quantity for ${item.material_name}`} name={`quantity:${item.id}`} type="number" min={0} max={item.requested_quantity} defaultValue={item.requested_quantity} required /> : item.approved_quantity ?? '—'}</td>
                <td>{item.dispatched_quantity}</td>
                <td>{item.received_quantity}</td>
                {showClosed && <td>{item.closed_quantity}</td>}
                {showRemarks && <td>{editing ? <input className="request-item-remarks" aria-label={`Approval remarks for ${item.material_name}`} name={`remarks:${item.id}`} maxLength={4000} /> : item.approval_remarks ?? '—'}</td>}
            </tr>)}</tbody>
        </table></div>
    );
}

function DispatchTable({ dispatch, materialName, editing = false }: { dispatch: Dispatch; materialName: (id: number) => string; editing?: boolean }) {
    const receiptColumns = ['received', 'damaged', 'missing'] as const;
    return (
        <div className="table-wrap"><table className="request-items-table">
            <thead><tr>
                <th scope="col">Material</th><th scope="col">Dispatched</th>
                {(editing || dispatch.receipt) && <><th scope="col">Received (good)</th><th scope="col">Damaged</th><th scope="col">Missing</th></>}
            </tr></thead>
            <tbody>{dispatch.items.map((item) => {
                const name = materialName(item.request_item_id);
                const reported = dispatch.receipt?.items.find((line) => line.dispatch_item_id === item.id);
                return <tr key={item.id}>
                    <td>{name}</td><td>{item.quantity}</td>
                    {(editing || dispatch.receipt) && receiptColumns.map((column) => (
                        <td key={column}>{editing ? <input className="quantity" aria-label={`${label(column)} quantity for ${name}`} name={`${column}:${item.id}`} type="number" min={0} max={item.quantity} defaultValue={column === 'received' ? item.quantity : 0} required /> : reported?.[`${column}_quantity`] ?? '—'}</td>
                    ))}
                </tr>;
            })}</tbody>
        </table></div>
    );
}

function Remarks({ label: title, required = false }: { label: string; required?: boolean }) {
    return <label>{title}<textarea name="remarks" rows={2} maxLength={4000} required={required} /></label>;
}

function WorkflowForm({ title, collapsed = false, busy, onSubmit, button, children }: { title?: string; collapsed?: boolean; busy: boolean; onSubmit: (event: FormEvent<HTMLFormElement>) => void; button: string; children: ReactNode }) {
    const form = <form className="form-stack" onSubmit={onSubmit}>{children}<div><Button disabled={busy}>{button}</Button></div></form>;
    return collapsed
        ? <details className="flow-form"><summary>{title}</summary>{form}</details>
        : <div className="panel-body">{form}</div>;
}

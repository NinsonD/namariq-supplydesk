import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, Bell, CheckCheck, ClipboardCheck, Clock3, Layers, PackageCheck, Plus, TriangleAlert, Truck } from 'lucide-react';
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { date, Empty, isBranch, Layout, Panel, RequestTable, type Notice, type RequestRow, type Shared } from '../components/common';

type DashboardProps = {
    counts: Record<string, number>;
    recent: RequestRow[];
    trends?: { month: string; count: number }[];
    branches?: { name: string; count: number }[];
    materials?: { name: string; unit: string; quantity: number }[];
    averageApprovalHours?: number | null;
    notifications: Notice[];
    urgent?: RequestRow[];
};

export default function Dashboard({ counts, recent, trends, branches, materials, averageApprovalHours, notifications, urgent }: DashboardProps) {
    const user = usePage<Shared>().props.auth.user;
    const branch = isBranch(user?.role);
    const base = branch ? '/requests' : '/admin/requests';
    const count = (key: string) => Number(counts[key] ?? 0);
    const total = counts.TOTAL ?? counts.total ?? Object.values(counts).reduce((sum, value) => sum + Number(value), 0);
    const cards = [
        { label: 'Total requests', value: total, icon: Layers, href: base, tone: 'blue' },
        { label: 'Pending approval', value: count('PENDING'), icon: Clock3, href: branch ? `${base}?status=PENDING` : '/admin/approvals', tone: 'amber' },
        { label: 'Approved', value: count('APPROVED'), icon: ClipboardCheck, href: `${base}?status=APPROVED`, tone: 'blue' },
        { label: 'Preparing', value: count('PREPARING'), icon: PackageCheck, href: `${base}?status=PREPARING`, tone: 'blue' },
        { label: 'Dispatched', value: count('DISPATCHED'), icon: Truck, href: `${base}?status=DISPATCHED`, tone: 'blue' },
        { label: 'Completed', value: count('COMPLETED'), icon: CheckCheck, href: branch ? `${base}?status=COMPLETED` : '/admin/completed', tone: 'green' },
    ];

    return <Layout title="Dashboard" subtitle={branch ? user?.branch?.name : 'Sharjah Head Office · Human Resources'} action={branch && <Link className="button" href="/requests/create"><Plus size={18} /> New request</Link>}>
        <section className="routing-board" aria-label="Request status overview">
            <div><h2>{branch ? `Welcome, ${user?.branch?.name ?? 'branch team'}` : 'Supply operations'}</h2><p>{branch ? 'Track office materials from approval to branch delivery.' : 'Review requests, coordinate dispatches and follow up on delivery issues.'}</p></div>
            <div className="routing-track"><span><Clock3 size={18} /> Review</span><span><PackageCheck size={18} /> Prepare</span><span><Truck size={18} /> Dispatch</span><span><CheckCheck size={18} /> Receive</span></div>
        </section>
        <div className="stat-grid">{cards.map(({ label, value, icon: Icon, href, tone }) => <Link href={href} className="stat-card" key={label}><span className={`stat-icon stat-icon--${tone}`}><Icon size={18} /></span><ArrowRight className="stat-arrow" size={17} /><strong>{value.toLocaleString('en-AE')}</strong><span>{label}</span></Link>)}</div>
        {!branch && <div className="content-columns dashboard-secondary">
            <Panel title="Monthly requests">{trends?.length ? <div className="trend-chart"><ResponsiveContainer width="100%" height={218}><BarChart data={trends} margin={{ top: 12, right: 12, bottom: 0, left: -12 }}><CartesianGrid vertical={false} stroke="#e5edf5" /><XAxis dataKey="month" tickLine={false} axisLine={false} /><YAxis allowDecimals={false} tickLine={false} axisLine={false} /><Tooltip /><Bar isAnimationActive={false} dataKey="count" name="Requests" fill="#005092" radius={[3, 3, 0, 0]} /></BarChart></ResponsiveContainer></div> : <Empty title="No request trends yet" />}</Panel>
            <Panel title="Outstanding actions"><div className="panel-body activity-list"><Link href="/admin/approvals"><Clock3 size={18} /> Pending approval <b>{count('PENDING')}</b></Link><Link href="/admin/preparing"><PackageCheck size={18} /> Preparing materials <b>{count('PREPARING')}</b></Link><Link href="/admin/delivery-issues"><TriangleAlert size={18} /> Delivery issues <b>{count('DELIVERY_ISSUE')}</b></Link></div><dl className="facts"><div><dt>Partially approved</dt><dd>{count('PARTIALLY_APPROVED')}</dd></div><div><dt>Awaiting dispatch</dt><dd>{count('APPROVED') + count('PARTIALLY_APPROVED') + count('PREPARING') + count('PARTIALLY_DISPATCHED')}</dd></div><div><dt>Rejected</dt><dd>{count('REJECTED')}</dd></div><div><dt>Average approval time</dt><dd>{averageApprovalHours == null ? '—' : `${Number(averageApprovalHours).toFixed(1)} hrs`}</dd></div></dl></Panel>
        </div>}
        {Boolean(urgent?.length) && !branch && <Panel title="Urgent requests"><RequestTable requests={urgent ?? []} base={base} admin /></Panel>}
        <Panel title="Recent requests" action={<Link className="text-link" href={base}>View all <ArrowRight size={16} /></Link>}><RequestTable requests={recent} base={base} admin={!branch} /></Panel>
        <div className="content-columns dashboard-secondary">
            <Panel title="Recent notifications" action={<Link className="text-link" href="/notifications">View all <ArrowRight size={16} /></Link>}>{notifications?.length ? <ul className="dashboard-notices">{notifications.map((notice) => <li key={notice.id}><Bell size={17} /><div>{notice.data.link ? <Link className="text-link" href={notice.data.link}>{notice.data.title ?? notice.data.message ?? 'Request update'}</Link> : <strong>{notice.data.title ?? notice.data.message ?? 'Request update'}</strong>}<small>{date(notice.created_at, true)}</small></div></li>)}</ul> : <Empty title="No notifications yet" />}</Panel>
            {!branch && <Panel title="Requests by branch">{branches?.length ? <ul className="ranking">{branches.map((entry) => <li key={entry.name}><span>{entry.name}</span><strong>{entry.count}</strong></li>)}</ul> : <Empty title="No branch activity yet" />}</Panel>}
            {!branch && <Panel title="Most requested materials">{materials?.length ? <ul className="ranking">{materials.map((entry) => <li key={`${entry.name}-${entry.unit}`}><span>{entry.name}</span><strong>{entry.quantity} {entry.unit}</strong></li>)}</ul> : <Empty title="No material activity yet" />}</Panel>}
        </div>
    </Layout>;
}

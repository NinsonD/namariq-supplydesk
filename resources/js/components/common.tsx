import { Button } from './ui/button';
export { Button } from './ui/button';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowDownToLine, ArrowLeft, ArrowRight, Bell, Building2, ChevronsUpDown, ClipboardCheck, ClipboardList, FileBarChart, House, Layers, ListChecks, LogOut, Menu, Package, PanelLeftClose, PanelLeftOpen, Plus, Settings, Shield, Truck, TriangleAlert, Users, X } from 'lucide-react';
import { useState, type ReactNode } from 'react';

export type Option = { id: number; name: string };
export type Notice = { id: string; read_at: string | null; data: { title?: string; message?: string; link?: string; reference?: string }; created_at?: string };
export type Shared = {
    [key: string]: unknown;
    auth: { user: { id: number; name: string; email: string; role: string; branch: (Option & { code: string }) | null; notifications_count: number } | null };
    flash?: { success?: string; error?: string };
    notificationPreview?: Notice[];
    errors: Record<string, string>;
};
export type RequestRow = { id: number; reference: string | null; status: string; priority: string; requested_by: string; submitted_at?: string | null; updated_at?: string; branch?: { name: string }; items_count?: number };
export type Paginator<T> = { data: T[]; current_page: number; last_page: number; from: number | null; to: number | null; total: number; prev_page_url: string | null; next_page_url: string | null };

export const isBranch = (role?: string) => role === 'BRANCH_USER';
export const label = (value?: string | null) => value ? value.toLowerCase().replaceAll('_', ' ').replace(/^./, (first) => first.toUpperCase()) : '—';
export const today = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dubai', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
export function date(value?: string | null, time = false) {
    if (!value) return '—';
    const parsed = new Date(value);
    if (Number.isNaN(parsed.valueOf())) return value;
    const day = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dubai', day: '2-digit', month: '2-digit', year: 'numeric' }).format(parsed).replaceAll('/', '-');
    const clock = new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Dubai', hour: 'numeric', minute: '2-digit', hour12: true }).format(parsed);
    return time ? `${day} · ${clock}` : day;
}

const branchNav = [
    { title: '', items: [ ['Dashboard', '/dashboard', House], ['New request', '/requests/create', Plus], ['My requests', '/requests', ClipboardList], ['Material catalogue', '/catalogue', Package] ] },
    { title: 'Account', items: [ ['Notifications', '/notifications', Bell], ['Account settings', '/settings', Settings] ] },
] as const;
const adminNav = [
    { title: '', items: [['Dashboard', '/admin/dashboard', House]] },
    { title: 'Request management', items: [['All requests', '/admin/requests', ClipboardList], ['Pending approvals', '/admin/approvals', ClipboardCheck], ['Preparing materials', '/admin/preparing', ListChecks], ['Dispatches', '/admin/dispatches', Truck], ['Delivery issues', '/admin/delivery-issues', TriangleAlert], ['Completed requests', '/admin/completed', ClipboardCheck]] },
    { title: 'Master data', items: [['Materials', '/admin/materials', Package], ['Categories', '/admin/categories', Layers], ['Branches', '/admin/branches', Building2]] },
    { title: 'Reporting', items: [['Reports & analytics', '/admin/reports', FileBarChart]] },
] as const;
const superNav = [{ title: 'Administration', items: [['Users', '/admin/users', Users], ['Audit logs', '/admin/audit-logs', Shield], ['System settings', '/admin/settings', Settings]] }] as const;

export function Brand() {
    return <div className="brand"><img src="/branding/logo.png" alt="Al Namariq Group" /><div><strong>SupplyDesk</strong><small>AL NAMARIQ GROUP</small></div></div>;
}

export function Layout({ title, subtitle, action, children }: { title: string; subtitle?: string; action?: ReactNode; children: ReactNode }) {
    const { url, props } = usePage<Shared>();
    const user = props.auth.user;
    const branch = isBranch(user?.role);
    const [menu, setMenu] = useState(false);
    const [compact, setCompact] = useState(false);
    const home = branch ? '/dashboard' : '/admin/dashboard';
    const nav = branch ? branchNav : [...adminNav, ...(user?.role === 'SUPER_ADMIN' ? superNav : [])];
    const active = (href: string) => {
        const actual = new URL(url, 'https://supplydesk.local');
        const target = new URL(href, 'https://supplydesk.local');
        if (target.search) return actual.pathname === target.pathname && actual.searchParams.get('status') === target.searchParams.get('status');
        if (href === '/requests' && actual.pathname === '/requests/create') return false;
        return actual.pathname === href || actual.pathname.startsWith(`${href}/`);
    };
    return <div className={`workspace ${compact ? 'workspace--compact' : ''}`}>
        <Head title={title} />
        <a className="skip-link" href="#main">Skip to content</a>
        {menu && <button className="nav-scrim" onClick={() => setMenu(false)} aria-label="Close navigation" />}
        <aside className={`sidebar ${menu ? 'sidebar--open' : ''}`}>
            <Link href={home} className="brand-link"><Brand /></Link>
            <button className="icon-button mobile-only sidebar-close" aria-label="Close navigation" onClick={() => setMenu(false)}><X size={20} /></button>
            <nav aria-label="Main navigation">
                {nav.map((group, index) => <div className="nav-group" key={group.title || index}>
                    {group.title && <div className="nav-title">{group.title}</div>}
                    {group.items.map(([text, href, Icon]) => <Link key={href} href={href} onClick={() => setMenu(false)} aria-current={active(href) ? 'page' : undefined} className={`nav-link ${active(href) ? 'nav-link--active' : ''}`} title={text}><Icon size={18} /><span>{text}</span></Link>)}
                </div>)}
            </nav>
            <div className="sidebar-footer"><Building2 size={19} /><div><strong>{user?.branch?.name ?? 'Sharjah Head Office'}</strong><small>{user?.branch?.code ?? 'Human Resources'}</small></div></div>
        </aside>
        <div className="workspace-body">
            <header className="topbar">
                <button className="icon-button mobile-only" onClick={() => setMenu(true)} aria-expanded={menu} aria-label="Open navigation"><Menu size={21} /></button>
                <button className="icon-button desktop-only" onClick={() => setCompact(!compact)} aria-label={compact ? 'Expand sidebar' : 'Collapse sidebar'}>{compact ? <PanelLeftOpen size={20} /> : <PanelLeftClose size={20} />}</button>
                <nav aria-label="Breadcrumb" className="breadcrumb"><Link href={home}>{branch ? 'Branch portal' : 'HR workspace'}</Link><span>/</span><span>{title}</span></nav>
                <div className="topbar-right">
                    <details className="popover"><summary className="icon-button bell" aria-label={`Notifications, ${user?.notifications_count ?? 0} unread`}><Bell size={19} />{Boolean(user?.notifications_count) && <span className="unread-dot" />}</summary><div className="popover-panel notice-panel"><strong>Notifications</strong>{props.notificationPreview?.slice(0, 4).map((notice) => <div className="popover-notice" key={notice.id}>{notice.data.link ? <Link className="text-link" href={notice.data.link}>{notice.data.title ?? notice.data.message ?? 'Request update'}</Link> : <div>{notice.data.title ?? notice.data.message ?? 'Request update'}</div>}{notice.data.title && <small>{notice.data.message}</small>}</div>)}<Link className="text-link" href="/notifications">View all notifications <ArrowRight size={15} /></Link></div></details>
                    <details className="popover"><summary className="account-toggle"><span className="avatar">{user?.name.split(' ').slice(0, 2).map((part) => part[0]).join('')}</span><span className="account-name"><strong>{user?.name}</strong><small>{label(user?.role)}</small></span><ChevronsUpDown size={15} /></summary><div className="popover-panel"><Link href="/settings"><Settings size={16} /> Account settings</Link><Link href="/logout" as="button" method="post"><LogOut size={16} /> Sign out</Link></div></details>
                </div>
            </header>
            <main id="main" className="main">
                <div className="page-heading"><div><h1>{title}</h1>{subtitle && <p>{subtitle}</p>}</div>{action}</div>
                {props.flash?.success && <div className="alert alert-success" role="status">{props.flash.success}</div>}
                {props.flash?.error && <div className="alert alert-error" role="alert">{props.flash.error}</div>}
                {children}
            </main>
        </div>
    </div>;
}

export function Status({ value }: { value: string }) { return <span className={`status status--${value.toLowerCase()}`}><i />{label(value)}</span>; }
export function Empty({ title, children }: { title: string; children?: ReactNode }) { return <div className="empty"><Package size={27} /><strong>{title}</strong>{children && <div>{children}</div>}</div>; }
export function Errors({ errors }: { errors: Record<string, string | undefined> }) {
    const messages = Array.from(new Set(Object.values(errors).filter(Boolean)));
    if (!messages.length) return null;
    return <div role="alert" className="alert alert-error"><ul>{messages.map((message) => <li key={message}>{message}</li>)}</ul></div>;
}
export function Panel({ title, action, children }: { title?: string; action?: ReactNode; children: ReactNode }) { return <section className="panel">{(title || action) && <div className="panel-heading"><h2>{title}</h2>{action}</div>}{children}</section>; }
export function Pagination<T>({ page }: { page: Paginator<T> }) {
    if (page.last_page <= 1) return null;
    return <div className="pagination"><span>{page.from}–{page.to} of {page.total}</span><div>{page.prev_page_url && <Link aria-label="Previous page" className="button button-secondary" href={page.prev_page_url}><ArrowLeft size={17} /></Link>}{page.next_page_url && <Link aria-label="Next page" className="button button-secondary" href={page.next_page_url}><ArrowRight size={17} /></Link>}</div></div>;
}
export function RequestTable({ requests, base, admin = false }: { requests: RequestRow[]; base: string; admin?: boolean }) {
    if (!requests.length) return <Empty title="No requests found">Requests that match this view will appear here.</Empty>;
    return <div className="table-wrap"><table><thead><tr><th>Reference</th>{admin && <th>Branch</th>}<th>Requested by</th><th>Submitted</th>{admin && <th>Items</th>}<th>Priority</th><th>Status</th>{admin && <th>Updated</th>}<th><span className="sr-only">Actions</span></th></tr></thead><tbody>{requests.map((record) => <tr key={record.id}><td><Link className="text-link reference" href={`${base}/${record.id}`}>{record.reference ?? 'Draft'}</Link></td>{admin && <td>{record.branch?.name ?? '—'}</td>}<td>{record.requested_by || '—'}</td><td className="no-wrap">{date(record.submitted_at)}</td>{admin && <td>{record.items_count ?? '—'}</td>}<td><span className={record.priority === 'URGENT' ? 'urgent' : undefined}>{label(record.priority)}</span></td><td><Status value={record.status} /></td>{admin && <td className="no-wrap">{date(record.updated_at)}</td>}<td><Link className="icon-button" href={`${base}/${record.id}`} aria-label={`View ${record.reference ?? 'draft'}`}><ArrowRight size={17} /></Link></td></tr>)}</tbody></table></div>;
}
export function ExportLink({ href, children }: { href: string; children: ReactNode }) { return <Button asChild secondary><a href={href}><ArrowDownToLine size={16} />{children}</a></Button>; }

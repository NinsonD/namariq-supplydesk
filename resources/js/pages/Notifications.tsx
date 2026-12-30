import { Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { Button, date, Empty, Layout, Pagination, Panel, type Paginator } from '../components/common';
import '../../css/master-data.css';

type Notice = { id: string; read_at: string | null; created_at: string; data: { title?: string; message?: string; link?: string; url?: string } };

export default function Notifications({ records, unread }: { records: Paginator<Notice>; unread: number }) {
    return <Layout title="Notifications" subtitle={unread ? unread + ' unread' : undefined} action={unread > 0 && <Button secondary onClick={() => router.post('/notifications/read-all', {}, { preserveScroll: true })}><CheckCheck size={17} /> Mark all as read</Button>}>
        <Panel>
            {!records.data.length ? <Empty title="You're all caught up">Request updates will appear here.</Empty> : <ul className="notification-list">
                {records.data.map((notice) => {
                    const link = notice.data.link ?? notice.data.url;
                    return <li className="notification-row" key={notice.id}>
                        <span className={notice.read_at ? 'notice-icon' : 'notice-icon notice-icon--new'}><Bell size={18} aria-hidden /></span>
                        <div><strong>{notice.data.title ?? 'Request update'}</strong><p>{notice.data.message}</p><small>{date(notice.created_at, true)}{!notice.read_at && ' · Unread'}</small></div>
                        <div className="action-row">
                            {link && /^\/(admin\/)?requests\/\d+$/.test(link) && <Link href={link} className="text-link">View request</Link>}
                            {!notice.read_at && <Button secondary onClick={() => router.post('/notifications/' + notice.id + '/read', {}, { preserveScroll: true })}>Mark as read</Button>}
                        </div>
                    </li>;
                })}
            </ul>}
            <Pagination page={records} />
        </Panel>
    </Layout>;
}

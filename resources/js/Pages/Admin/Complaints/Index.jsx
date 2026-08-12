import AdminLayout from '@/Layouts/AdminLayout';
import { Head, router } from '@inertiajs/react';
import { useState } from 'react';

const STATUS_TABS = [
    { value: 'all', label: 'All' },
    { value: 'open', label: 'Open' },
    { value: 'in_progress', label: 'In Progress' },
    { value: 'resolved', label: 'Resolved' },
];

const STATUS_BADGE = {
    open: 'bg-amber-100 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300',
    in_progress: 'bg-sky-100 dark:bg-sky-500/10 text-sky-700 dark:text-sky-300',
    resolved: 'bg-emerald-100 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
};

function ComplaintRow({ complaint }) {
    const [expanded, setExpanded] = useState(false);
    const [status, setStatus] = useState(complaint.status);
    const [notes, setNotes] = useState(complaint.admin_notes ?? '');
    const [saving, setSaving] = useState(false);

    const formatDate = (dateString) =>
        new Date(dateString).toLocaleString(undefined, { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' });

    const handleSave = () => {
        setSaving(true);
        router.put(
            route('admin.complaints.update', complaint.id),
            { status, admin_notes: notes },
            { preserveScroll: true, preserveState: true, onFinish: () => setSaving(false) }
        );
    };

    return (
        <>
            <tr className="hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors cursor-pointer" onClick={() => setExpanded((v) => !v)}>
                <td className="px-4 py-3 min-w-0">
                    <p className="text-sm font-medium text-slate-900 dark:text-white truncate">{complaint.user?.name ?? 'Unknown user'}</p>
                    <p className="text-xs text-slate-500 dark:text-slate-400 truncate">{complaint.user?.email ?? '—'}</p>
                </td>
                <td className="px-4 py-3 text-sm text-slate-700 dark:text-slate-300 max-w-xs truncate">{complaint.title}</td>
                <td className="px-4 py-3">
                    <span className={`inline-flex px-2.5 py-1 rounded-full text-xs font-semibold ${STATUS_BADGE[complaint.status] ?? ''}`}>
                        {complaint.status.replace('_', ' ')}
                    </span>
                </td>
                <td className="px-4 py-3 text-sm text-slate-500 dark:text-slate-400 whitespace-nowrap">{formatDate(complaint.created_at)}</td>
                <td className="px-4 py-3 text-right text-slate-400">
                    <svg className={`w-4 h-4 inline-block transition-transform ${expanded ? 'rotate-180' : ''}`} fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 9l-7 7-7-7" />
                    </svg>
                </td>
            </tr>
            {expanded && (
                <tr className="bg-slate-50/60 dark:bg-white/[0.02]">
                    <td colSpan="5" className="px-4 py-4">
                        <div className="grid grid-cols-1 lg:grid-cols-3 gap-4">
                            <div className="lg:col-span-2">
                                <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Description</p>
                                <p className="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-wrap">{complaint.description}</p>

                                {complaint.screenshot_url && (
                                    <div className="mt-4">
                                        <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Screenshot</p>
                                        <a href={complaint.screenshot_url} target="_blank" rel="noopener noreferrer">
                                            <img
                                                src={complaint.screenshot_url}
                                                alt={`Screenshot for complaint: ${complaint.title}`}
                                                className="max-w-xs rounded-lg border border-slate-200 dark:border-gray-700"
                                            />
                                        </a>
                                    </div>
                                )}
                            </div>

                            <div onClick={(e) => e.stopPropagation()}>
                                <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Status</p>
                                <select
                                    value={status}
                                    onChange={(e) => setStatus(e.target.value)}
                                    className="w-full mb-3 px-3 py-2 text-sm bg-white dark:bg-[#0d0d0d] border border-slate-300 dark:border-gray-700 rounded-lg text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                >
                                    <option value="open">Open</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="resolved">Resolved</option>
                                </select>

                                <p className="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">Admin notes</p>
                                <textarea
                                    value={notes}
                                    onChange={(e) => setNotes(e.target.value)}
                                    rows={3}
                                    className="w-full mb-3 px-3 py-2 text-sm bg-white dark:bg-[#0d0d0d] border border-slate-300 dark:border-gray-700 rounded-lg text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/30"
                                    placeholder="Internal notes..."
                                />

                                <button
                                    onClick={handleSave}
                                    disabled={saving}
                                    className="w-full px-4 py-2 text-sm bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white rounded-lg font-semibold transition-colors"
                                >
                                    {saving ? 'Saving...' : 'Save changes'}
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
            )}
        </>
    );
}

export default function AdminComplaintsIndex({ complaints, filters, stats }) {
    const rows = complaints.data ?? [];

    const applyFilters = (overrides = {}) => {
        router.get(
            route('admin.complaints.index'),
            { status: filters?.status ?? 'all', ...overrides },
            { preserveState: true, preserveScroll: true, replace: true }
        );
    };

    return (
        <AdminLayout title="Complaints">
            <Head title="Complaints" />

            <div className="mb-6">
                <div className="flex flex-wrap justify-between items-center gap-4 mb-6">
                    <div>
                        <h1 className="text-xl font-semibold text-slate-900 dark:text-white">Complaints</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">
                            {stats?.open ?? 0} open &middot; {stats?.in_progress ?? 0} in progress &middot; {stats?.resolved ?? 0} resolved
                        </p>
                    </div>
                </div>

                <div className="flex gap-1 bg-slate-100 dark:bg-white/5 rounded-lg p-1 w-fit">
                    {STATUS_TABS.map((tab) => (
                        <button
                            key={tab.value}
                            onClick={() => applyFilters({ status: tab.value, page: 1 })}
                            className={`px-3.5 py-1.5 rounded-md text-sm font-medium transition-colors ${
                                (filters?.status ?? 'all') === tab.value
                                    ? 'bg-white dark:bg-[#1a1a1a] text-slate-900 dark:text-white shadow-sm'
                                    : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                            }`}
                        >
                            {tab.label}
                        </button>
                    ))}
                </div>
            </div>

            <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden">
                <table className="w-full border-collapse">
                    <thead>
                        <tr className="border-b border-slate-200 dark:border-gray-800 bg-slate-50/80 dark:bg-white/5">
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Account</th>
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Title</th>
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Submitted</th>
                            <th className="px-4 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                        {rows.length > 0 ? (
                            rows.map((c) => <ComplaintRow key={c.id} complaint={c} />)
                        ) : (
                            <tr>
                                <td colSpan="5" className="px-4 py-16 text-center text-sm font-medium text-slate-500 dark:text-slate-400">
                                    No complaints {filters?.status !== 'all' ? `with status "${filters.status}"` : 'yet'}
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>

                {complaints.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-t border-slate-200 dark:border-gray-800 bg-slate-50/60 dark:bg-white/[0.02]">
                        <p className="text-sm text-slate-500 dark:text-slate-400">
                            Page <span className="font-medium text-slate-700 dark:text-slate-300">{complaints.current_page}</span> of{' '}
                            <span className="font-medium text-slate-700 dark:text-slate-300">{complaints.last_page}</span>
                        </p>
                        <div className="flex gap-1">
                            {complaints.links.map((link, i) => (
                                <button
                                    key={i}
                                    disabled={!link.url}
                                    onClick={() => link.url && applyFilters({ page: new URL(link.url).searchParams.get('page') })}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`min-w-[2.25rem] px-3 py-1.5 rounded-md text-sm font-medium transition-colors ${
                                        link.active
                                            ? 'bg-indigo-600 text-white'
                                            : link.url
                                            ? 'text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10'
                                            : 'text-slate-300 dark:text-slate-700 cursor-not-allowed'
                                    }`}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </AdminLayout>
    );
}

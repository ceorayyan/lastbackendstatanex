import AdminLayout from '@/Layouts/AdminLayout';
import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export default function AdminNewsletterIndex({ subscribers, filters, stats }) {
    const rows = subscribers.data ?? [];

    const [searchInput, setSearchInput] = useState(filters?.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const [deleteConfirm, setDeleteConfirm] = useState(null);
    const isFirstRender = useRef(true);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }

        const timeout = setTimeout(() => {
            applyFilters({ search: searchInput, page: 1 });
        }, 350);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [searchInput]);

    const applyFilters = (overrides = {}) => {
        setIsLoading(true);
        router.get(
            route('admin.newsletter.index'),
            { search: filters?.search ?? '', ...overrides },
            { preserveState: true, preserveScroll: true, replace: true, onFinish: () => setIsLoading(false) }
        );
    };

    const handleDelete = (id) => {
        router.delete(route('admin.newsletter.destroy', id), {
            preserveScroll: true,
            onSuccess: () => setDeleteConfirm(null),
        });
    };

    const formatDate = (dateString) => {
        if (!dateString) return '—';
        return new Date(dateString).toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    };

    return (
        <AdminLayout title="Newsletter Subscribers">
            <Head title="Newsletter Subscribers" />

            <div className="mb-6">
                <div className="flex flex-wrap justify-between items-center gap-4 mb-6">
                    <div>
                        <h1 className="text-xl font-semibold text-slate-900 dark:text-white">Newsletter Subscribers</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">
                            {stats?.active ?? 0} active &middot; {stats?.total ?? 0} total signups
                        </p>
                    </div>
                </div>

                <div className="flex items-stretch bg-white dark:bg-[#0d0d0d] border border-slate-300 dark:border-gray-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-indigo-500/30 focus-within:border-indigo-400 transition-shadow max-w-md">
                    <div className="relative flex-1">
                        <span className="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500 pointer-events-none">
                            <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                            </svg>
                        </span>
                        <input
                            type="text"
                            placeholder="Search by email..."
                            value={searchInput}
                            onChange={(e) => setSearchInput(e.target.value)}
                            className="w-full pl-10 pr-3 py-2.5 text-sm bg-transparent focus:outline-none placeholder:text-slate-400 dark:placeholder:text-slate-600 text-slate-900 dark:text-white"
                        />
                    </div>
                </div>
            </div>

            <div className={`bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden transition-all duration-200 ${isLoading ? 'opacity-70' : 'opacity-100'}`}>
                <table className="w-full border-collapse">
                    <thead>
                        <tr className="border-b border-slate-200 dark:border-gray-800 bg-slate-50/80 dark:bg-white/5">
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Email</th>
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Source</th>
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Status</th>
                            <th className="px-4 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Subscribed</th>
                            <th className="px-4 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                        {rows.length > 0 ? (
                            rows.map((s) => (
                                <tr key={s.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors">
                                    <td className="px-4 py-3 text-sm font-medium text-slate-900 dark:text-white">{s.email}</td>
                                    <td className="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">{s.source ?? '—'}</td>
                                    <td className="px-4 py-3">
                                        <span
                                            className={`inline-flex px-2.5 py-1 rounded-full text-xs font-semibold ${
                                                s.unsubscribed_at
                                                    ? 'bg-slate-100 dark:bg-white/10 text-slate-500 dark:text-slate-400'
                                                    : 'bg-emerald-100 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                            }`}
                                        >
                                            {s.unsubscribed_at ? 'Unsubscribed' : 'Active'}
                                        </span>
                                    </td>
                                    <td className="px-4 py-3 text-sm text-slate-500 dark:text-slate-400 whitespace-nowrap">{formatDate(s.subscribed_at ?? s.created_at)}</td>
                                    <td className="px-4 py-3 text-right">
                                        <button
                                            onClick={() => setDeleteConfirm(s.id)}
                                            className="text-xs font-medium text-red-600 dark:text-red-400 hover:underline"
                                        >
                                            Remove
                                        </button>
                                    </td>
                                </tr>
                            ))
                        ) : (
                            <tr>
                                <td colSpan="5" className="px-4 py-16 text-center text-sm font-medium text-slate-500 dark:text-slate-400">
                                    No newsletter subscribers yet
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>

                {subscribers.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-t border-slate-200 dark:border-gray-800 bg-slate-50/60 dark:bg-white/[0.02]">
                        <p className="text-sm text-slate-500 dark:text-slate-400">
                            Page <span className="font-medium text-slate-700 dark:text-slate-300">{subscribers.current_page}</span> of{' '}
                            <span className="font-medium text-slate-700 dark:text-slate-300">{subscribers.last_page}</span>
                        </p>
                        <div className="flex gap-1">
                            {subscribers.links.map((link, i) => (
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

            {deleteConfirm && (
                <div className="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 px-4">
                    <div className="bg-white dark:bg-[#1a1a1a] rounded-xl shadow-xl p-6 max-w-sm w-full border border-transparent dark:border-gray-800">
                        <h3 className="text-lg font-bold text-slate-900 dark:text-white mb-2">Remove subscriber?</h3>
                        <p className="text-sm text-slate-500 dark:text-slate-400 mb-6">This action cannot be undone.</p>
                        <div className="flex gap-3 justify-end">
                            <button
                                onClick={() => setDeleteConfirm(null)}
                                className="px-4 py-2 text-sm text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 rounded-lg font-semibold transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                onClick={() => handleDelete(deleteConfirm)}
                                className="px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold transition-colors"
                            >
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}

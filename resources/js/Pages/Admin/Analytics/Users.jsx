import AdminLayout from '@/Layouts/AdminLayout';
import AnalyticsTabs from '@/Components/AnalyticsTabs';
import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    Bar,
    BarChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

const ROLE_TAG_COLORS = {
    reviewer: 'bg-sky-100 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
    coordinator: 'bg-violet-100 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300',
    collaborator: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
    observer: 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300',
};

const AVATAR_PALETTE = [
    'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300',
    'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
    'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
    'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
    'bg-sky-100 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
];

function avatarColor(name) {
    const code = (name || '?').charCodeAt(0) || 0;
    return AVATAR_PALETTE[code % AVATAR_PALETTE.length];
}

function ChartTooltip({ active, payload, label }) {
    if (!active || !payload?.length) return null;
    return (
        <div className="bg-white dark:bg-[#1a1a1a] border border-slate-200 dark:border-gray-700 rounded-lg shadow-lg px-3 py-2 text-xs">
            {label && <p className="font-semibold text-slate-700 dark:text-slate-200 mb-1">{label}</p>}
            <p className="text-indigo-600 dark:text-indigo-400 font-medium">{payload[0].value} logins</p>
        </div>
    );
}

function StatCard({ label, value, sub }) {
    return (
        <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-4 transition-colors">
            <p className="text-xs font-medium text-slate-500 dark:text-slate-400">{label}</p>
            <p className="text-xl font-bold text-slate-900 dark:text-white mt-1">{value}</p>
            {sub && <p className="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{sub}</p>}
        </div>
    );
}

function formatDate(d) {
    if (!d) return 'Never';
    try {
        return new Date(d).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' });
    } catch {
        return 'N/A';
    }
}

export default function UserAnalytics({ users, filters, averages, loginByHour, loginByDay, recency, totalLogins }) {
    const rows = users.data ?? [];
    const [searchInput, setSearchInput] = useState(filters?.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const isFirstRender = useRef(true);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }
        const timeout = setTimeout(() => applyFilters({ search: searchInput, page: 1 }), 350);
        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [searchInput]);

    const applyFilters = (overrides = {}) => {
        setIsLoading(true);
        router.get(
            route('admin.analytics.users'),
            { search: filters?.search ?? '', sort: filters?.sort ?? 'reviews_owned_count', direction: filters?.direction ?? 'desc', ...overrides },
            { preserveState: true, preserveScroll: true, replace: true, onFinish: () => setIsLoading(false) }
        );
    };

    const handleSort = (column) => {
        const direction = filters?.sort === column && filters?.direction === 'asc' ? 'desc' : 'asc';
        applyFilters({ sort: column, direction, page: 1 });
    };

    const sortIndicator = (column) => {
        if (filters?.sort !== column) return null;
        return <span className="ml-1 text-slate-400 dark:text-slate-500">{filters?.direction === 'asc' ? '↑' : '↓'}</span>;
    };

    const columns = [
        { key: null, label: 'User' },
        { key: 'reviews_owned_count', label: 'Reviews' },
        { key: null, label: 'Collaborations' },
        { key: 'articles_total', label: 'Articles' },
        { key: 'screenings_total', label: 'Screenings' },
        { key: 'login_count', label: 'Logins' },
        { key: 'last_login_at', label: 'Last Active' },
    ];

    return (
        <AdminLayout title="User Analytics">
            <Head title="User Analytics" />
            <AnalyticsTabs active="admin.analytics.users" />

            <div className="mb-6">
                <h1 className="text-xl font-semibold text-slate-900 dark:text-white">User Analytics</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">How people actually use the platform — reviews, articles, screenings and login activity per user.</p>
            </div>

            {/* Averages */}
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
                <StatCard label="Avg Reviews / Active User" value={averages.avgReviewsPerActiveUser} sub={`${averages.usersWithReviews} users own reviews`} />
                <StatCard label="Avg Articles / Active User" value={averages.avgArticlesPerActiveUser.toLocaleString()} />
                <StatCard label="Avg Screenings / Reviewer" value={averages.avgScreeningsPerReviewer} sub={`${averages.usersWithScreenings} users have screened`} />
                <StatCard label="Active Today" value={recency.today} />
                <StatCard label="Never Logged In" value={recency.never} />
            </div>

            {/* Login activity */}
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
                <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-5 sm:p-6 relative transition-colors">
                    <h3 className="text-sm font-semibold text-slate-900 dark:text-white mb-0.5">Logins by Hour of Day</h3>
                    <p className="text-xs text-slate-500 dark:text-slate-400 mb-4">When users are usually active</p>
                    {totalLogins === 0 && (
                        <div className="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <p className="text-xs text-slate-400 dark:text-slate-500 bg-white/70 dark:bg-[#111]/70 px-3 py-1 rounded-full">
                                No login activity recorded yet — this fills in as users log in
                            </p>
                        </div>
                    )}
                    <ResponsiveContainer width="100%" height={200}>
                        <BarChart data={loginByHour} margin={{ left: -20, right: 8, top: 8 }}>
                            <XAxis dataKey="hour" tick={{ fontSize: 10, fill: '#94a3b8' }} interval={3} axisLine={false} tickLine={false} />
                            <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} width={28} />
                            <Tooltip content={<ChartTooltip />} cursor={{ fill: 'rgba(148,163,184,0.1)' }} />
                            <Bar dataKey="count" fill="#6366f1" radius={[4, 4, 0, 0]} />
                        </BarChart>
                    </ResponsiveContainer>
                </div>

                <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-5 sm:p-6 relative transition-colors">
                    <h3 className="text-sm font-semibold text-slate-900 dark:text-white mb-0.5">Logins by Day of Week</h3>
                    <p className="text-xs text-slate-500 dark:text-slate-400 mb-4">Which days see the most activity</p>
                    {totalLogins === 0 && (
                        <div className="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <p className="text-xs text-slate-400 dark:text-slate-500 bg-white/70 dark:bg-[#111]/70 px-3 py-1 rounded-full">
                                No login activity recorded yet — this fills in as users log in
                            </p>
                        </div>
                    )}
                    <ResponsiveContainer width="100%" height={200}>
                        <BarChart data={loginByDay} margin={{ left: -20, right: 8, top: 8 }}>
                            <XAxis dataKey="day" tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
                            <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} width={28} />
                            <Tooltip content={<ChartTooltip />} cursor={{ fill: 'rgba(148,163,184,0.1)' }} />
                            <Bar dataKey="count" fill="#10b981" radius={[4, 4, 0, 0]} />
                        </BarChart>
                    </ResponsiveContainer>
                </div>
            </div>

            {/* Search */}
            <div className="relative mb-4 max-w-sm">
                <span className="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500 pointer-events-none">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                    </svg>
                </span>
                <input
                    type="text"
                    placeholder="Search by name or email..."
                    value={searchInput}
                    onChange={(e) => setSearchInput(e.target.value)}
                    className="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-300 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 placeholder:text-slate-400 dark:placeholder:text-slate-600 bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white"
                />
            </div>

            {/* Per-user table */}
            <div className={`bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden transition-all duration-200 ${isLoading ? 'opacity-70' : 'opacity-100'}`}>
                <table className="w-full border-collapse table-fixed">
                    <colgroup>
                        <col className="w-[26%]" />
                        <col className="w-[10%]" />
                        <col className="w-[20%]" />
                        <col className="w-[10%]" />
                        <col className="w-[12%]" />
                        <col className="w-[10%]" />
                        <col className="w-[12%]" />
                    </colgroup>
                    <thead>
                        <tr className="border-b border-slate-200 dark:border-gray-800 bg-slate-50/80 dark:bg-white/5">
                            {columns.map((col) => (
                                <th
                                    key={col.label}
                                    onClick={col.key ? () => handleSort(col.key) : undefined}
                                    className={`px-3 py-3 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider whitespace-nowrap ${col.key ? 'cursor-pointer select-none hover:text-slate-800 dark:hover:text-slate-200' : ''}`}
                                >
                                    {col.label}
                                    {col.key && sortIndicator(col.key)}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan={7} className="px-4 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No users match your search
                                </td>
                            </tr>
                        ) : (
                            rows.map((u) => (
                                <tr key={u.id} className="hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors">
                                    <td className="px-3 py-3">
                                        <div className="flex items-center gap-2.5 min-w-0">
                                            <div className={`w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 ${avatarColor(u.name)}`}>
                                                {(u.name || '?').charAt(0).toUpperCase()}
                                            </div>
                                            <div className="min-w-0">
                                                <p className="text-sm font-medium text-slate-900 dark:text-white truncate">{u.name}</p>
                                                <p className="text-xs text-slate-500 dark:text-slate-400 truncate">{u.email}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-3 py-3 text-sm text-slate-700 dark:text-slate-300 font-medium">{u.reviews_owned_count}</td>
                                    <td className="px-3 py-3">
                                        {u.role_breakdown?.length > 0 ? (
                                            <div className="flex flex-wrap gap-1">
                                                {u.role_breakdown.map((r) => (
                                                    <span key={r.role} className={`text-[10px] px-1.5 py-0.5 rounded-full font-medium whitespace-nowrap ${ROLE_TAG_COLORS[r.role] ?? ROLE_TAG_COLORS.observer}`}>
                                                        {r.role} ×{r.count}
                                                    </span>
                                                ))}
                                            </div>
                                        ) : (
                                            <span className="text-xs text-slate-400 dark:text-slate-600">—</span>
                                        )}
                                    </td>
                                    <td className="px-3 py-3 text-sm text-slate-700 dark:text-slate-300">{Number(u.articles_total).toLocaleString()}</td>
                                    <td className="px-3 py-3 text-sm text-slate-700 dark:text-slate-300">{u.screenings_total}</td>
                                    <td className="px-3 py-3 text-sm text-slate-700 dark:text-slate-300">{u.login_count}</td>
                                    <td className="px-3 py-3 text-xs text-slate-500 dark:text-slate-400 whitespace-nowrap">{formatDate(u.last_login_at)}</td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>

                {users.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 border-t border-slate-200 dark:border-gray-800 bg-slate-50/60 dark:bg-white/[0.02]">
                        <p className="text-sm text-slate-500 dark:text-slate-400">
                            Page <span className="font-medium text-slate-700 dark:text-slate-300">{users.current_page}</span> of{' '}
                            <span className="font-medium text-slate-700 dark:text-slate-300">{users.last_page}</span>
                        </p>
                        <div className="flex gap-1">
                            {users.links.map((link, i) => (
                                <button
                                    key={i}
                                    disabled={!link.url}
                                    onClick={() => link.url && applyFilters({ page: new URL(link.url).searchParams.get('page') })}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                    className={`min-w-[2.25rem] px-3 py-1.5 rounded-md text-sm font-medium transition-colors ${
                                        link.active ? 'bg-indigo-600 text-white' : link.url ? 'text-slate-600 dark:text-slate-400 hover:bg-slate-200 dark:hover:bg-white/10' : 'text-slate-300 dark:text-slate-700 cursor-not-allowed'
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

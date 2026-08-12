import AdminLayout from '@/Layouts/AdminLayout';
import AnalyticsTabs from '@/Components/AnalyticsTabs';
import { Head, Link } from '@inertiajs/react';
import {
    Area,
    AreaChart,
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

const statIcon = {
    users: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
    ),
    shield: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
    ),
    user: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.964 0a9 9 0 10-11.964 0m11.964 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
    ),
    upload: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
    ),
    settings: (
        <>
            <path strokeLinecap="round" strokeLinejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.216.456a1.125 1.125 0 01-1.37-.49l-1.296-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.926 6.926 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.28z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </>
    ),
    plus: <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15" />,
    arrow: <path strokeLinecap="round" strokeLinejoin="round" d="M17.25 8.25L21 12m0 0l-3.75 3.75M21 12H3" />,
    document: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
    ),
    check: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    ),
};

function Icon({ name, className = 'w-5 h-5' }) {
    return (
        <svg className={className} fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
            {statIcon[name]}
        </svg>
    );
}

const ROLE_COLORS = ['#6366f1', '#a5b4fc'];
const STATUS_COLORS = { Draft: '#94a3b8', Active: '#6366f1', Completed: '#10b981', Archived: '#f59e0b' };
const DECISION_COLORS = { Included: '#10b981', Excluded: '#f43f5e', Undecided: '#94a3b8' };

function ChartCard({ title, subtitle, children, className = '' }) {
    return (
        <div className={`bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-5 sm:p-6 transition-colors ${className}`}>
            <div className="mb-4">
                <h3 className="text-sm font-semibold text-slate-900 dark:text-white">{title}</h3>
                {subtitle && <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{subtitle}</p>}
            </div>
            {children}
        </div>
    );
}

function ChartTooltip({ active, payload, label }) {
    if (!active || !payload?.length) return null;
    return (
        <div className="bg-white dark:bg-[#1a1a1a] border border-slate-200 dark:border-gray-700 rounded-lg shadow-lg px-3 py-2 text-xs">
            {label && <p className="font-semibold text-slate-700 dark:text-slate-200 mb-1">{label}</p>}
            {payload.map((p) => (
                <p key={p.dataKey ?? p.name} style={{ color: p.color ?? p.fill }} className="font-medium">
                    {p.name ?? p.dataKey}: {p.value}
                </p>
            ))}
        </div>
    );
}

function EmptyChartNote({ show }) {
    if (!show) return null;
    return (
        <div className="absolute inset-0 flex items-center justify-center pointer-events-none">
            <p className="text-xs text-slate-400 dark:text-slate-500 bg-white/70 dark:bg-[#111]/70 px-3 py-1 rounded-full">
                No data yet
            </p>
        </div>
    );
}

export default function AdminDashboard({
    stats,
    userRoles,
    signupsTrend,
    reviewsTrend,
    reviewsByStatus,
    screeningDecisions,
    recentSignups,
    topReviewers,
}) {
    const statCards = [
        { label: 'Total Users', value: stats.totalUsers, icon: 'users', tint: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300' },
        { label: 'Admins', value: stats.adminUsers, icon: 'shield', tint: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-300' },
        { label: 'Reviews', value: stats.totalReviews, icon: 'document', tint: 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-300' },
        { label: 'Articles', value: stats.totalArticles, icon: 'upload', tint: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300' },
        { label: 'Screenings', value: stats.totalScreenings, icon: 'check', tint: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300' },
    ];

    const quickActions = [
        {
            label: 'Manage Users',
            description: 'View, search and edit accounts',
            href: route('admin.users.index'),
            icon: 'users',
            tint: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300',
        },
        {
            label: 'Bulk Import',
            description: 'Add many users at once via CSV/emails',
            href: route('admin.users.bulkImport'),
            icon: 'upload',
            tint: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300',
        },
        {
            label: 'Website Settings',
            description: 'Manage branding and logo',
            href: route('admin.settings.index'),
            icon: 'settings',
            tint: 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        },
        {
            label: 'Add New User',
            description: 'Create a single account manually',
            href: route('admin.users.create'),
            icon: 'plus',
            tint: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300',
        },
    ];

    const hasSignups = signupsTrend.some((d) => d.count > 0);
    const hasReviewsTrend = reviewsTrend.some((d) => d.count > 0);
    const hasStatus = reviewsByStatus.some((d) => d.value > 0);
    const hasDecisions = screeningDecisions.some((d) => d.value > 0);
    const hasRoles = userRoles.some((d) => d.value > 0);

    const formatDate = (d) => {
        try {
            return new Date(d).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' });
        } catch {
            return 'N/A';
        }
    };

    return (
        <AdminLayout title="Dashboard">
            <Head title="Admin Dashboard" />

            <AnalyticsTabs active="admin.dashboard" />

            <div className="mb-6">
                <h2 className="text-xl font-semibold text-slate-900 dark:text-white">Welcome back</h2>
                <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">Here's how the platform is doing right now.</p>
            </div>

            {/* Stats Grid */}
            <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-6">
                {statCards.map((stat) => (
                    <div key={stat.label} className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-4 sm:p-5 transition-colors">
                        <div className={`w-10 h-10 rounded-lg flex items-center justify-center shrink-0 mb-3 ${stat.tint}`}>
                            <Icon name={stat.icon} className="w-5 h-5" />
                        </div>
                        <p className="text-xs font-medium text-slate-500 dark:text-slate-400">{stat.label}</p>
                        <p className="text-xl font-bold text-slate-900 dark:text-white mt-0.5">{stat.value.toLocaleString()}</p>
                    </div>
                ))}
            </div>

            {/* Charts */}
            <div className="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
                <ChartCard title="User Signups" subtitle="Last 30 days" className="lg:col-span-2 relative">
                    <EmptyChartNote show={!hasSignups} />
                    <ResponsiveContainer width="100%" height={220}>
                        <AreaChart data={signupsTrend} margin={{ left: -20, right: 8, top: 8 }}>
                            <defs>
                                <linearGradient id="signupsGradient" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="5%" stopColor="#6366f1" stopOpacity={0.35} />
                                    <stop offset="95%" stopColor="#6366f1" stopOpacity={0} />
                                </linearGradient>
                            </defs>
                            <CartesianGrid strokeDasharray="3 3" stroke="currentColor" className="text-slate-100 dark:text-white/5" vertical={false} />
                            <XAxis dataKey="date" tick={{ fontSize: 11, fill: '#94a3b8' }} interval={4} axisLine={false} tickLine={false} />
                            <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} width={28} />
                            <Tooltip content={<ChartTooltip />} />
                            <Area type="monotone" dataKey="count" name="Signups" stroke="#6366f1" strokeWidth={2} fill="url(#signupsGradient)" />
                        </AreaChart>
                    </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="User Roles" subtitle="Admin vs. regular users" className="relative">
                    <EmptyChartNote show={!hasRoles} />
                    <ResponsiveContainer width="100%" height={220}>
                        <PieChart>
                            <Tooltip content={<ChartTooltip />} />
                            <Pie data={userRoles} dataKey="value" nameKey="name" innerRadius={55} outerRadius={80} paddingAngle={3}>
                                {userRoles.map((entry, i) => (
                                    <Cell key={entry.name} fill={ROLE_COLORS[i % ROLE_COLORS.length]} stroke="none" />
                                ))}
                            </Pie>
                        </PieChart>
                    </ResponsiveContainer>
                    <div className="flex items-center justify-center gap-4 -mt-2">
                        {userRoles.map((r, i) => (
                            <div key={r.name} className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400">
                                <span className="w-2.5 h-2.5 rounded-full" style={{ background: ROLE_COLORS[i % ROLE_COLORS.length] }} />
                                {r.name} ({r.value})
                            </div>
                        ))}
                    </div>
                </ChartCard>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
                <ChartCard title="Reviews Created" subtitle="Last 30 days" className="lg:col-span-2 relative">
                    <EmptyChartNote show={!hasReviewsTrend} />
                    <ResponsiveContainer width="100%" height={200}>
                        <AreaChart data={reviewsTrend} margin={{ left: -20, right: 8, top: 8 }}>
                            <defs>
                                <linearGradient id="reviewsGradient" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="5%" stopColor="#10b981" stopOpacity={0.35} />
                                    <stop offset="95%" stopColor="#10b981" stopOpacity={0} />
                                </linearGradient>
                            </defs>
                            <CartesianGrid strokeDasharray="3 3" stroke="currentColor" className="text-slate-100 dark:text-white/5" vertical={false} />
                            <XAxis dataKey="date" tick={{ fontSize: 11, fill: '#94a3b8' }} interval={4} axisLine={false} tickLine={false} />
                            <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} width={28} />
                            <Tooltip content={<ChartTooltip />} />
                            <Area type="monotone" dataKey="count" name="Reviews" stroke="#10b981" strokeWidth={2} fill="url(#reviewsGradient)" />
                        </AreaChart>
                    </ResponsiveContainer>
                </ChartCard>

                <ChartCard title="Reviews by Status" className="relative">
                    <EmptyChartNote show={!hasStatus} />
                    <ResponsiveContainer width="100%" height={200}>
                        <BarChart data={reviewsByStatus} layout="vertical" margin={{ left: 8, right: 16 }}>
                            <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
                            <YAxis type="category" dataKey="name" width={70} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
                            <Tooltip content={<ChartTooltip />} cursor={{ fill: 'rgba(148,163,184,0.1)' }} />
                            <Bar dataKey="value" name="Reviews" radius={[0, 6, 6, 0]} barSize={16}>
                                {reviewsByStatus.map((entry) => (
                                    <Cell key={entry.name} fill={STATUS_COLORS[entry.name] ?? '#6366f1'} />
                                ))}
                            </Bar>
                        </BarChart>
                    </ResponsiveContainer>
                </ChartCard>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-8">
                <ChartCard title="Screening Decisions" subtitle="Across all reviews" className="relative">
                    <EmptyChartNote show={!hasDecisions} />
                    <ResponsiveContainer width="100%" height={200}>
                        <PieChart>
                            <Tooltip content={<ChartTooltip />} />
                            <Pie data={screeningDecisions} dataKey="value" nameKey="name" innerRadius={50} outerRadius={75} paddingAngle={3}>
                                {screeningDecisions.map((entry) => (
                                    <Cell key={entry.name} fill={DECISION_COLORS[entry.name] ?? '#6366f1'} stroke="none" />
                                ))}
                            </Pie>
                        </PieChart>
                    </ResponsiveContainer>
                    <div className="flex flex-wrap items-center justify-center gap-3 -mt-2">
                        {screeningDecisions.map((d) => (
                            <div key={d.name} className="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400">
                                <span className="w-2.5 h-2.5 rounded-full" style={{ background: DECISION_COLORS[d.name] ?? '#6366f1' }} />
                                {d.name} ({d.value})
                            </div>
                        ))}
                    </div>
                </ChartCard>

                <ChartCard title="Recent Signups">
                    {recentSignups.length === 0 ? (
                        <p className="text-xs text-slate-400 dark:text-slate-500 py-6 text-center">No users yet</p>
                    ) : (
                        <ul className="space-y-3">
                            {recentSignups.map((u) => (
                                <li key={u.id} className="flex items-center gap-3">
                                    <div className="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 flex items-center justify-center text-xs font-semibold shrink-0">
                                        {(u.name || '?').charAt(0).toUpperCase()}
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-medium text-slate-900 dark:text-white truncate">{u.name}</p>
                                        <p className="text-xs text-slate-500 dark:text-slate-400 truncate">{u.email}</p>
                                    </div>
                                    <span className="text-[11px] text-slate-400 dark:text-slate-500 shrink-0">{formatDate(u.created_at)}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </ChartCard>

                <ChartCard title="Top Reviewers" subtitle="By screening volume">
                    {topReviewers.length === 0 ? (
                        <p className="text-xs text-slate-400 dark:text-slate-500 py-6 text-center">No screenings yet</p>
                    ) : (
                        <ul className="space-y-3">
                            {topReviewers.map((r, i) => {
                                const max = topReviewers[0].total || 1;
                                return (
                                    <li key={`${r.name}-${i}`}>
                                        <div className="flex items-center justify-between text-xs mb-1">
                                            <span className="font-medium text-slate-700 dark:text-slate-300 truncate">{r.name}</span>
                                            <span className="text-slate-400 dark:text-slate-500 shrink-0 ml-2">{r.total}</span>
                                        </div>
                                        <div className="h-1.5 rounded-full bg-slate-100 dark:bg-white/10 overflow-hidden">
                                            <div
                                                className="h-full rounded-full bg-indigo-500 transition-all"
                                                style={{ width: `${Math.max(6, (r.total / max) * 100)}%` }}
                                            />
                                        </div>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </ChartCard>
            </div>

            {/* Quick Actions */}
            <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-6 sm:p-7 transition-colors">
                <h3 className="text-base font-semibold text-slate-900 dark:text-white mb-5">Quick actions</h3>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {quickActions.map((action) => (
                        <Link
                            key={action.label}
                            href={action.href}
                            className="group flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-gray-800 hover:border-indigo-300 dark:hover:border-indigo-500/40 hover:bg-indigo-50/40 dark:hover:bg-indigo-500/[0.06] transition-colors"
                        >
                            <div className={`w-11 h-11 rounded-lg flex items-center justify-center shrink-0 ${action.tint}`}>
                                <Icon name={action.icon} className="w-5 h-5" />
                            </div>
                            <div className="min-w-0 flex-1">
                                <p className="font-semibold text-slate-900 dark:text-white text-sm">{action.label}</p>
                                <p className="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{action.description}</p>
                            </div>
                            <Icon name="arrow" className="w-4 h-4 text-slate-300 dark:text-slate-600 group-hover:text-indigo-500 group-hover:translate-x-0.5 transition-all shrink-0" />
                        </Link>
                    ))}
                </div>
            </div>
        </AdminLayout>
    );
}

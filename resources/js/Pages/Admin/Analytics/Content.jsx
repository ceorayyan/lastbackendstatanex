import AdminLayout from '@/Layouts/AdminLayout';
import AnalyticsTabs from '@/Components/AnalyticsTabs';
import { Head } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Bar, BarChart, Cell, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';

const FORMAT_COLORS = ['#6366f1', '#10b981', '#f59e0b', '#f43f5e', '#0ea5e9', '#a855f7', '#84cc16', '#ec4899', '#14b8a6', '#f97316'];

function ChartTooltip({ active, payload, label }) {
    if (!active || !payload?.length) return null;
    const p = payload[0].payload;
    return (
        <div className="bg-white dark:bg-[#1a1a1a] border border-slate-200 dark:border-gray-700 rounded-lg shadow-lg px-3 py-2 text-xs">
            <p className="font-semibold text-slate-700 dark:text-slate-200 mb-1">{label}</p>
            <p className="text-slate-600 dark:text-slate-300">{p.value} upload{p.value !== 1 ? 's' : ''}</p>
            <p className="text-slate-400 dark:text-slate-500">{p.articles.toLocaleString()} articles</p>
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

export default function ContentAnalytics({ formatBreakdown, uploaderTable, totalUploadEvents, totalArticles, manualArticles }) {
    const [sortKey, setSortKey] = useState('uploads');
    const [sortDir, setSortDir] = useState('desc');
    const [search, setSearch] = useState('');

    const sortedRows = useMemo(() => {
        const filtered = uploaderTable.filter(
            (r) => r.uploader.toLowerCase().includes(search.toLowerCase()) || r.format.toLowerCase().includes(search.toLowerCase())
        );
        const dir = sortDir === 'asc' ? 1 : -1;
        return [...filtered].sort((a, b) => {
            if (typeof a[sortKey] === 'string') return a[sortKey].localeCompare(b[sortKey]) * dir;
            return (a[sortKey] - b[sortKey]) * dir;
        });
    }, [uploaderTable, sortKey, sortDir, search]);

    const handleSort = (key) => {
        if (sortKey === key) {
            setSortDir((d) => (d === 'asc' ? 'desc' : 'asc'));
        } else {
            setSortKey(key);
            setSortDir('desc');
        }
    };

    const sortIndicator = (key) => (sortKey === key ? <span className="ml-1 text-slate-400 dark:text-slate-500">{sortDir === 'asc' ? '↑' : '↓'}</span> : null);

    return (
        <AdminLayout title="Content & Files">
            <Head title="Content & Files" />
            <AnalyticsTabs active="admin.analytics.content" />

            <div className="mb-6">
                <h1 className="text-xl font-semibold text-slate-900 dark:text-white">Content &amp; Files</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">Which import formats get used, how often, and by whom.</p>
            </div>

            <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
                <StatCard label="Total Articles" value={totalArticles.toLocaleString()} />
                <StatCard label="Upload Events" value={totalUploadEvents} sub="Distinct file imports" />
                <StatCard label="Formats in Use" value={formatBreakdown.length} />
                <StatCard label="Manually Added / Legacy" value={manualArticles.toLocaleString()} sub="No source file recorded" />
            </div>

            <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-5 sm:p-6 mb-6 transition-colors">
                <h3 className="text-sm font-semibold text-slate-900 dark:text-white mb-0.5">Import Formats</h3>
                <p className="text-xs text-slate-500 dark:text-slate-400 mb-4">Number of upload events per file format</p>
                {formatBreakdown.length === 0 ? (
                    <p className="text-xs text-slate-400 dark:text-slate-500 py-10 text-center">No file imports recorded yet</p>
                ) : (
                    <ResponsiveContainer width="100%" height={Math.max(180, formatBreakdown.length * 34)}>
                        <BarChart data={formatBreakdown} layout="vertical" margin={{ left: 8, right: 24 }}>
                            <XAxis type="number" allowDecimals={false} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
                            <YAxis type="category" dataKey="name" width={60} tick={{ fontSize: 11, fill: '#94a3b8' }} axisLine={false} tickLine={false} />
                            <Tooltip content={<ChartTooltip />} cursor={{ fill: 'rgba(148,163,184,0.1)' }} />
                            <Bar dataKey="value" radius={[0, 6, 6, 0]} barSize={16}>
                                {formatBreakdown.map((entry, i) => (
                                    <Cell key={entry.name} fill={FORMAT_COLORS[i % FORMAT_COLORS.length]} />
                                ))}
                            </Bar>
                        </BarChart>
                    </ResponsiveContainer>
                )}
            </div>

            <div className="relative mb-4 max-w-sm">
                <span className="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500 pointer-events-none">
                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                    </svg>
                </span>
                <input
                    type="text"
                    placeholder="Search by uploader or format..."
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="w-full pl-10 pr-4 py-2.5 text-sm border border-slate-300 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 placeholder:text-slate-400 dark:placeholder:text-slate-600 bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white"
                />
            </div>

            <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden transition-colors">
                <table className="w-full border-collapse table-fixed">
                    <colgroup>
                        <col className="w-[40%]" />
                        <col className="w-[20%]" />
                        <col className="w-[20%]" />
                        <col className="w-[20%]" />
                    </colgroup>
                    <thead>
                        <tr className="border-b border-slate-200 dark:border-gray-800 bg-slate-50/80 dark:bg-white/5">
                            <th onClick={() => handleSort('uploader')} className="px-4 py-3 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer select-none hover:text-slate-800 dark:hover:text-slate-200">
                                Uploader {sortIndicator('uploader')}
                            </th>
                            <th onClick={() => handleSort('format')} className="px-4 py-3 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer select-none hover:text-slate-800 dark:hover:text-slate-200">
                                Format {sortIndicator('format')}
                            </th>
                            <th onClick={() => handleSort('uploads')} className="px-4 py-3 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer select-none hover:text-slate-800 dark:hover:text-slate-200">
                                Uploads {sortIndicator('uploads')}
                            </th>
                            <th onClick={() => handleSort('articles')} className="px-4 py-3 text-left text-[11px] font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer select-none hover:text-slate-800 dark:hover:text-slate-200">
                                Articles {sortIndicator('articles')}
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                        {sortedRows.length === 0 ? (
                            <tr>
                                <td colSpan={4} className="px-4 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No matching upload activity
                                </td>
                            </tr>
                        ) : (
                            sortedRows.map((r, i) => (
                                <tr key={`${r.uploader}-${r.format}-${i}`} className="hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors">
                                    <td className="px-4 py-3 text-sm text-slate-900 dark:text-white truncate">{r.uploader}</td>
                                    <td className="px-4 py-3">
                                        <span className="text-[11px] px-2 py-0.5 rounded-full font-semibold bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 uppercase">{r.format}</span>
                                    </td>
                                    <td className="px-4 py-3 text-sm text-slate-700 dark:text-slate-300">{r.uploads}</td>
                                    <td className="px-4 py-3 text-sm text-slate-700 dark:text-slate-300">{r.articles.toLocaleString()}</td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </AdminLayout>
    );
}

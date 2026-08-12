import { Link } from '@inertiajs/react';

const TABS = [
    { label: 'Overview', href: () => route('admin.dashboard'), match: 'admin.dashboard' },
    { label: 'User Analytics', href: () => route('admin.analytics.users'), match: 'admin.analytics.users' },
    { label: 'Content & Files', href: () => route('admin.analytics.content'), match: 'admin.analytics.content' },
];

export default function AnalyticsTabs({ active }) {
    return (
        <div className="flex items-center gap-1 mb-6 border-b border-slate-200 dark:border-gray-800 overflow-x-auto">
            {TABS.map((tab) => (
                <Link
                    key={tab.match}
                    href={tab.href()}
                    className={`px-3.5 py-2.5 text-sm font-medium whitespace-nowrap border-b-2 -mb-px transition-colors ${
                        active === tab.match
                            ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400'
                            : 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200'
                    }`}
                >
                    {tab.label}
                </Link>
            ))}
        </div>
    );
}

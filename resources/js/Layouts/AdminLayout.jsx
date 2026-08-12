import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Dropdown from '@/Components/Dropdown';
import ThemeToggle from '@/Components/ThemeToggle';

const icons = {
    dashboard: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 13.5l1.5-1.5m0 0l6-6 6 6m-12 0l1.5 1.5m9-1.5l1.5 1.5m-1.5-1.5v7.5a1.5 1.5 0 01-1.5 1.5h-3v-6h-3v6h-3a1.5 1.5 0 01-1.5-1.5V12" />
    ),
    users: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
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
    logout: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
    ),
    profile: (
        <path strokeLinecap="round" strokeLinejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.964 0a9 9 0 10-11.964 0m11.964 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />
    ),
    chevron: <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />,
    menu: <path strokeLinecap="round" strokeLinejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />,
    close: <path strokeLinecap="round" strokeLinejoin="round" d="M6 18L18 6M6 6l12 12" />,
    chartBar: <path strokeLinecap="round" strokeLinejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />,
    document: <path strokeLinecap="round" strokeLinejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />,
};

function Icon({ name, className = 'w-5 h-5' }) {
    return (
        <svg className={className} fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
            {icons[name]}
        </svg>
    );
}

export default function AdminLayout({ children, title }) {
    const user = usePage().props.auth.user;
    const [sidebarOpen, setSidebarOpen] = useState(false);

    const menuSections = [
        {
            label: 'Analytics',
            items: [
                { label: 'Overview', href: route('admin.dashboard'), icon: 'dashboard', active: route().current('admin.dashboard') },
                { label: 'User Analytics', href: route('admin.analytics.users'), icon: 'chartBar', active: route().current('admin.analytics.users') },
                { label: 'Content & Files', href: route('admin.analytics.content'), icon: 'document', active: route().current('admin.analytics.content') },
            ],
        },
        {
            label: 'Management',
            items: [
                { label: 'Users', href: route('admin.users.index'), icon: 'users', active: route().current('admin.users.*') && !route().current('admin.users.bulkImport') },
                { label: 'Bulk Import', href: route('admin.users.bulkImport'), icon: 'upload', active: route().current('admin.users.bulkImport') },
                { label: 'Settings', href: route('admin.settings.index'), icon: 'settings', active: route().current('admin.settings.*') },
            ],
        },
        {
            label: 'Engagement',
            items: [
                { label: 'Newsletter', href: route('admin.newsletter.index'), icon: 'document', active: route().current('admin.newsletter.*') },
                { label: 'Complaints', href: route('admin.complaints.index'), icon: 'chartBar', active: route().current('admin.complaints.*') },
            ],
        },
    ];

    return (
        <div className="min-h-screen bg-slate-50 dark:bg-[#0a0a0a] flex transition-colors">
            {/* Sidebar */}
            <aside
                className={`fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 dark:bg-[#111] flex flex-col transition-transform duration-300 ${
                    sidebarOpen ? 'translate-x-0' : '-translate-x-full'
                } lg:translate-x-0 lg:static lg:shrink-0`}
            >
                <div className="flex items-center justify-between h-16 px-5 border-b border-white/10">
                    <Link href={route('admin.dashboard')} className="flex items-center gap-2.5">
                        <div className="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center font-bold text-white text-sm shadow-md shadow-indigo-900/30">
                            S
                        </div>
                        <div className="flex flex-col leading-none">
                            <span className="font-semibold text-sm text-white">StataNex</span>
                            <span className="text-[11px] text-slate-400 tracking-wide">Admin Panel</span>
                        </div>
                    </Link>
                    <button
                        onClick={() => setSidebarOpen(false)}
                        className="lg:hidden text-slate-400 hover:text-white transition-colors"
                        aria-label="Close menu"
                    >
                        <Icon name="close" className="w-5 h-5" />
                    </button>
                </div>

                <nav className="flex-1 px-3 py-5 overflow-y-auto">
                    {menuSections.map((section) => (
                        <div key={section.label} className="mb-5 last:mb-0">
                            <p className="px-3.5 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">{section.label}</p>
                            <div className="space-y-1">
                                {section.items.map((item) => (
                                    <Link
                                        key={item.href}
                                        href={item.href}
                                        className={`flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition-colors ${
                                            item.active
                                                ? 'bg-indigo-600 text-white shadow-sm'
                                                : 'text-slate-300 hover:bg-white/5 hover:text-white'
                                        }`}
                                    >
                                        <Icon name={item.icon} className="w-5 h-5 shrink-0" />
                                        {item.label}
                                    </Link>
                                ))}
                            </div>
                        </div>
                    ))}
                </nav>

                <div className="p-4 border-t border-white/10">
                    <p className="text-[11px] text-slate-500 px-1">Signed in as</p>
                    <p className="text-sm text-slate-200 font-medium px-1 truncate">{user.name}</p>
                </div>
            </aside>

            {/* Mobile overlay */}
            {sidebarOpen && (
                <div className="fixed inset-0 z-40 bg-slate-900/50 lg:hidden" onClick={() => setSidebarOpen(false)} />
            )}

            {/* Main column */}
            <div className="flex-1 flex flex-col min-h-screen min-w-0">
                {/* Header */}
                <header className="sticky top-0 z-30 h-16 bg-white/90 dark:bg-[#111]/90 backdrop-blur border-b border-slate-200 dark:border-gray-800 flex items-center justify-between px-4 sm:px-6 lg:px-8 transition-colors">
                    <div className="flex items-center gap-3 min-w-0">
                        <button
                            onClick={() => setSidebarOpen(true)}
                            className="lg:hidden text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors"
                            aria-label="Open menu"
                        >
                            <Icon name="menu" className="w-6 h-6" />
                        </button>
                        <h1 className="text-lg font-semibold text-slate-900 dark:text-white truncate">{title || 'Admin'}</h1>
                    </div>

                    <div className="flex items-center gap-1.5">
                        <ThemeToggle />

                        <Dropdown>
                            <Dropdown.Trigger>
                                <button className="flex items-center gap-2.5 rounded-full pl-1 pr-2.5 py-1 hover:bg-slate-100 dark:hover:bg-white/10 transition-colors">
                                    <span className="w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 flex items-center justify-center text-sm font-semibold shrink-0">
                                        {user.name.charAt(0).toUpperCase()}
                                    </span>
                                    <span className="hidden sm:block text-sm font-medium text-slate-700 dark:text-slate-300 max-w-[10rem] truncate">
                                        {user.name}
                                    </span>
                                    <Icon name="chevron" className="w-4 h-4 text-slate-400" />
                                </button>
                            </Dropdown.Trigger>
                            <Dropdown.Content contentClasses="py-1 bg-white dark:bg-[#1a1a1a]">
                                <div className="px-4 py-2.5 border-b border-slate-100 dark:border-gray-800">
                                    <p className="text-sm font-medium text-slate-900 dark:text-white truncate">{user.name}</p>
                                    <p className="text-xs text-slate-500 dark:text-slate-400 truncate">{user.email}</p>
                                </div>
                                <Dropdown.Link href={route('profile.edit')} className="flex items-center gap-2 dark:text-slate-300 dark:hover:bg-white/5">
                                    <Icon name="profile" className="w-4 h-4 text-slate-400" />
                                    My Profile
                                </Dropdown.Link>
                                <Dropdown.Link href={route('logout')} method="post" as="button" className="flex items-center gap-2 text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/30">
                                    <Icon name="logout" className="w-4 h-4 text-red-500" />
                                    Log Out
                                </Dropdown.Link>
                            </Dropdown.Content>
                        </Dropdown>
                    </div>
                </header>

                {/* Page content */}
                <main className="flex-1 p-4 sm:p-6 lg:p-8">
                    <div className="max-w-7xl mx-auto">{children}</div>
                </main>
            </div>
        </div>
    );
}

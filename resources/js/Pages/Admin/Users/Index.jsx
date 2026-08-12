import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const ROLE_FILTERS = [
    { value: 'all', label: 'All roles' },
    { value: 'admin', label: 'Admin' },
    { value: 'user', label: 'User' },
];

const AVATAR_PALETTE = [
    'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300',
    'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
    'bg-amber-100 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300',
    'bg-rose-100 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
    'bg-sky-100 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300',
    'bg-violet-100 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300',
];

function avatarColor(name) {
    const code = (name || '?').charCodeAt(0) || 0;
    return AVATAR_PALETTE[code % AVATAR_PALETTE.length];
}

function EyeIcon({ open }) {
    return open ? (
        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
        </svg>
    ) : (
        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
            <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
    );
}

function CopyIcon() {
    return (
        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" d="M15.666 3.888A2.25 2.25 0 0013.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 01-.75.75H9a.75.75 0 01-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5A2.25 2.25 0 0118 21.75H6A2.25 2.25 0 013.75 19.5V6.257c0-1.108.806-2.057 1.907-2.185.639-.074 1.28-.135 1.927-.184" />
        </svg>
    );
}

function KebabIcon() {
    return (
        <svg className="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
            <circle cx="12" cy="5" r="1.5" />
            <circle cx="12" cy="12" r="1.5" />
            <circle cx="12" cy="19" r="1.5" />
        </svg>
    );
}

function PasswordCell({ password }) {
    const [revealed, setRevealed] = useState(false);
    const [copied, setCopied] = useState(false);

    if (!password) {
        return <span className="text-xs text-slate-400 dark:text-slate-600 italic">N/A</span>;
    }

    const handleCopy = async () => {
        try {
            await navigator.clipboard.writeText(password);
            setCopied(true);
            setTimeout(() => setCopied(false), 1500);
        } catch {
            // Clipboard API unavailable — ignore silently.
        }
    };

    return (
        <div className="flex items-center gap-1.5">
            <span className="font-mono text-xs text-slate-600 dark:text-slate-400 select-all truncate max-w-[6rem]">
                {revealed ? password : '••••••••'}
            </span>
            <button
                type="button"
                onClick={() => setRevealed((v) => !v)}
                className="text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 transition-colors shrink-0"
                title={revealed ? 'Hide password' : 'Reveal password'}
            >
                <EyeIcon open={revealed} />
            </button>
            <button
                type="button"
                onClick={handleCopy}
                className="text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 transition-colors shrink-0"
                title="Copy password"
            >
                {copied ? <span className="text-[10px] text-emerald-600 dark:text-emerald-400 font-semibold">✓</span> : <CopyIcon />}
            </button>
        </div>
    );
}

export default function AdminUsersIndex({ users, filters }) {
    const rows = users.data ?? [];

    const [deleteConfirm, setDeleteConfirm] = useState(null);
    const [selectedUsers, setSelectedUsers] = useState(new Set());
    const [bulkDeleteConfirm, setBulkDeleteConfirm] = useState(false);
    const [searchInput, setSearchInput] = useState(filters?.search ?? '');
    const [isLoading, setIsLoading] = useState(false);
    const [openActionsId, setOpenActionsId] = useState(null);
    const isFirstRender = useRef(true);

    // Debounced server-side search — resets to page 1 on every new query.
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
            route('admin.users.index'),
            {
                search: filters?.search ?? '',
                role: filters?.role ?? 'all',
                sort: filters?.sort ?? 'created_at',
                direction: filters?.direction ?? 'desc',
                ...overrides,
            },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                onFinish: () => setIsLoading(false),
            }
        );
    };

    const handleRoleChange = (role) => applyFilters({ role, page: 1 });

    const handleSort = (column) => {
        const direction = filters?.sort === column && filters?.direction === 'asc' ? 'desc' : 'asc';
        applyFilters({ sort: column, direction, page: 1 });
    };

    const sortIndicator = (column) => {
        if (filters?.sort !== column) return null;
        return <span className="ml-1 text-slate-400 dark:text-slate-500">{filters?.direction === 'asc' ? '↑' : '↓'}</span>;
    };

    const clearSearch = () => setSearchInput('');

    const handleSearchKeyDown = (e) => {
        if (e.key === 'Escape' && searchInput) {
            e.stopPropagation();
            clearSearch();
        }
    };

    const hasActiveFilters = Boolean(filters?.search) || (filters?.role && filters.role !== 'all');

    const clearAllFilters = () => {
        clearSearch();
        applyFilters({ search: '', role: 'all', page: 1 });
    };

    const handleDelete = (userId) => {
        router.delete(route('admin.users.destroy', userId), {
            preserveScroll: true,
            onSuccess: () => setDeleteConfirm(null),
        });
    };

    const handleBulkDelete = () => {
        if (selectedUsers.size === 0) return;
        selectedUsers.forEach((userId) => {
            router.delete(route('admin.users.destroy', userId), { preserveScroll: true });
        });
        setSelectedUsers(new Set());
        setBulkDeleteConfirm(false);
    };

    const toggleSelectUser = (userId) => {
        const next = new Set(selectedUsers);
        next.has(userId) ? next.delete(userId) : next.add(userId);
        setSelectedUsers(next);
    };

    const toggleSelectAll = () => {
        if (selectedUsers.size === rows.length) {
            setSelectedUsers(new Set());
        } else {
            setSelectedUsers(new Set(rows.map((u) => u.id)));
        }
    };

    const formatDate = (dateString) => {
        if (!dateString) return 'Never';
        const date = new Date(dateString);
        return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
    };

    const columns = [
        { key: 'name', label: 'User' },
        { key: 'role', label: 'Role' },
        { key: 'last_login_at', label: 'Last login' },
    ];

    return (
        <AdminLayout title="Manage Users">
            <Head title="Manage Users" />

            <div className="mb-6">
                <div className="flex flex-wrap justify-between items-center gap-4 mb-6">
                    <div>
                        <h1 className="text-xl font-semibold text-slate-900 dark:text-white">Users</h1>
                        <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">
                            {users.total} total &middot; showing {users.from ?? 0}&ndash;{users.to ?? 0}
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Link
                            href={route('admin.users.bulkImport')}
                            className="inline-flex items-center gap-2 bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-gray-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors shadow-sm"
                        >
                            Bulk Import
                        </Link>
                        <Link
                            href={route('admin.users.create')}
                            className="inline-flex items-center gap-2 bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-lg text-sm font-semibold transition-colors shadow-sm"
                        >
                            + Add User
                        </Link>
                    </div>
                </div>

                {/* Search + Filters — one segmented bar */}
                <div className="flex flex-col sm:flex-row sm:items-stretch gap-3 mb-4">
                    <div className="flex-1 flex items-stretch bg-white dark:bg-[#0d0d0d] border border-slate-300 dark:border-gray-700 rounded-lg overflow-hidden focus-within:ring-2 focus-within:ring-indigo-500/30 focus-within:border-indigo-400 transition-shadow">
                        <div className="relative flex-1">
                            <span className="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400 dark:text-slate-500 pointer-events-none">
                                {isLoading ? (
                                    <svg className="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                ) : (
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                                    </svg>
                                )}
                            </span>
                            <input
                                type="text"
                                placeholder="Search by name, email, or ID..."
                                value={searchInput}
                                onChange={(e) => setSearchInput(e.target.value)}
                                onKeyDown={handleSearchKeyDown}
                                className="w-full pl-10 pr-9 py-2.5 text-sm bg-transparent focus:outline-none placeholder:text-slate-400 dark:placeholder:text-slate-600 text-slate-900 dark:text-white"
                            />
                            {searchInput && (
                                <button
                                    type="button"
                                    onClick={clearSearch}
                                    aria-label="Clear search"
                                    className="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-200 transition-colors"
                                >
                                    <svg className="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            )}
                        </div>
                        <div className="w-px bg-slate-200 dark:bg-gray-700 my-2" />
                        <select
                            value={filters?.role ?? 'all'}
                            onChange={(e) => handleRoleChange(e.target.value)}
                            className="px-4 py-2.5 text-sm bg-transparent text-slate-700 dark:text-slate-300 font-medium focus:outline-none cursor-pointer shrink-0"
                        >
                            {ROLE_FILTERS.map((opt) => (
                                <option key={opt.value} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    {hasActiveFilters && (
                        <button
                            onClick={clearAllFilters}
                            className="inline-flex items-center gap-1.5 px-3.5 py-2.5 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 border border-slate-200 dark:border-gray-800 rounded-lg hover:bg-slate-50 dark:hover:bg-white/5 transition-colors shrink-0"
                        >
                            <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Clear filters
                        </button>
                    )}
                </div>

                {/* Bulk Actions Bar */}
                {selectedUsers.size > 0 && (
                    <div className="mb-4 bg-indigo-50 dark:bg-indigo-500/10 border border-indigo-200 dark:border-indigo-500/20 rounded-lg px-4 py-3 flex items-center justify-between">
                        <span className="text-sm text-indigo-900 dark:text-indigo-300 font-medium">
                            {selectedUsers.size} user{selectedUsers.size !== 1 ? 's' : ''} selected
                        </span>
                        <button
                            onClick={() => setBulkDeleteConfirm(true)}
                            className="bg-red-600 hover:bg-red-700 text-white px-3.5 py-1.5 rounded-md text-sm font-semibold transition-colors"
                        >
                            Delete Selected
                        </button>
                    </div>
                )}
            </div>

            {/* Users Table — fixed column widths so nothing needs to scroll horizontally */}
            <div className={`bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden transition-all duration-200 ${isLoading ? 'opacity-70' : 'opacity-100'}`}>
                <table className="w-full border-collapse table-fixed">
                    <colgroup>
                        <col className="w-10" />
                        <col className="w-[34%]" />
                        <col className="w-[13%]" />
                        <col className="w-[17%]" />
                        <col className="w-[20%]" />
                        <col className="w-12" />
                    </colgroup>
                    <thead>
                        <tr className="border-b border-slate-200 dark:border-gray-800 bg-slate-50/80 dark:bg-white/5">
                            <th className="px-4 py-3.5">
                                <input
                                    type="checkbox"
                                    checked={selectedUsers.size === rows.length && rows.length > 0}
                                    onChange={toggleSelectAll}
                                    className="w-4 h-4 rounded border-slate-300 dark:border-gray-600 text-indigo-600 cursor-pointer focus:ring-indigo-500/30"
                                />
                            </th>
                            {columns.map((col) => (
                                <th
                                    key={col.key}
                                    onClick={() => handleSort(col.key)}
                                    className="px-3 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider cursor-pointer select-none hover:text-slate-800 dark:hover:text-slate-200 whitespace-nowrap"
                                >
                                    {col.label}
                                    {sortIndicator(col.key)}
                                </th>
                            ))}
                            <th className="px-3 py-3.5 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Password</th>
                            <th className="px-3 py-3.5"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                        {rows.length > 0 ? (
                            rows.map((user) => (
                                <tr
                                    key={user.id}
                                    className={`hover:bg-slate-50/70 dark:hover:bg-white/5 transition-colors ${selectedUsers.has(user.id) ? 'bg-indigo-50/40 dark:bg-indigo-500/10' : ''}`}
                                >
                                    <td className="px-4 py-3">
                                        <input
                                            type="checkbox"
                                            checked={selectedUsers.has(user.id)}
                                            onChange={() => toggleSelectUser(user.id)}
                                            className="w-4 h-4 rounded border-slate-300 dark:border-gray-600 text-indigo-600 cursor-pointer focus:ring-indigo-500/30"
                                        />
                                    </td>
                                    <td className="px-3 py-3 min-w-0">
                                        <div className="flex items-center gap-2.5 min-w-0">
                                            <div className={`w-8 h-8 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 ${avatarColor(user.name)}`}>
                                                {(user.name || '?').charAt(0).toUpperCase()}
                                            </div>
                                            <div className="min-w-0">
                                                <p className="text-sm font-medium text-slate-900 dark:text-white truncate">{user.name}</p>
                                                <p className="text-xs text-slate-500 dark:text-slate-400 truncate">{user.email}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="px-3 py-3">
                                        <span
                                            className={`inline-flex px-2.5 py-1 rounded-full text-xs font-semibold ${
                                                user.role === 'admin' ? 'bg-indigo-600 text-white' : 'bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300'
                                            }`}
                                        >
                                            {user.role}
                                        </span>
                                    </td>
                                    <td className="px-3 py-3 text-sm text-slate-500 dark:text-slate-400 whitespace-nowrap">{formatDate(user.last_login_at)}</td>
                                    <td className="px-3 py-3">
                                        <PasswordCell password={user.plain_password} />
                                    </td>
                                    <td className="px-3 py-3 relative">
                                        <button
                                            onClick={() => setOpenActionsId(openActionsId === user.id ? null : user.id)}
                                            className="p-1.5 hover:bg-slate-100 dark:hover:bg-white/10 rounded-md transition-colors text-slate-500 dark:text-slate-400"
                                            aria-label="Row actions"
                                        >
                                            <KebabIcon />
                                        </button>
                                        {openActionsId === user.id && (
                                            <>
                                                <div className="fixed inset-0 z-10" onClick={() => setOpenActionsId(null)} />
                                                <div className="absolute right-2 top-full mt-1 w-36 bg-white dark:bg-[#1a1a1a] border border-slate-200 dark:border-gray-700 rounded-lg shadow-lg z-20 overflow-hidden">
                                                    <Link
                                                        href={route('admin.users.edit', user.id)}
                                                        className="flex items-center gap-2 w-full px-3 py-2 text-xs text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition-colors"
                                                        onClick={() => setOpenActionsId(null)}
                                                    >
                                                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                        Edit
                                                    </Link>
                                                    <button
                                                        onClick={() => { setOpenActionsId(null); setDeleteConfirm(user.id); }}
                                                        className="flex items-center gap-2 w-full px-3 py-2 text-xs text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                                                    >
                                                        <svg className="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                        Delete
                                                    </button>
                                                </div>
                                            </>
                                        )}
                                    </td>
                                </tr>
                            ))
                        ) : (
                            <tr>
                                <td colSpan="6" className="px-4 py-16 text-center">
                                    <div className="flex flex-col items-center gap-2 text-slate-400 dark:text-slate-600">
                                        <svg className="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                strokeLinecap="round"
                                                strokeLinejoin="round"
                                                strokeWidth={1.5}
                                                d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6 0a4 4 0 10-4-4"
                                            />
                                        </svg>
                                        <p className="text-sm font-medium text-slate-500 dark:text-slate-400">
                                            {hasActiveFilters ? 'No users match your search or filters' : 'No users found'}
                                        </p>
                                        {hasActiveFilters && (
                                            <button onClick={clearAllFilters} className="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline mt-1">
                                                Clear search &amp; filters
                                            </button>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>

                {/* Pagination */}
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

            {/* Delete Confirmation Modal */}
            {deleteConfirm && (
                <div className="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 px-4">
                    <div className="bg-white dark:bg-[#1a1a1a] rounded-xl shadow-xl p-6 max-w-sm w-full border border-transparent dark:border-gray-800">
                        <h3 className="text-lg font-bold text-slate-900 dark:text-white mb-2">Delete user?</h3>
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
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Bulk Delete Confirmation Modal */}
            {bulkDeleteConfirm && (
                <div className="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-50 px-4">
                    <div className="bg-white dark:bg-[#1a1a1a] rounded-xl shadow-xl p-6 max-w-sm w-full border border-transparent dark:border-gray-800">
                        <h3 className="text-lg font-bold text-slate-900 dark:text-white mb-2">
                            Delete {selectedUsers.size} user{selectedUsers.size !== 1 ? 's' : ''}?
                        </h3>
                        <p className="text-sm text-slate-500 dark:text-slate-400 mb-6">This action cannot be undone.</p>
                        <div className="flex gap-3 justify-end">
                            <button
                                onClick={() => setBulkDeleteConfirm(false)}
                                className="px-4 py-2 text-sm text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-white/10 hover:bg-slate-200 dark:hover:bg-white/20 rounded-lg font-semibold transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                onClick={handleBulkDelete}
                                className="px-4 py-2 text-sm bg-red-600 hover:bg-red-700 text-white rounded-lg font-semibold transition-colors"
                            >
                                Delete All
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}

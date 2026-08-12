import AdminLayout from '@/Layouts/AdminLayout';
import { Head } from '@inertiajs/react';
import { useState } from 'react';

export default function BulkImportUsers() {
    const [emailsText, setEmailsText] = useState('');
    const [sendEmails, setSendEmails] = useState(true);
    const [loading, setLoading] = useState(false);
    const [results, setResults] = useState(null);
    const [error, setError] = useState('');

    const handleImport = async (e) => {
        e.preventDefault();
        setError('');
        setResults(null);

        if (!emailsText.trim()) {
            setError('Please enter at least one email address');
            return;
        }

        setLoading(true);

        try {
            const apiUrl = import.meta.env.VITE_API_URL || '';
            const response = await fetch(`${apiUrl}/admin/users/bulk-import`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${localStorage.getItem('sanctum_token') || localStorage.getItem('auth_token')}`,
                },
                body: JSON.stringify({
                    emails: emailsText,
                    send_emails: sendEmails,
                }),
            });

            const data = await response.json();

            if (!response.ok) {
                setError(data.message || 'Failed to import users');
                return;
            }

            setResults(data.results);
            setEmailsText('');
        } catch (err) {
            setError('An error occurred during import. Please try again.');
            console.error(err);
        } finally {
            setLoading(false);
        }
    };

    const downloadResults = () => {
        if (!results) return;

        const csv = [
            ['Email', 'Name', 'Password', 'Status'],
            ...results.created.map((u) => [u.email, u.name, u.password, 'Created']),
            ...results.failed.map((u) => [u.email, '', '', `Failed: ${u.reason}`]),
            ...results.skipped.map((u) => [u.email, '', '', `Skipped: ${u.reason}`]),
        ];

        const csvContent = csv.map((row) => row.map((cell) => `"${cell}"`).join(',')).join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `bulk-import-results-${new Date().toISOString().split('T')[0]}.csv`;
        a.click();
        window.URL.revokeObjectURL(url);
    };

    return (
        <AdminLayout title="Bulk Import Users">
            <Head title="Bulk Import Users" />

            <div className="mb-6">
                <h1 className="text-xl font-semibold text-slate-900 dark:text-white">Bulk Import Users</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">Create many accounts at once from a list of email addresses.</p>
            </div>

            <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {/* Import Form */}
                <div className="lg:col-span-2">
                    <form onSubmit={handleImport} className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-6 sm:p-8 transition-colors">
                        <div className="mb-6">
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Email Addresses</label>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mb-3">
                                Enter one email per line, or separate with commas or semicolons. Maximum 500 emails.
                            </p>
                            <textarea
                                value={emailsText}
                                onChange={(e) => setEmailsText(e.target.value)}
                                placeholder={'user1@example.com\nuser2@example.com\nuser3@example.com'}
                                className="w-full h-48 px-4 py-3 rounded-lg border border-slate-300 dark:border-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 resize-none text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600"
                                disabled={loading}
                            />
                        </div>

                        <div className="mb-6">
                            <label className="flex items-center gap-3 cursor-pointer">
                                <input
                                    type="checkbox"
                                    checked={sendEmails}
                                    onChange={(e) => setSendEmails(e.target.checked)}
                                    disabled={loading}
                                    className="w-4 h-4 rounded border-slate-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500/30"
                                />
                                <span className="text-sm text-slate-700 dark:text-slate-300">Send welcome emails with credentials to new users</span>
                            </label>
                        </div>

                        {error && (
                            <div className="mb-6 p-4 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-200 dark:border-red-500/20">
                                <p className="text-sm text-red-700 dark:text-red-400">{error}</p>
                            </div>
                        )}

                        <button
                            type="submit"
                            disabled={loading}
                            className="w-full px-4 py-3 rounded-lg font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:bg-slate-300 disabled:cursor-not-allowed transition-colors"
                        >
                            {loading ? (
                                <span className="flex items-center justify-center gap-2">
                                    <svg className="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24">
                                        <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                                        <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                    Importing...
                                </span>
                            ) : (
                                'Import Users'
                            )}
                        </button>
                    </form>
                </div>

                {/* Info Panel */}
                <div className="space-y-4">
                    <div className="bg-white dark:bg-[#111] rounded-xl border border-slate-200 dark:border-gray-800 shadow-sm p-5 transition-colors">
                        <h3 className="font-semibold text-slate-900 dark:text-white mb-3 text-sm">Format examples</h3>
                        <div className="text-xs text-slate-600 dark:text-slate-400 space-y-2">
                            <p className="text-slate-500 dark:text-slate-400">One per line:</p>
                            <p className="bg-slate-50 dark:bg-[#0d0d0d] border border-slate-100 dark:border-gray-800 p-2.5 rounded-lg font-mono">
                                user1@example.com
                                <br />
                                user2@example.com
                            </p>
                            <p className="mt-3 text-slate-500 dark:text-slate-400">Comma-separated:</p>
                            <p className="bg-slate-50 dark:bg-[#0d0d0d] border border-slate-100 dark:border-gray-800 p-2.5 rounded-lg font-mono">user1@example.com, user2@example.com</p>
                        </div>
                    </div>

                    <div className="bg-indigo-50/60 dark:bg-indigo-500/[0.06] rounded-xl border border-indigo-100 dark:border-indigo-500/20 p-5">
                        <h3 className="font-semibold text-slate-900 dark:text-white mb-3 text-sm">What happens</h3>
                        <ul className="text-xs text-slate-700 dark:text-slate-300 space-y-2">
                            <li className="flex items-start gap-2">
                                <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                <span>Random passwords generated (letters &amp; numbers only, no symbols)</span>
                            </li>
                            <li className="flex items-start gap-2">
                                <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                <span>Users created with the "user" role</span>
                            </li>
                            <li className="flex items-start gap-2">
                                <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                <span>Welcome emails sent (optional)</span>
                            </li>
                            <li className="flex items-start gap-2">
                                <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                <span>Duplicate emails skipped</span>
                            </li>
                            <li className="flex items-start gap-2">
                                <span className="text-emerald-600 dark:text-emerald-400 mt-0.5">✓</span>
                                <span>Invalid emails reported</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {/* Results */}
            {results && (
                <div className="mt-6 bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 p-6 sm:p-8 transition-colors">
                    <div className="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <h2 className="text-lg font-semibold text-slate-900 dark:text-white">Import Results</h2>
                        <button
                            onClick={downloadResults}
                            className="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors"
                        >
                            Download CSV
                        </button>
                    </div>

                    <div className="grid grid-cols-3 gap-4 mb-6">
                        <div className="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-100 dark:border-emerald-500/20">
                            <p className="text-sm text-emerald-700 dark:text-emerald-400">Created</p>
                            <p className="text-3xl font-bold text-emerald-900 dark:text-emerald-300">{results.created.length}</p>
                        </div>
                        <div className="p-4 rounded-xl bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20">
                            <p className="text-sm text-red-700 dark:text-red-400">Failed</p>
                            <p className="text-3xl font-bold text-red-900 dark:text-red-300">{results.failed.length}</p>
                        </div>
                        <div className="p-4 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-100 dark:border-amber-500/20">
                            <p className="text-sm text-amber-700 dark:text-amber-400">Skipped</p>
                            <p className="text-3xl font-bold text-amber-900 dark:text-amber-300">{results.skipped.length}</p>
                        </div>
                    </div>

                    {/* Created Users */}
                    {results.created.length > 0 && (
                        <div className="mb-6">
                            <h3 className="font-semibold text-slate-900 dark:text-white mb-3 text-sm">Successfully Created ({results.created.length})</h3>
                            <div className="overflow-x-auto rounded-lg border border-slate-200 dark:border-gray-800">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="border-b border-slate-200 dark:border-gray-800 bg-slate-50 dark:bg-white/5">
                                            <th className="text-left py-2.5 px-3 text-slate-500 dark:text-slate-400 font-semibold text-xs uppercase tracking-wide">Email</th>
                                            <th className="text-left py-2.5 px-3 text-slate-500 dark:text-slate-400 font-semibold text-xs uppercase tracking-wide">Name</th>
                                            <th className="text-left py-2.5 px-3 text-slate-500 dark:text-slate-400 font-semibold text-xs uppercase tracking-wide">Password</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 dark:divide-gray-800">
                                        {results.created.map((user, idx) => (
                                            <tr key={idx} className="hover:bg-slate-50 dark:hover:bg-white/5">
                                                <td className="py-2.5 px-3 text-slate-900 dark:text-white">{user.email}</td>
                                                <td className="py-2.5 px-3 text-slate-600 dark:text-slate-400">{user.name}</td>
                                                <td className="py-2.5 px-3 font-mono text-xs text-slate-600 dark:text-slate-400">{user.password}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}

                    {/* Failed Users */}
                    {results.failed.length > 0 && (
                        <div className="mb-6">
                            <h3 className="font-semibold text-slate-900 dark:text-white mb-3 text-sm">Failed ({results.failed.length})</h3>
                            <div className="space-y-2">
                                {results.failed.map((item, idx) => (
                                    <div key={idx} className="p-3 rounded-lg bg-red-50 dark:bg-red-500/10 border border-red-100 dark:border-red-500/20">
                                        <p className="text-sm text-red-900 dark:text-red-300">
                                            <span className="font-mono">{item.email}</span> — {item.reason}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    {/* Skipped Users */}
                    {results.skipped.length > 0 && (
                        <div>
                            <h3 className="font-semibold text-slate-900 dark:text-white mb-3 text-sm">Skipped ({results.skipped.length})</h3>
                            <div className="space-y-2">
                                {results.skipped.map((item, idx) => (
                                    <div key={idx} className="p-3 rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-100 dark:border-amber-500/20">
                                        <p className="text-sm text-amber-900 dark:text-amber-300">
                                            <span className="font-mono">{item.email}</span> — {item.reason}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    <button
                        onClick={() => {
                            setResults(null);
                            setEmailsText('');
                        }}
                        className="w-full mt-6 px-4 py-3 rounded-lg font-semibold text-white bg-indigo-600 hover:bg-indigo-700 transition-colors"
                    >
                        Import More Users
                    </button>
                </div>
            )}
        </AdminLayout>
    );
}

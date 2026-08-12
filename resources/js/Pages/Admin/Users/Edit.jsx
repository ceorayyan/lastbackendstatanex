import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

function EyeToggle({ shown, onClick }) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300"
            tabIndex={-1}
        >
            {shown ? (
                <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                </svg>
            ) : (
                <svg className="w-4 h-4" fill="none" stroke="currentColor" strokeWidth={1.75} viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                    <path strokeLinecap="round" strokeLinejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            )}
        </button>
    );
}

export default function EditUser({ user }) {
    const { data, setData, put, errors, processing } = useForm({
        name: user.name,
        email: user.email,
        password: '',
        password_confirmation: '',
        role: user.role,
    });
    const [showPassword, setShowPassword] = useState(false);

    const handleSubmit = (e) => {
        e.preventDefault();
        put(route('admin.users.update', user.id));
    };

    return (
        <AdminLayout title="Edit User">
            <Head title="Edit User" />

            <div className="mb-6">
                <h1 className="text-xl font-semibold text-slate-900 dark:text-white">Edit User</h1>
                <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">Update details for {user.name}.</p>
            </div>

            <div className="max-w-2xl">
                <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden transition-colors">
                    <form onSubmit={handleSubmit} className="p-6 sm:p-8 space-y-6">
                        {/* Name */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Full Name</label>
                            <input
                                type="text"
                                value={data.name}
                                onChange={(e) => setData('name', e.target.value)}
                                placeholder="John Doe"
                                className={`w-full px-4 py-2.5 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600 ${
                                    errors.name ? 'border-red-400 dark:border-red-500' : 'border-slate-300 dark:border-gray-700'
                                }`}
                                required
                            />
                            {errors.name && <p className="text-red-600 dark:text-red-400 text-sm mt-1.5">{errors.name}</p>}
                        </div>

                        {/* Email */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Email Address</label>
                            <input
                                type="email"
                                value={data.email}
                                onChange={(e) => setData('email', e.target.value)}
                                placeholder="john@example.com"
                                className={`w-full px-4 py-2.5 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600 ${
                                    errors.email ? 'border-red-400 dark:border-red-500' : 'border-slate-300 dark:border-gray-700'
                                }`}
                                required
                            />
                            {errors.email && <p className="text-red-600 dark:text-red-400 text-sm mt-1.5">{errors.email}</p>}
                        </div>

                        {/* Password */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">
                                Password <span className="font-normal text-slate-400 dark:text-slate-500">(leave blank to keep current)</span>
                            </label>
                            <div className="relative">
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    placeholder="Letters and numbers only"
                                    className={`w-full px-4 py-2.5 pr-11 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm font-mono bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600 ${
                                        errors.password ? 'border-red-400 dark:border-red-500' : 'border-slate-300 dark:border-gray-700'
                                    }`}
                                />
                                <EyeToggle shown={showPassword} onClick={() => setShowPassword((v) => !v)} />
                            </div>
                            {errors.password && <p className="text-red-600 dark:text-red-400 text-sm mt-1.5">{errors.password}</p>}
                        </div>

                        {/* Confirm Password */}
                        {data.password && (
                            <div>
                                <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Confirm Password</label>
                                <input
                                    type={showPassword ? 'text' : 'password'}
                                    value={data.password_confirmation}
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    placeholder="Repeat password"
                                    className="w-full px-4 py-2.5 border border-slate-300 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm font-mono bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600"
                                />
                            </div>
                        )}

                        {/* Role */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Role</label>
                            <select
                                value={data.role}
                                onChange={(e) => setData('role', e.target.value)}
                                className={`w-full px-4 py-2.5 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white ${
                                    errors.role ? 'border-red-400 dark:border-red-500' : 'border-slate-300 dark:border-gray-700'
                                }`}
                            >
                                <option value="user">Regular User</option>
                                <option value="admin">Admin</option>
                            </select>
                            {errors.role && <p className="text-red-600 dark:text-red-400 text-sm mt-1.5">{errors.role}</p>}
                        </div>

                        {/* Action Buttons */}
                        <div className="flex gap-3 pt-6 border-t border-slate-200 dark:border-gray-800">
                            <button
                                type="submit"
                                disabled={processing}
                                className="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition-colors disabled:opacity-50"
                            >
                                {processing ? 'Updating...' : 'Update User'}
                            </button>
                            <Link
                                href={route('admin.users.index')}
                                className="bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-gray-700 hover:bg-slate-50 dark:hover:bg-white/5 text-slate-700 dark:text-slate-300 px-5 py-2.5 rounded-lg text-sm font-semibold transition-colors"
                            >
                                Cancel
                            </Link>
                        </div>
                    </form>
                </div>
            </div>
        </AdminLayout>
    );
}

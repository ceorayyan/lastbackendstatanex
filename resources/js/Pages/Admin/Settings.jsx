import AdminLayout from '@/Layouts/AdminLayout';
import { Head, useForm, router } from '@inertiajs/react';
import { useRef, useState } from 'react';

export default function AdminSettings({ settings: initialSettings }) {
    const fileInputRef = useRef(null);
    const [previewUrl, setPreviewUrl] = useState(null);
    const { data, setData, post, errors, processing, recentlySuccessful } = useForm({
        website_name: initialSettings?.website_name || 'StataNexus.Ai',
        logo: null,
        contact_email: initialSettings?.contact_email || '',
        contact_phone: initialSettings?.contact_phone || '',
        social_twitter: initialSettings?.social_twitter || '',
        social_linkedin: initialSettings?.social_linkedin || '',
        social_facebook: initialSettings?.social_facebook || '',
        social_instagram: initialSettings?.social_instagram || '',
        social_github: initialSettings?.social_github || '',
    });

    const handleLogoChange = (e) => {
        const file = e.target.files?.[0];
        if (file) {
            setData('logo', file);
            const reader = new FileReader();
            reader.onloadend = () => {
                setPreviewUrl(reader.result);
            };
            reader.readAsDataURL(file);
        }
    };

    const handleRemoveLogo = () => {
        if (confirm('Are you sure you want to remove the logo?')) {
            router.post(route('admin.settings.removeLogo'));
        }
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('website_name', data.website_name);
        if (data.logo) {
            formData.append('logo', data.logo);
        }
        formData.append('contact_email', data.contact_email);
        formData.append('contact_phone', data.contact_phone);
        formData.append('social_twitter', data.social_twitter);
        formData.append('social_linkedin', data.social_linkedin);
        formData.append('social_facebook', data.social_facebook);
        formData.append('social_instagram', data.social_instagram);
        formData.append('social_github', data.social_github);

        post(route('admin.settings.update'), {
            data: formData,
            forceFormData: true,
            onSuccess: () => {
                setPreviewUrl(null);
            },
        });
    };

    const currentLogoUrl = previewUrl || initialSettings?.logo_url;

    return (
        <AdminLayout title="Website Settings">
            <Head title="Website Settings" />

            <div className="mb-6">
                <h2 className="text-xl font-semibold text-slate-900 dark:text-white">Branding</h2>
                <p className="text-sm text-slate-500 dark:text-slate-400 mt-1">Control how your site name and logo appear across the app.</p>
            </div>

            <div className="max-w-2xl">
                <div className="bg-white dark:bg-[#111] rounded-xl shadow-sm border border-slate-200 dark:border-gray-800 overflow-hidden transition-colors">
                    <form onSubmit={handleSubmit} className="p-6 sm:p-8 space-y-7">
                        {/* Website Name */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Website Name</label>
                            <input
                                type="text"
                                value={data.website_name}
                                onChange={(e) => setData('website_name', e.target.value)}
                                placeholder="Enter website name"
                                className={`w-full px-4 py-2.5 border rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600 ${
                                    errors.website_name ? 'border-red-400 dark:border-red-500' : 'border-slate-300 dark:border-gray-700'
                                }`}
                                required
                            />
                            {errors.website_name && <p className="text-red-600 dark:text-red-400 text-sm mt-1.5">{errors.website_name}</p>}
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-1.5">
                                This name appears in the header and throughout the application.
                            </p>
                        </div>

                        {/* Logo Section */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Website Logo</label>

                            <div className="mb-4 p-4 bg-slate-50 dark:bg-[#0d0d0d] border border-slate-200 dark:border-gray-800 rounded-lg">
                                <p className="text-xs text-slate-500 dark:text-slate-400 mb-3 font-medium uppercase tracking-wide">Preview</p>
                                <div className="flex items-center gap-4">
                                    {currentLogoUrl ? (
                                        <>
                                            <img
                                                src={currentLogoUrl}
                                                alt="Logo preview"
                                                className="h-16 w-16 object-contain rounded-lg border border-slate-200 dark:border-gray-700 bg-white"
                                                onError={(e) => {
                                                    e.target.style.display = 'none';
                                                    e.target.nextElementSibling.style.display = 'flex';
                                                }}
                                            />
                                            <div
                                                className="w-16 h-16 bg-indigo-600 text-white rounded-lg items-center justify-center font-bold text-lg"
                                                style={{ display: 'none' }}
                                            >
                                                {data.website_name.charAt(0).toUpperCase()}
                                            </div>
                                            <div className="flex-1">
                                                <p className="text-sm font-medium text-slate-900 dark:text-white">Image Logo</p>
                                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                                    {previewUrl ? 'New logo (not saved yet)' : 'Current logo'}
                                                </p>
                                            </div>
                                            {initialSettings?.logo_url && !previewUrl && (
                                                <button
                                                    type="button"
                                                    onClick={handleRemoveLogo}
                                                    className="px-3 py-1.5 text-xs font-medium bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 rounded-md hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors"
                                                >
                                                    Remove
                                                </button>
                                            )}
                                        </>
                                    ) : (
                                        <div className="flex items-center gap-3">
                                            <div className="w-16 h-16 bg-indigo-600 text-white rounded-lg flex items-center justify-center font-bold text-lg">
                                                {data.website_name.charAt(0).toUpperCase()}
                                            </div>
                                            <div>
                                                <p className="text-sm font-medium text-slate-900 dark:text-white">Text Logo</p>
                                                <p className="text-xs text-slate-500 dark:text-slate-400">No image uploaded yet</p>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            </div>

                            <input
                                ref={fileInputRef}
                                type="file"
                                accept="image/png,image/jpeg,image/jpg,image/gif,image/webp"
                                onChange={handleLogoChange}
                                className="block w-full text-sm text-slate-600 dark:text-slate-400
                                    file:mr-4 file:py-2.5 file:px-4
                                    file:rounded-lg file:border-0
                                    file:text-sm file:font-semibold
                                    file:bg-indigo-600 file:text-white
                                    hover:file:bg-indigo-700
                                    cursor-pointer"
                            />
                            <p className="text-xs text-slate-500 dark:text-slate-400 mt-2">Supported formats: PNG, JPEG, JPG, GIF, WebP (max 5MB).</p>
                            {errors.logo && <p className="text-red-600 dark:text-red-400 text-sm mt-1.5">{errors.logo}</p>}
                        </div>

                        {/* Header Preview */}
                        <div>
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-2">Header Preview</label>
                            <div className="p-4 bg-slate-50 dark:bg-[#0d0d0d] border border-slate-200 dark:border-gray-800 rounded-lg flex items-center gap-3">
                                {currentLogoUrl ? (
                                    <img
                                        src={currentLogoUrl}
                                        alt="Logo preview"
                                        className="h-8 w-8 object-contain rounded"
                                        onError={(e) => {
                                            e.target.style.display = 'none';
                                            e.target.nextElementSibling.style.display = 'flex';
                                        }}
                                    />
                                ) : null}
                                <div
                                    className="w-8 h-8 bg-indigo-600 text-white rounded flex items-center justify-center font-bold text-xs"
                                    style={{ display: currentLogoUrl ? 'none' : 'flex' }}
                                >
                                    {data.website_name.charAt(0).toUpperCase()}
                                </div>
                                <span className="font-semibold text-slate-900 dark:text-white text-sm">{data.website_name}</span>
                            </div>
                        </div>

                        {/* Contact & Social Links */}
                        <div className="pt-6 border-t border-slate-200 dark:border-gray-800">
                            <label className="block text-sm font-semibold text-slate-900 dark:text-white mb-1">Contact &amp; Social Links</label>
                            <p className="text-xs text-slate-500 dark:text-slate-400 mb-4">
                                Shown in the footer across the public site. Leave a field blank to hide that link.
                            </p>

                            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Contact Email</label>
                                    <input
                                        type="email"
                                        value={data.contact_email}
                                        onChange={(e) => setData('contact_email', e.target.value)}
                                        placeholder="support@statanex.ai"
                                        className="w-full px-3.5 py-2 border border-slate-300 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600"
                                    />
                                    {errors.contact_email && <p className="text-red-600 dark:text-red-400 text-xs mt-1">{errors.contact_email}</p>}
                                </div>
                                <div>
                                    <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">Contact Phone</label>
                                    <input
                                        type="text"
                                        value={data.contact_phone}
                                        onChange={(e) => setData('contact_phone', e.target.value)}
                                        placeholder="+92 327 230 9847"
                                        className="w-full px-3.5 py-2 border border-slate-300 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600"
                                    />
                                    {errors.contact_phone && <p className="text-red-600 dark:text-red-400 text-xs mt-1">{errors.contact_phone}</p>}
                                </div>
                                {[
                                    { key: 'social_twitter', label: 'Twitter / X URL', placeholder: 'https://twitter.com/yourhandle' },
                                    { key: 'social_linkedin', label: 'LinkedIn URL', placeholder: 'https://linkedin.com/company/yourorg' },
                                    { key: 'social_facebook', label: 'Facebook URL', placeholder: 'https://facebook.com/yourpage' },
                                    { key: 'social_instagram', label: 'Instagram URL', placeholder: 'https://instagram.com/yourhandle' },
                                    { key: 'social_github', label: 'GitHub URL', placeholder: 'https://github.com/yourorg' },
                                ].map((field) => (
                                    <div key={field.key}>
                                        <label className="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">{field.label}</label>
                                        <input
                                            type="url"
                                            value={data[field.key]}
                                            onChange={(e) => setData(field.key, e.target.value)}
                                            placeholder={field.placeholder}
                                            className="w-full px-3.5 py-2 border border-slate-300 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-400 text-sm bg-white dark:bg-[#0d0d0d] text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-600"
                                        />
                                        {errors[field.key] && <p className="text-red-600 dark:text-red-400 text-xs mt-1">{errors[field.key]}</p>}
                                    </div>
                                ))}
                            </div>
                        </div>

                        {/* Action Buttons */}
                        <div className="flex items-center gap-3 pt-6 border-t border-slate-200 dark:border-gray-800">
                            <button
                                type="submit"
                                disabled={processing}
                                className="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-lg text-sm font-semibold transition-colors disabled:opacity-50"
                            >
                                {processing ? 'Saving...' : 'Save Changes'}
                            </button>
                            <button
                                type="button"
                                onClick={() => window.history.back()}
                                className="bg-white dark:bg-[#1a1a1a] border border-slate-300 dark:border-gray-700 hover:bg-slate-50 dark:hover:bg-white/5 text-slate-700 dark:text-slate-300 px-5 py-2.5 rounded-lg text-sm font-semibold transition-colors"
                            >
                                Cancel
                            </button>
                            {recentlySuccessful && <span className="text-sm text-emerald-600 dark:text-emerald-400 font-medium">Saved</span>}
                        </div>
                    </form>
                </div>
            </div>
        </AdminLayout>
    );
}

<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/clear-cache', function () {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('route:clear');
            Artisan::call('view:clear');

            return 'cache cleared successfully';
        } catch (\Exception $e) {
            return 'Error Clearing cache: '.$e->getMessage();
        }
    });

// Fix storage folders and permissions
Route::get('/fix-storage-folders', function () {
    $folders = [
        storage_path('framework/sessions'),
        storage_path('framework/cache'),
        storage_path('framework/views'),
        storage_path('logs'),
        storage_path('app/public'),
        storage_path('app/public/fulltext'),
    ];

    $output = '';
    foreach ($folders as $folder) {
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
            $output .= "✅ Created: {$folder}\n";
        } else {
            $output .= "✅ Exists: {$folder}\n";
        }
    }

    return '<pre>' . $output . '</pre>';
});

// DEBUG: List and download all PDFs
Route::get('/debug-pdfs', function () {
    $fulltextPath = storage_path('app/public/fulltext');

    if (!is_dir($fulltextPath)) {
        return '<p style="font-family:monospace;color:red">❌ Folder not found: ' . $fulltextPath . '</p>';
    }

    $files = array_values(array_diff(scandir($fulltextPath), ['.', '..']));

    $html = '<!DOCTYPE html><html><head><meta charset="UTF-8">
    <title>Debug PDFs</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: monospace; background: #0f0f0f; color: #e0e0e0; display: flex; height: 100vh; overflow: hidden; }
        /* Left panel */
        #sidebar { width: 380px; min-width: 280px; display: flex; flex-direction: column; border-right: 1px solid #222; }
        #sidebar-header { padding: 16px 20px; border-bottom: 1px solid #222; background: #111; }
        h2 { color: #4ade80; font-size: 15px; margin-bottom: 4px; }
        .count { color: #94a3b8; font-size: 12px; }
        .btn-all { display:inline-block; margin: 12px 20px 0; padding:8px 14px; background:#1a5f7a; color:#fff; text-decoration:none; border-radius:6px; font-size:12px; }
        #file-list { flex: 1; overflow-y: auto; }
        .file-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 16px; border-bottom: 1px solid #1a1a1a; cursor: pointer; gap: 8px; }
        .file-row:hover { background: #1a1a1a; }
        .file-row.active { background: #0d2d3a; border-left: 3px solid #1a5f7a; }
        .file-name { font-size: 11px; color: #cbd5e1; word-break: break-all; flex: 1; }
        .file-size { font-size: 10px; color: #64748b; white-space: nowrap; }
        .btn-dl { padding: 4px 10px; background: #1a5f7a; color: #fff; border-radius: 5px; text-decoration: none; font-size: 11px; white-space: nowrap; }
        .btn-dl:hover { background: #155068; }
        /* Right panel - PDF viewer */
        #viewer { flex: 1; display: flex; flex-direction: column; background: #1a1a1a; }
        #viewer-header { padding: 12px 20px; background: #111; border-bottom: 1px solid #222; font-size: 12px; color: #94a3b8; }
        #viewer-header span { color: #e0e0e0; }
        #pdf-frame { flex: 1; border: none; width: 100%; }
        #placeholder { flex: 1; display: flex; align-items: center; justify-content: center; color: #374151; font-size: 14px; }
    </style></head><body>';

    $html .= '<div id="sidebar">
        <div id="sidebar-header">
            <h2>🗂 PDF Debug Panel</h2>
            <p class="count">Found <strong>' . count($files) . '</strong> PDF(s)</p>
        </div>';

    if (count($files) > 0) {
        $html .= '<a class="btn-all" href="' . url('/debug-pdfs-zip') . '">⬇ Download All as ZIP</a>';
        $html .= '<div id="file-list">';
        foreach ($files as $i => $file) {
            $filePath = $fulltextPath . '/' . $file;
            $size     = round(filesize($filePath) / 1024, 1) . ' KB';
            $viewUrl  = url('/debug-pdfs-view?file=' . urlencode($file));
            $dlUrl    = url('/debug-pdfs-download?file=' . urlencode($file));
            $html .= "<div class='file-row' onclick=\"viewPdf('{$viewUrl}', '{$file}', this)\">
                <span class='file-name'>" . ($i + 1) . ". {$file}</span>
                <span class='file-size'>{$size}</span>
                <a class='btn-dl' href='{$dlUrl}' onclick='event.stopPropagation()'>⬇</a>
            </div>";
        }
        $html .= '</div>';
    } else {
        $html .= '<p style="padding:20px;color:#f87171">No PDF files found.</p>';
    }

    $html .= '</div>
    <div id="viewer">
        <div id="viewer-header">👁 Viewer — <span id="current-file">click a file to preview</span></div>
        <div id="placeholder">← Select a PDF from the list</div>
        <iframe id="pdf-frame" style="display:none"></iframe>
    </div>
    <script>
        function viewPdf(url, name, el) {
            document.querySelectorAll(".file-row").forEach(r => r.classList.remove("active"));
            el.classList.add("active");
            document.getElementById("current-file").textContent = name;
            var frame = document.getElementById("pdf-frame");
            var placeholder = document.getElementById("placeholder");
            frame.src = url;
            frame.style.display = "block";
            placeholder.style.display = "none";
        }
    </script>
    </body></html>';
    return $html;
});

// DEBUG: View single PDF inline in browser
Route::get('/debug-pdfs-view', function (\Illuminate\Http\Request $request) {
    $file = basename($request->query('file', ''));
    if (!$file || !preg_match('/^[a-zA-Z0-9_\-\.]+\.pdf$/i', $file)) {
        abort(400, 'Invalid filename');
    }
    $path = storage_path('app/public/articles/fulltext/' . $file);
    if (!file_exists($path)) {
        abort(404, 'File not found: ' . $path);
    }
    return response()->file($path, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'inline; filename="' . $file . '"',
    ]);
});

// DEBUG: Download single PDF
Route::get('/debug-pdfs-download', function (\Illuminate\Http\Request $request) {
    $file = $request->query('file');
    if (!$file) {
        abort(400, 'No file specified');
    }
    // Strip any path traversal — only allow filename, no slashes or dots tricks
    $file = basename($file);
    if (!preg_match('/^[a-zA-Z0-9_\-\.]+\.pdf$/i', $file)) {
        abort(400, 'Invalid filename: ' . $file);
    }
    $path = storage_path('app/public/articles/fulltext/' . $file);
    if (!file_exists($path)) {
        abort(404, 'File not found: ' . $path);
    }
    return response()->download($path, $file, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="' . $file . '"',
    ]);
});

// DEBUG: Download all PDFs as ZIP
Route::get('/debug-pdfs-zip', function () {
    $fulltextPath = storage_path('app/public/fulltext');
    if (!is_dir($fulltextPath)) {
        abort(404, 'Folder not found');
    }

    $files = array_values(array_diff(scandir($fulltextPath), ['.', '..']));
    if (count($files) === 0) {
        return response('No files to zip', 404);
    }

    if (!class_exists('ZipArchive')) {
        return response('ZipArchive not available on this server. Download files individually.', 500);
    }

    $zipPath = sys_get_temp_dir() . '/fulltext_pdfs_' . time() . '.zip';
    $zip = new \ZipArchive();
    $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
    foreach ($files as $file) {
        $zip->addFile($fulltextPath . '/' . $file, $file);
    }
    $zip->close();

    return response()->download($zipPath, 'fulltext_pdfs.zip')->deleteFileAfterSend(true);
});

// Storage diagnostic + auto-fix route
Route::get('/check-storage', function () {
    $output = '<h2 style="font-family:monospace">🔍 Storage Diagnostic</h2><pre style="font-family:monospace;font-size:14px;line-height:1.8">';

    // 1. Check symlink
    $symlinkPath = public_path('storage');
    $symlinkExists = file_exists($symlinkPath);
    $isLink = is_link($symlinkPath);
    $output .= "1. public/storage symlink:\n";
    $output .= "   Path:    {$symlinkPath}\n";
    $output .= "   Exists:  " . ($symlinkExists ? '✅ YES' : '❌ NO') . "\n";
    $output .= "   Is link: " . ($isLink ? '✅ YES' : '❌ NO (it is a real folder or missing)') . "\n";
    if ($isLink) {
        $output .= "   Target:  " . readlink($symlinkPath) . "\n";
    }

    // 2. Check storage/app/public folder
    $storagePath = storage_path('app/public');
    $output .= "\n2. storage/app/public folder:\n";
    $output .= "   Path:   {$storagePath}\n";
    $output .= "   Exists: " . (is_dir($storagePath) ? '✅ YES' : '❌ NO') . "\n";

    // 3. Check articles/fulltext folder
    $fulltextPath = storage_path('app/public/fulltext');
    $output .= "\n3. articles/fulltext folder:\n";
    $output .= "   Path:   {$fulltextPath}\n";
    $output .= "   Exists: " . (is_dir($fulltextPath) ? '✅ YES' : '❌ NO') . "\n";
    if (is_dir($fulltextPath)) {
        $files = scandir($fulltextPath);
        $files = array_diff($files, ['.', '..']);
        $output .= "   Files:  " . count($files) . " PDF(s) found\n";
        foreach (array_slice($files, 0, 5) as $f) {
            $output .= "     - {$f}\n";
        }
        if (count($files) > 5) {
            $output .= "     ... and " . (count($files) - 5) . " more\n";
        }
    }

    // 4. Auto-fix: create symlink if missing
    $output .= "\n4. Auto-fix symlink:\n";
    if (!$symlinkExists) {
        try {
            \Artisan::call('storage:link');
            $output .= "   ✅ storage:link ran successfully!\n";
            $output .= "   " . \Artisan::output() . "\n";
        } catch (\Exception $e) {
            $output .= "   ❌ Failed: " . $e->getMessage() . "\n";
        }
    } else {
        $output .= "   ✅ Symlink already exists — no action needed\n";
    }

    // 5. Test a real URL
    $output .= "\n5. Test URL format:\n";
    $appUrl = config('app.url');
    $output .= "   APP_URL: {$appUrl}\n";
    $output .= "   Sample PDF URL: {$appUrl}/storage/articles/fulltext/example.pdf\n";

    $output .= '</pre>';
    return $output;
});

// Fix storage: delete fake folder and create proper symlink
Route::get('/fix-storage', function () {
    $output = '<h2 style="font-family:monospace">🔧 Storage Fix</h2><pre style="font-family:monospace;font-size:14px;line-height:1.8">';

    $symlinkPath = public_path('storage');
    $targetPath  = storage_path('app/public');

    // Step 1: Check current state
    $isLink      = is_link($symlinkPath);
    $isRealDir   = !$isLink && is_dir($symlinkPath);
    $output .= "Target: {$targetPath}\n";
    $output .= "Link:   {$symlinkPath}\n\n";

    // Step 2: Remove the real folder if it exists (not a symlink)
    if ($isRealDir) {
        $output .= "⚠️  public/storage is a real folder — removing it...\n";
        // Only remove if it's empty or contains no important files
        $files = array_diff(scandir($symlinkPath), ['.', '..']);
        if (count($files) === 0) {
            rmdir($symlinkPath);
            $output .= "✅ Empty folder removed.\n";
        } else {
            // Has files — rename it instead of deleting
            $backup = $symlinkPath . '_backup_' . time();
            rename($symlinkPath, $backup);
            $output .= "✅ Folder had " . count($files) . " item(s) — renamed to: {$backup}\n";
        }
    } elseif ($isLink) {
        $output .= "ℹ️  Already a symlink pointing to: " . readlink($symlinkPath) . "\n";
    }

    // Step 3: Create the symlink
    if (!file_exists($symlinkPath)) {
        if (symlink($targetPath, $symlinkPath)) {
            $output .= "✅ Symlink created: public/storage → {$targetPath}\n";
        } else {
            $output .= "❌ Failed to create symlink. Check folder permissions.\n";
        }
    }

    // Step 4: Verify
    $output .= "\n--- Verification ---\n";
    $output .= "Is symlink: " . (is_link($symlinkPath) ? '✅ YES' : '❌ NO') . "\n";
    if (is_link($symlinkPath)) {
        $output .= "Points to:  " . readlink($symlinkPath) . "\n";
    }

    // Step 5: Test file access
    $fulltextPath = storage_path('app/public/fulltext');
    if (is_dir($fulltextPath)) {
        $files = array_diff(scandir($fulltextPath), ['.', '..']);
        $output .= "PDF files:  " . count($files) . " found in storage\n";
        if (count($files) > 0) {
            $first = array_values($files)[0];
            $appUrl = rtrim(config('app.url'), '/');
            // Remove /public from APP_URL for storage URLs
            $baseUrl = str_replace('/public', '', $appUrl);
            $output .= "\nTest this URL in your browser:\n";
            $output .= "  {$baseUrl}/storage/articles/fulltext/{$first}\n";
        }
    }

    $output .= '</pre>';
    return $output;
});

// One-time admin seed route — visit once then it auto-disables if user exists
Route::get('/seed-admin', function () {
    $existing = \App\Models\User::where('email', 'admin@gmail.com')->first();
    if ($existing) {
        return '✅ Admin user already exists. Email: admin@gmail.com';
    }
    \Artisan::call('db:seed', ['--class' => 'AdminUserSeeder', '--force' => true]);
    $user = \App\Models\User::where('email', 'admin@gmail.com')->first();
    if ($user) {
        return '✅ Admin user created successfully!<br>Email: admin@gmail.com<br>Password: admin12345';
    }
    return '❌ Failed to create admin user. Check logs.';
});

// One-time password reset for admin
Route::get('/fix-admin', function () {
    $user = \App\Models\User::where('email', 'admin@gmail.com')->first();
    if (!$user) {
        return '❌ Admin user not found.';
    }
    $user->password = \Illuminate\Support\Facades\Hash::make('admin12345');
    $user->save();
    // Verify it works
    $ok = \Illuminate\Support\Facades\Hash::check('admin12345', $user->fresh()->password);
    return $ok
        ? '✅ Password reset successfully! Login with admin@gmail.com / admin12345'
        : '❌ Password was saved but verification failed. Check DB.';
});
    
     // Temporary routes - production mein hamesha hatana!
    Route::get('/run-build-clear', function () {
        Artisan::call('config:clear');
        Artisan::call('cache:clear');
        Artisan::call('view:clear');
        Artisan::call('route:clear');
        Artisan::call('optimize:clear');

        return 'Cache cleared successfully! ✅<br><br>'.
            'Ab apne local machine par:<br>'.
            '1. npm run build chalao<br>'.
            '2. public/build folder upload karo CPanel par<br>'.
            '3. public/hot file delete karo (agar hai)<br>'.
            '4. Phir browser cache clear karo (Ctrl+Shift+Delete)';
    });

    // Hot file delete karne ke liye
    Route::get('/remove-hot-file', function () {
        $hotFile = public_path('hot');

        if (file_exists($hotFile)) {
            unlink($hotFile);

            return 'Hot file deleted successfully! ✅<br>Ab browser cache clear karo aur page refresh karo.';
        }

        return 'Hot file already deleted! ✅';
    });
    
    
      // Build files check karne ke liye
    Route::get('/check-build', function () {
        $manifestPath = public_path('build/manifest.json');
        $hotPath = public_path('hot');

        $output = '<h2>Build Status Check:</h2>';
        $output .= '<strong>1. Manifest file:</strong> '.(file_exists($manifestPath) ? '✅ EXISTS' : '❌ NOT FOUND').'<br>';
        $output .= '<strong>2. Hot file:</strong> '.(file_exists($hotPath) ? '❌ EXISTS (DELETE IT!)' : '✅ DELETED').'<br>';
        $output .= '<strong>3. APP_ENV:</strong> '.config('app.env').'<br>';
        $output .= '<strong>4. APP_DEBUG:</strong> '.(config('app.debug') ? 'true' : 'false').'<br>';

        if (file_exists($manifestPath)) {
            $manifest = json_decode(file_get_contents($manifestPath), true);
            $output .= '<br><strong>Build files found:</strong><br>';
            $output .= '<pre>'.print_r(array_keys($manifest), true).'</pre>';
        }

        return $output;
    });

// Root route - redirect to admin if logged in, otherwise to login
Route::get('/', function () {
    if (auth()->check()) {
        if (auth()->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('dashboard');
    }
    return redirect()->route('login');
});

Route::get('/welcome', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Dashboard route (requires auth)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Review routes
    Route::get('/reviews', function () {
        return Inertia::render('Reviews/Index');
    })->name('web.reviews.index');

    Route::get('/reviews/{id}', function ($id) {
        return Inertia::render('Reviews/Show', ['id' => $id]);
    })->name('web.reviews.show');
});

// Admin routes only
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('analytics/users', [DashboardController::class, 'userAnalytics'])->name('analytics.users');
    Route::get('analytics/content', [DashboardController::class, 'contentAnalytics'])->name('analytics.content');
    
    // Bulk import routes MUST come before resource routes to avoid greedy matching
    Route::get('users/bulk-import', function () {
        return Inertia::render('Admin/Users/BulkImport');
    })->name('users.bulkImport');
    Route::post('users/bulk-import', [UserController::class, 'bulkImport']);
    
    // Resource routes (these are greedy and must come after specific routes)
    Route::resource('users', UserController::class);
    
    Route::get('settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('settings.index');
    Route::post('settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');
    Route::post('settings/remove-logo', [\App\Http\Controllers\Admin\SettingsController::class, 'removeLogo'])->name('settings.removeLogo');

    // Newsletter subscribers (read-only list + remove)
    Route::get('newsletter', [\App\Http\Controllers\Admin\NewsletterController::class, 'index'])->name('newsletter.index');
    Route::delete('newsletter/{subscriber}', [\App\Http\Controllers\Admin\NewsletterController::class, 'destroy'])->name('newsletter.destroy');

    // Complaints / support tickets
    Route::get('complaints', [\App\Http\Controllers\Admin\ComplaintController::class, 'index'])->name('complaints.index');
    Route::put('complaints/{complaint}', [\App\Http\Controllers\Admin\ComplaintController::class, 'update'])->name('complaints.update');
});

require __DIR__.'/auth.php';

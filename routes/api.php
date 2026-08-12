<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\ArticleController;
use App\Http\Controllers\Api\ReviewMemberController;
use App\Http\Controllers\Api\DuplicateController;

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
        'app' => config('app.name'),
        'version' => '1.0.0',
    ]);
});

// Test route to confirm api.php is loaded
Route::get('/ping', function () {
    return response()->json(['pong' => true, 'time' => now()->toIso8601String()]);
});

// Debug PDF route - shows what's happening without streaming
Route::get('/articles/{article}/pdf-debug', function (\App\Models\Article $article, \Illuminate\Http\Request $request) {
    $token = $request->query('token');
    $token = $token ? urldecode($token) : null;

    $pat = $token ? \Laravel\Sanctum\PersonalAccessToken::findToken($token) : null;
    $user = $pat?->tokenable;
    $review = $article->review;

    return response()->json([
        'article_id'       => $article->id,
        'token_received'   => $token ? substr($token, 0, 15) . '...' : null,
        'token_valid'      => $pat !== null,
        'user_found'       => $user !== null,
        'user_name'        => $user?->name,
        'review_id'        => $review?->id,
        'has_access'       => $user && ($review->user_id === $user->id || $review->hasMember($user)),
        'pdf_path'         => $article->fulltext_pdf_path,
        'file_exists'      => $article->fulltext_pdf_path
            ? file_exists(storage_path('app/public/' . $article->fulltext_pdf_path))
            : false,
        'full_path'        => $article->fulltext_pdf_path
            ? storage_path('app/public/' . $article->fulltext_pdf_path)
            : null,
    ]);
});

// Public auth routes
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
Route::post('/verify-registration', [AuthController::class, 'verifyRegistration'])->middleware('throttle:10,1');
Route::post('/resend-verification-code', [AuthController::class, 'resendVerificationCode'])->middleware('throttle:6,1');
Route::post('/login', [AuthController::class, 'login']);

// Public settings route
Route::get('/settings', [\App\Http\Controllers\Api\SettingsController::class, 'getSettings']);

// Public newsletter subscribe route
Route::post('/newsletter/subscribe', [\App\Http\Controllers\Api\NewsletterController::class, 'store'])->middleware('throttle:10,1');

// Serve fulltext PDF, streamed directly from storage/app/public (no public/storage
// symlink involved). Accepts EITHER a Bearer Authorization header (direct API/fetch
// use) OR a ?token= query param (iframe/<a href> contexts that can't set headers).
// Kept outside the auth:sanctum middleware group on purpose: that middleware's
// "unauthenticated" fallback redirects non-JSON requests to /login (a 302 to an
// HTML page), which is exactly wrong for an <iframe src>/direct-link consumer —
// this route always replies with a clean JSON error instead.
Route::get('/articles/{article}/pdf', function (\App\Models\Article $article, \Illuminate\Http\Request $request) {
    // Bearer header, resolved explicitly via the sanctum guard (the default guard is
    // session-based 'web', which never sees this token-only SPA's requests as authed).
    $user = $request->user('sanctum');

    if (!$user) {
        $token = $request->query('token');
        if ($token) {
            $pat = \Laravel\Sanctum\PersonalAccessToken::findToken(urldecode($token));
            $user = $pat?->tokenable;
        }
    }

    if (!$user) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    $review = $article->review;

    if ($review->user_id !== $user->id && !$review->hasMember($user)) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    if (!$article->fulltext_pdf_path) {
        return response()->json(['message' => 'No PDF attached to this article'], 404);
    }

    $path = storage_path('app/public/' . $article->fulltext_pdf_path);

    if (!file_exists($path)) {
        return response()->json(['message' => 'PDF file not found on server'], 404);
    }

    return response()->file($path, [
        'Content-Type'           => 'application/pdf',
        'Content-Disposition'    => 'inline; filename="' . basename($path) . '"',
        'Cache-Control'          => 'private, max-age=3600',
        'X-Content-Type-Options' => 'nosniff',
    ]);
});

// Protected routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Admin routes
    Route::middleware('admin')->group(function () {
        Route::post('/admin/users/bulk-import', [\App\Http\Controllers\Admin\UserController::class, 'bulkImport']);
    });

    // Complaint / support ticket routes
    Route::post('/complaints', [\App\Http\Controllers\Api\ComplaintController::class, 'store']);

    // Review routes
    Route::apiResource('reviews', ReviewController::class);
    Route::patch('/reviews/{review}/blind-mode', [ReviewController::class, 'toggleBlindMode']);

    // Article routes
    Route::post('/reviews/{review}/articles', [ArticleController::class, 'store']);
    Route::get('/reviews/{review}/articles', [ArticleController::class, 'index']);
    Route::get('/reviews/{review}/articles/screening-stats', [ArticleController::class, 'getScreeningStats']);
    Route::post('/reviews/{review}/articles/detect-duplicates', [ArticleController::class, 'detectDuplicates']);
    Route::put('/reviews/{review}/articles/bulk-update', [ArticleController::class, 'bulkUpdate']);
    Route::get('/reviews/{review}/articles/file-counts', [ArticleController::class, 'getFileCounts']);
    Route::delete('/reviews/{review}/articles/by-file', [ArticleController::class, 'deleteByFilePath']);
    Route::put('/articles/{article}', [ArticleController::class, 'update']);
    Route::post('/articles/{article}', [ArticleController::class, 'update']); // For FormData/file uploads (PUT doesn't support multipart)
    Route::put('/articles/{article}/screening', [ArticleController::class, 'updateScreening']);
    Route::get('/articles/{article}/unpaywall', [ArticleController::class, 'unpaywall']);
    Route::delete('/articles/{article}', [ArticleController::class, 'destroy']);

    // Review member routes
    Route::post('/reviews/{review}/invite', [ReviewMemberController::class, 'invite']);
    Route::get('/reviews/{review}/members', [ReviewMemberController::class, 'index']);
    Route::post('/reviews/{review}/accept', [ReviewMemberController::class, 'accept']);
    Route::delete('/reviews/{review}/members/{member}', [ReviewMemberController::class, 'destroy']);
    Route::put('/reviews/{review}/members/{member}/role', [ReviewMemberController::class, 'updateRole']);

    // Duplicate detection routes
    Route::post('/reviews/{review}/duplicates/detect', [DuplicateController::class, 'detect']);
    Route::get('/reviews/{review}/duplicates', [DuplicateController::class, 'index']);
    Route::get('/reviews/{review}/duplicates/counts', [DuplicateController::class, 'getCounts']);
    Route::put('/duplicates/{duplicate}/status', [DuplicateController::class, 'updateStatus']);
    Route::post('/duplicates/{duplicate}/resolve', [DuplicateController::class, 'resolve']);
    Route::post('/duplicates/{duplicate}/not-duplicate', [DuplicateController::class, 'markNotDuplicate']);
    Route::delete('/duplicates/{duplicate}', [DuplicateController::class, 'destroy']);
});

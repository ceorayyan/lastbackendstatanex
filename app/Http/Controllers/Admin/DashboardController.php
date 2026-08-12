<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleScreening;
use App\Models\LoginLog;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard with platform-wide analytics.
     */
    public function index()
    {
        $totalUsers = User::count();
        $adminUsers = User::where('role', 'admin')->count();
        $totalReviews = Review::count();
        $totalArticles = Article::count();
        $totalScreenings = ArticleScreening::count();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'totalUsers' => $totalUsers,
                'adminUsers' => $adminUsers,
                'regularUsers' => $totalUsers - $adminUsers,
                'totalReviews' => $totalReviews,
                'totalArticles' => $totalArticles,
                'totalScreenings' => $totalScreenings,
            ],
            'userRoles' => [
                ['name' => 'Admin', 'value' => $adminUsers],
                ['name' => 'User', 'value' => $totalUsers - $adminUsers],
            ],
            'signupsTrend' => $this->dailySeries(User::query(), 30),
            'reviewsTrend' => $this->dailySeries(Review::query(), 30),
            'reviewsByStatus' => $this->groupedCounts(
                Review::query(),
                'status',
                ['draft' => 'Draft', 'active' => 'Active', 'completed' => 'Completed', 'archived' => 'Archived']
            ),
            'screeningDecisions' => $this->groupedCounts(
                ArticleScreening::query(),
                'decision',
                ['included' => 'Included', 'excluded' => 'Excluded', 'undecided' => 'Undecided']
            ),
            'recentSignups' => User::query()
                ->latest()
                ->take(6)
                ->get(['id', 'name', 'email', 'role', 'created_at']),
            'topReviewers' => ArticleScreening::query()
                ->select('user_id', DB::raw('COUNT(*) as total'))
                ->groupBy('user_id')
                ->orderByDesc('total')
                ->take(5)
                ->with('user:id,name')
                ->get()
                ->map(fn ($row) => [
                    'name' => $row->user?->name ?? 'Unknown',
                    'total' => $row->total,
                ]),
        ]);
    }

    /**
     * Per-user breakdown: reviews owned/collaborated, articles, screenings,
     * login activity — plus platform-wide averages and login-time patterns.
     */
    public function userAnalytics(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $sort = $request->query('sort', 'reviews_owned_count');
        $direction = $request->query('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['name', 'email', 'created_at', 'last_login_at', 'reviews_owned_count', 'memberships_count', 'articles_total', 'screenings_total', 'login_count'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'reviews_owned_count';
        }

        $query = User::query()
            ->select('users.*')
            ->withCount([
                'reviews as reviews_owned_count',
                'reviewMemberships as memberships_count',
            ])
            ->selectSub(
                Article::query()
                    ->join('reviews', 'reviews.id', '=', 'articles.review_id')
                    ->whereColumn('reviews.user_id', 'users.id')
                    ->selectRaw('count(*)'),
                'articles_total'
            )
            ->selectSub(
                ArticleScreening::query()->whereColumn('article_screenings.user_id', 'users.id')->selectRaw('count(*)'),
                'screenings_total'
            )
            ->selectSub(
                LoginLog::query()->whereColumn('login_logs.user_id', 'users.id')->selectRaw('count(*)'),
                'login_count'
            );

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy($sort, $direction)->paginate(15)->withQueryString();

        // Per-user membership role breakdown (reviewer/coordinator/collaborator/...),
        // fetched only for the current page of users.
        $userIds = collect($users->items())->pluck('id');
        $roleBreakdown = DB::table('review_members')
            ->select('user_id', 'role', DB::raw('COUNT(*) as count'))
            ->whereIn('user_id', $userIds)
            ->groupBy('user_id', 'role')
            ->get()
            ->groupBy('user_id');

        $users->getCollection()->transform(function ($user) use ($roleBreakdown) {
            $user->role_breakdown = ($roleBreakdown[$user->id] ?? collect())
                ->map(fn ($r) => ['role' => $r->role, 'count' => $r->count])
                ->values();
            return $user;
        });

        // Platform-wide averages — measured per user who actually has activity,
        // not diluted across every registered-but-inactive account.
        $usersWithReviews = User::has('reviews')->count();
        $usersWithScreenings = DB::table('article_screenings')->distinct('user_id')->count('user_id');
        $totalReviews = Review::count();
        $totalArticles = Article::count();
        $totalScreenings = ArticleScreening::count();

        $averages = [
            'avgReviewsPerActiveUser' => $usersWithReviews > 0 ? round($totalReviews / $usersWithReviews, 1) : 0,
            'avgArticlesPerActiveUser' => $usersWithReviews > 0 ? round($totalArticles / $usersWithReviews, 1) : 0,
            'avgScreeningsPerReviewer' => $usersWithScreenings > 0 ? round($totalScreenings / $usersWithScreenings, 1) : 0,
            'usersWithReviews' => $usersWithReviews,
            'usersWithScreenings' => $usersWithScreenings,
        ];

        // Login activity patterns — bucketed in PHP (portable across SQLite/MySQL,
        // and the table is small enough that this is cheap either way).
        $loginTimestamps = LoginLog::query()->pluck('created_at');
        $byHour = array_fill(0, 24, 0);
        $byDay = array_fill(0, 7, 0); // 0 = Monday .. 6 = Sunday
        foreach ($loginTimestamps as $ts) {
            $carbon = Carbon::parse($ts);
            $byHour[(int) $carbon->format('G')]++;
            $byDay[(int) $carbon->dayOfWeekIso - 1]++;
        }
        $dayLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

        // Login recency buckets, for a quick "who's actually still around" read.
        $now = Carbon::now();
        $recency = [
            'today' => User::where('last_login_at', '>=', $now->copy()->startOfDay())->count(),
            'this_week' => User::where('last_login_at', '>=', $now->copy()->subDays(7))->count(),
            'this_month' => User::where('last_login_at', '>=', $now->copy()->subDays(30))->count(),
            'never' => User::whereNull('last_login_at')->count(),
        ];

        return Inertia::render('Admin/Analytics/Users', [
            'users' => $users,
            'filters' => ['search' => $search, 'sort' => $sort, 'direction' => $direction],
            'averages' => $averages,
            'loginByHour' => collect($byHour)->map(fn ($count, $hour) => ['hour' => sprintf('%02d:00', $hour), 'count' => $count])->values(),
            'loginByDay' => collect($byDay)->map(fn ($count, $i) => ['day' => $dayLabels[$i], 'count' => $count])->values(),
            'recency' => $recency,
            'totalLogins' => $loginTimestamps->count(),
        ]);
    }

    /**
     * File-format usage analytics: which import formats are used, how often,
     * and by whom. One "upload event" = one distinct stored_file_name, so a
     * multi-row CSV/RIS import counts once rather than once per article.
     */
    public function contentAnalytics()
    {
        $uploads = DB::table('articles')
            ->select('stored_file_name', 'original_file_name', 'uploaded_by', DB::raw('COUNT(*) as article_count'), DB::raw('MIN(created_at) as uploaded_at'))
            ->whereNotNull('stored_file_name')
            ->groupBy('stored_file_name', 'original_file_name', 'uploaded_by')
            ->get();

        $uploaderIds = $uploads->pluck('uploaded_by')->filter()->unique();
        $uploaderNames = User::whereIn('id', $uploaderIds)->pluck('name', 'id');

        $extensionOf = function (?string $filename): string {
            if (!$filename) return 'unknown';
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            return $ext ?: 'unknown';
        };

        $formatCounts = [];
        $formatArticleCounts = [];
        $byUploader = [];

        foreach ($uploads as $upload) {
            $ext = $extensionOf($upload->original_file_name);
            $formatCounts[$ext] = ($formatCounts[$ext] ?? 0) + 1;
            $formatArticleCounts[$ext] = ($formatArticleCounts[$ext] ?? 0) + $upload->article_count;

            $uploaderName = $upload->uploaded_by ? ($uploaderNames[$upload->uploaded_by] ?? 'Unknown') : 'Unattributed (legacy)';
            $key = $upload->uploaded_by . '|' . $ext;
            if (!isset($byUploader[$key])) {
                $byUploader[$key] = ['uploader' => $uploaderName, 'format' => $ext, 'uploads' => 0, 'articles' => 0];
            }
            $byUploader[$key]['uploads']++;
            $byUploader[$key]['articles'] += $upload->article_count;
        }

        arsort($formatCounts);
        $formatBreakdown = collect($formatCounts)->map(fn ($count, $ext) => [
            'name' => strtoupper($ext),
            'value' => $count,
            'articles' => $formatArticleCounts[$ext] ?? 0,
        ])->values();

        $uploaderTable = collect($byUploader)->values()->sortByDesc('uploads')->values();

        $manualArticles = Article::whereNull('stored_file_name')->count();

        return Inertia::render('Admin/Analytics/Content', [
            'formatBreakdown' => $formatBreakdown,
            'uploaderTable' => $uploaderTable,
            'totalUploadEvents' => $uploads->count(),
            'totalArticles' => Article::count(),
            'manualArticles' => $manualArticles,
        ]);
    }

    /**
     * Build a gap-filled day-by-day count series for the last $days days.
     */
    private function dailySeries($query, int $days): array
    {
        $since = Carbon::now()->subDays($days - 1)->startOfDay();

        $rows = $query
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', $since)
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->pluck('count', 'date');

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $since->copy()->addDays($i)->toDateString();
            $series[] = [
                'date' => Carbon::parse($date)->format('M j'),
                'count' => (int) ($rows[$date] ?? 0),
            ];
        }

        return $series;
    }

    /**
     * Count rows grouped by an enum-like column, filling in zero for any label not present.
     */
    private function groupedCounts($query, string $column, array $labels): array
    {
        $counts = $query
            ->select($column, DB::raw('COUNT(*) as count'))
            ->groupBy($column)
            ->pluck('count', $column);

        return collect($labels)
            ->map(fn ($label, $key) => ['name' => $label, 'value' => (int) ($counts[$key] ?? 0)])
            ->values()
            ->all();
    }
}

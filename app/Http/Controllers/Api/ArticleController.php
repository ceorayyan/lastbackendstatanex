<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Review;
use App\Utils\FileImporter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class ArticleController extends Controller
{
    /**
     * Upload an article to a review.
     */
    public function store(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'authors' => 'nullable|string',
            'abstract' => 'nullable|string',
            'url' => 'nullable|url',
            'file' => 'nullable|file|max:10240',
        ]);

        // If no title provided, use filename
        $title = $validated['title'] ?? null;
        if (!$title && $request->hasFile('file')) {
            $title = pathinfo($request->file('file')->getClientOriginalName(), PATHINFO_FILENAME);
        }

        if (!$title) {
            return response()->json(['message' => 'Title is required'], 422);
        }

        // Handle file upload
        $filePath = null;
        $originalFileName = null;
        $storedFileName = null;

        if ($request->hasFile('file')) {
            try {
                $file = $request->file('file');
                $originalFileName = $file->getClientOriginalName();
                $extension = strtolower($file->getClientOriginalExtension());

                // Validate file extension
                $supportedExtensions = ['csv', 'xls', 'xlsx', 'txt', 'pubmed', 'nbib', 'ris', 'bib', 'xml', 'ciw', 'pdf', 'doc', 'docx', 'enw'];
                if (!in_array($extension, $supportedExtensions)) {
                    return response()->json(['message' => "Unsupported file format: .$extension. Supported formats: " . implode(', ', $supportedExtensions)], 422);
                }

                // Generate random filename
                $storedFileName = FileImporter::generateRandomFileName($extension);

                // Store file with random name
                $path = $file->storeAs('articles', $storedFileName, 'public');
                $filePath = $path;

                // Check if file format supports multiple articles
                $multiArticleFormats = ['csv', 'xls', 'xlsx', 'txt', 'pubmed', 'nbib', 'ris', 'bib', 'xml', 'ciw', 'docx', 'enw'];
                
                if (in_array($extension, $multiArticleFormats)) {
                    return $this->importFromFile($review, $file, $filePath, $originalFileName, $storedFileName, $user->id);
                }
            } catch (\Exception $e) {
                return response()->json(['message' => 'Failed to upload file: ' . $e->getMessage()], 422);
            }
        }

        // Create single article
        $data = [
            'title' => $title,
            'authors' => $validated['authors'] ?? null,
            'abstract' => $validated['abstract'] ?? null,
            'url' => $validated['url'] ?? null,
            'file_path' => $filePath,
            'original_file_name' => $originalFileName,
            'stored_file_name' => $storedFileName,
            'uploaded_by' => $user->id,
        ];

        try {
            $article = $review->articles()->create($data);

            return response()->json([
                'message' => 'Article uploaded successfully',
                'data' => $article,
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to create article: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Import articles from file (CSV, Excel, PubMed, NBIB, RIS, BIB, XML).
     */
    private function importFromFile(Review $review, $file, string $filePath, string $originalFileName, string $storedFileName, int $uploadedBy): JsonResponse
    {
        try {
            // Parse file using FileImporter utility
            $articles = FileImporter::parseFile($file);
            
            if (empty($articles)) {
                return response()->json([
                    'message' => 'No articles found in file',
                    'data' => [
                        'articles_created' => 0,
                        'errors' => ['File appears to be empty or in unsupported format'],
                        'file_path' => $filePath,
                    ],
                ], 422);
            }

            $articlesCreated = 0;
            $errors = [];
            $batchSize = 500;
            $articlesBatch = [];
            $now = now();

            foreach ($articles as $index => $articleData) {
                try {
                    $insertData = [
                        'review_id' => $review->id,
                        'title' => $articleData['title'] ?? "Article " . ($index + 1),
                        'authors' => $articleData['authors'] ?? null,
                        'abstract' => $articleData['abstract'] ?? null,
                        'url' => $articleData['url'] ?? null,
                        'journal' => $articleData['journal'] ?? null,
                        'year' => $articleData['year'] ?? null,
                        'file_path' => $filePath,
                        'original_file_name' => $originalFileName,
                        'stored_file_name' => $storedFileName,
                        'uploaded_by' => $uploadedBy,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $articlesBatch[] = $insertData;
                    $articlesCreated++;

                    // Insert batch when it reaches the batch size
                    if (count($articlesBatch) >= $batchSize) {
                        \DB::table('articles')->insert($articlesBatch);
                        $articlesBatch = [];
                    }
                } catch (\Exception $e) {
                    $errors[] = "Row " . ($index + 1) . ": " . $e->getMessage();
                }
            }

            // Insert remaining articles
            if (!empty($articlesBatch)) {
                \DB::table('articles')->insert($articlesBatch);
            }

            return response()->json([
                'message' => "File imported successfully. Created $articlesCreated articles.",
                'data' => [
                    'articles_created' => $articlesCreated,
                    'errors' => $errors,
                    'file_path' => $filePath,
                    'original_file_name' => $originalFileName,
                    'stored_file_name' => $storedFileName,
                ],
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to parse file: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Get articles for a review.
     */
    public function index(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Refresh review to get latest blind_mode value (avoids stale cached value)
        $review->refresh();
        $isBlindMode = (bool) $review->blind_mode;

        // Get per_page from request, default to 100
        $perPage = $request->input('per_page', 100);
        $perPage = min(max($perPage, 10), 100); // Between 10 and 100

        // Get all articles with their screenings
        // Exclude articles soft-deleted via duplicate resolution (status = 'excluded')
        $articles = $review->articles()
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'excluded');
            })
            ->with(['screenings' => function ($query) use ($isBlindMode, $user) {
                // If blind mode is ON, only load current user's screenings
                if ($isBlindMode) {
                    $query->where('user_id', $user->id);
                }
                // Always load user info for screenings
                $query->with('user:id,name');
            }])
            ->select('id', 'reference_id', 'review_id', 'title', 'authors', 'url', 'abstract', 'journal', 'year', 'keywords', 'file_path', 'original_file_name', 'stored_file_name', 'fulltext_pdf_path', 'fulltext_status', 'fulltext_decision_by', 'fulltext_notes', 'fulltext_labels', 'fulltext_exclusion_reasons', 'screening_decision_by', 'created_at')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // Transform articles to include screenings in a user-friendly format
        $articles->getCollection()->transform(function ($article) use ($isBlindMode, $user) {
            // Convert screenings to array format
            $screenings = $article->screenings->map(function ($screening) use ($isBlindMode) {
                return [
                    'user_id' => $screening->user_id,
                    'user_name' => $isBlindMode ? null : $screening->user->name,
                    'decision' => $screening->decision,
                    'notes' => $screening->notes,
                    'labels' => $screening->labels,
                    'exclusion_reasons' => $screening->exclusion_reasons,
                    'updated_at' => $screening->updated_at,
                ];
            })->toArray();

            // IMPORTANT: Unset the original relationship to prevent it from being serialized
            unset($article->screenings);
            
            // Set the transformed screenings
            $article->screenings = $screenings;
            
            // For backward compatibility with frontend, add the current user's decision as top-level fields
            $userScreening = collect($screenings)->firstWhere('user_id', $user->id);
            if ($userScreening) {
                $article->screening_decision = $userScreening['decision'];
                $article->screening_decision_by = $user->name; // Always use actual name for current user
                $article->screening_notes = $userScreening['notes'];
                $article->labels = $userScreening['labels'];
                $article->exclusion_reasons = $userScreening['exclusion_reasons'];
            } else {
                $article->screening_decision = null;
                $article->screening_decision_by = null;
                $article->screening_notes = null;
                $article->labels = null;
                $article->exclusion_reasons = null;
            }
            
            return $article;
        });

        return response()->json($articles);
    }

    /**
     * Get screening decision statistics for a review.
     */
    public function getScreeningStats(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Get all articles count
        // Get all articles count — exclude soft-deleted duplicates (status='excluded')
        $total = $review->articles()
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'excluded');
            })->count();
        
        // If blind mode is ON, only count user's own decisions
        if ($review->blind_mode) {
            // Count user's own screenings
            $included = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->where('user_id', $user->id)->where('decision', 'included')->count();
            
            $excluded = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->where('user_id', $user->id)->where('decision', 'excluded')->count();
            
            $maybe = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->where('user_id', $user->id)->where('decision', 'undecided')->count();
            
            $screened = $included + $excluded + $maybe;
            $unscreened = $total - $screened;
            $conflicts = 0; // Blind mode hides conflicts

            // Full-text statistics - still using old columns for now
            $fulltext_total = $review->articles()->whereNotNull('fulltext_status')->where('fulltext_status', '!=', 'none')->where('fulltext_decision_by', $user->name)->count();
            $fulltext_included = $review->articles()->where('fulltext_status', 'included')->where('fulltext_decision_by', $user->name)->count();
            $fulltext_excluded = $review->articles()->where('fulltext_status', 'excluded')->where('fulltext_decision_by', $user->name)->count();
            $fulltext_maybe = $review->articles()->where('fulltext_status', 'maybe')->where('fulltext_decision_by', $user->name)->count();
        } else {
            // Blind mode OFF - show all team's work
            $included = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->where('decision', 'included')->count();
            
            $excluded = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->where('decision', 'excluded')->count();
            
            $maybe = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->where('decision', 'undecided')->count();
            
            // Count unique articles that have been screened
            $screened = \App\Models\ArticleScreening::whereHas('article', function ($query) use ($review) {
                $query->where('review_id', $review->id);
            })->distinct('article_id')->count('article_id');
            
            $unscreened = $total - $screened;

            // Count conflict articles: articles where at least 2 users have DIFFERENT decisions
            // (e.g. one included, one excluded)
            $conflicts = \DB::table('article_screenings as s1')
                ->join('articles as a', 'a.id', '=', 's1.article_id')
                ->join('article_screenings as s2', function ($join) {
                    $join->on('s2.article_id', '=', 's1.article_id')
                         ->whereColumn('s2.user_id', '!=', 's1.user_id')
                         ->whereColumn('s2.decision', '!=', 's1.decision');
                })
                ->where('a.review_id', $review->id)
                ->distinct('s1.article_id')
                ->count('s1.article_id');
            
            // Full-text statistics
            $fulltext_total = $review->articles()->whereNotNull('fulltext_status')->where('fulltext_status', '!=', 'none')->count();
            $fulltext_included = $review->articles()->where('fulltext_status', 'included')->count();
            $fulltext_excluded = $review->articles()->where('fulltext_status', 'excluded')->count();
            $fulltext_maybe = $review->articles()->where('fulltext_status', 'maybe')->count();
        }

        return response()->json([
            'total' => $total,
            'screened' => $screened,
            'unscreened' => $unscreened,
            'included' => $included,
            'excluded' => $excluded,
            'maybe' => $maybe,
            'conflicts' => $conflicts,
            'fulltext_total' => $fulltext_total,
            'fulltext_included' => $fulltext_included,
            'fulltext_excluded' => $fulltext_excluded,
            'fulltext_maybe' => $fulltext_maybe,
        ]);
    }

    /**
     * Update an article.
     */
    public function update(Article $article, Request $request): JsonResponse
    {
        $user = $request->user();
        $review = $article->review;

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'authors' => 'nullable|string',
            'abstract' => 'nullable|string',
            'url' => 'nullable|url',
            'status' => 'nullable|in:included,excluded,undecided',
            'screening_notes' => 'nullable|string',
            'keywords' => 'nullable|array',
            'labels' => 'nullable|array',
            'labels.*' => 'string',
            'exclusion_reasons' => 'nullable|array',
            'exclusion_reasons.*' => 'string',
            'journal' => 'nullable|string',
            'year' => 'nullable|integer',
            'fulltext_status' => 'nullable|in:none,included,excluded,maybe',
            'fulltext_decision_by' => 'nullable|string',
            'fulltext_notes' => 'nullable|string',
            'fulltext_labels' => 'nullable|array',
            'fulltext_labels.*' => 'string',
            'fulltext_exclusion_reasons' => 'nullable|array',
            'fulltext_exclusion_reasons.*' => 'string',
            'file' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        // Handle PDF file upload
        if ($request->hasFile('file')) {
            try {
                $file = $request->file('file');
                $path = $file->store('fulltext', 'public');
                
                // Delete old file if exists
                if ($article->fulltext_pdf_path) {
                    \Storage::disk('public')->delete($article->fulltext_pdf_path);
                }
                
                $validated['fulltext_pdf_path'] = $path;
            } catch (\Exception $e) {
                return response()->json(['message' => 'Failed to upload file: ' . $e->getMessage()], 422);
            }
        }

        $article->update($validated);
        
        // Refresh to get the updated data
        $article->refresh();

        return response()->json([
            'message' => 'Article updated successfully',
            'data' => $article,
        ]);
    }

    /**
     * Update article screening decision.
     */
    public function updateScreening(Article $article, Request $request): JsonResponse
    {
        $user = $request->user();
        $review = $article->review;

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'screening_decision' => 'required|in:included,excluded,undecided',
            'screening_notes' => 'nullable|string',
            'labels' => 'nullable|array',
            'labels.*' => 'string',
            'exclusion_reasons' => 'nullable|array',
            'exclusion_reasons.*' => 'string',
        ]);

        // Create or update screening in article_screenings table
        // Only update fields that were actually sent in the request
        $updateData = ['decision' => $validated['screening_decision']];
        
        if (array_key_exists('screening_notes', $validated)) {
            $updateData['notes'] = $validated['screening_notes'];
        }
        if (array_key_exists('labels', $validated)) {
            $updateData['labels'] = $validated['labels'];
        }
        if (array_key_exists('exclusion_reasons', $validated)) {
            $updateData['exclusion_reasons'] = $validated['exclusion_reasons'];
        }

        // Get existing screening to preserve fields not being updated
        $existing = \App\Models\ArticleScreening::where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            // Merge: only overwrite fields that were sent
            $existing->decision = $updateData['decision'];
            if (isset($updateData['notes'])) $existing->notes = $updateData['notes'];
            if (isset($updateData['labels'])) $existing->labels = $updateData['labels'];
            if (isset($updateData['exclusion_reasons'])) $existing->exclusion_reasons = $updateData['exclusion_reasons'];
            $existing->save();
            $screening = $existing;
        } else {
            $screening = \App\Models\ArticleScreening::create([
                'article_id' => $article->id,
                'user_id' => $user->id,
                'decision' => $updateData['decision'],
                'notes' => $updateData['notes'] ?? null,
                'labels' => $updateData['labels'] ?? null,
                'exclusion_reasons' => $updateData['exclusion_reasons'] ?? null,
            ]);
        }

        // Load the screening with user info for response
        $screening->load('user:id,name');

        return response()->json([
            'message' => 'Screening updated successfully',
            'data' => [
                'article_id' => $article->id,
                'screening' => [
                    'user_id' => $screening->user_id,
                    'user_name' => $screening->user->name,
                    'decision' => $screening->decision,
                    'notes' => $screening->notes,
                    'labels' => $screening->labels,
                    'exclusion_reasons' => $screening->exclusion_reasons,
                    'updated_at' => $screening->updated_at,
                ],
            ],
        ]);
    }

    /**
     * Bulk update articles.
     */
    public function bulkUpdate(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'article_ids' => 'required|array',
            'article_ids.*' => 'integer',
            'screening_decision' => 'nullable|in:include,exclude,maybe',
            'screening_notes' => 'nullable|string',
            'labels' => 'nullable|array',
            'labels.*' => 'string',
            'exclusion_reasons' => 'nullable|array',
            'exclusion_reasons.*' => 'string',
        ]);

        try {
            $updateData = [];
            if ($validated['screening_decision'] ?? null) {
                // Map UI values to stored status
                $map = ['include' => 'included', 'exclude' => 'excluded', 'maybe' => 'undecided'];
                $updateData['status'] = $map[$validated['screening_decision']] ?? 'undecided';
            }
            if ($validated['screening_notes'] ?? null) {
                $updateData['screening_notes'] = $validated['screening_notes'];
            }
            if (array_key_exists('labels', $validated)) {
                $updateData['labels'] = $validated['labels'];
            }
            if (array_key_exists('exclusion_reasons', $validated)) {
                $updateData['exclusion_reasons'] = $validated['exclusion_reasons'];
            }

            if (!empty($updateData)) {
                Article::whereIn('id', $validated['article_ids'])
                    ->where('review_id', $review->id)
                    ->update($updateData);
            }

            return response()->json([
                'message' => 'Articles updated successfully',
                'data' => [
                    'updated_count' => count($validated['article_ids']),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to update articles: ' . $e->getMessage()], 422);
        }
    }

    /**
     * Detect duplicate articles in a review.
     * Ultra-optimized for very large datasets (20k+ articles).
     */
    public function detectDuplicates(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Set execution time limit to 30 seconds
        set_time_limit(30);
        
        $startTime = microtime(true);
        $maxExecutionTime = 25; // 25 seconds max
        $duplicates = [];

        // Get article count first
        $articleCount = $review->articles()->count();

        // For very large datasets (>15k), only do URL matching
        if ($articleCount > 15000) {
            // Step 1: Find exact URL matches ONLY (fastest)
            $urlGroups = $review->articles()
                ->whereNotNull('url')
                ->where('url', '!=', '')
                ->select('id', 'title', 'url')
                ->get()
                ->groupBy('url');

            foreach ($urlGroups as $url => $articles) {
                if ($articles->count() > 1) {
                    $articlesList = $articles->toArray();
                    for ($i = 0; $i < count($articlesList); $i++) {
                        for ($j = $i + 1; $j < count($articlesList); $j++) {
                            $duplicates[] = [
                                'article1_id' => $articlesList[$i]['id'],
                                'article2_id' => $articlesList[$j]['id'],
                                'article1_title' => $articlesList[$i]['title'],
                                'article2_title' => $articlesList[$j]['title'],
                                'similarity' => 100,
                                'reason' => 'Same DOI/URL',
                            ];
                        }
                    }
                }
            }

            $executionTime = round(microtime(true) - $startTime, 2);

            return response()->json([
                'message' => 'Duplicate detection completed (URL matches only - title matching skipped for very large dataset)',
                'data' => [
                    'duplicates' => $duplicates,
                    'total_duplicates' => count($duplicates),
                    'execution_time' => $executionTime . 's',
                    'articles_checked' => $articleCount,
                    'partial' => true,
                ],
            ]);
        }

        // For medium datasets (5k-15k), do URL + simplified title matching
        // Step 1: Find exact URL matches
        $urlGroups = $review->articles()
            ->whereNotNull('url')
            ->where('url', '!=', '')
            ->select('id', 'title', 'url')
            ->get()
            ->groupBy('url');

        foreach ($urlGroups as $url => $articles) {
            if ($articles->count() > 1) {
                $articlesList = $articles->toArray();
                for ($i = 0; $i < count($articlesList); $i++) {
                    for ($j = $i + 1; $j < count($articlesList); $j++) {
                        $duplicates[] = [
                            'article1_id' => $articlesList[$i]['id'],
                            'article2_id' => $articlesList[$j]['id'],
                            'article1_title' => $articlesList[$i]['title'],
                            'article2_title' => $articlesList[$j]['title'],
                            'similarity' => 100,
                            'reason' => 'Same DOI/URL',
                        ];
                    }
                }
            }
        }

        // Check timeout
        if ((microtime(true) - $startTime) > $maxExecutionTime) {
            return response()->json([
                'message' => 'Duplicate detection completed (URL matches only)',
                'data' => [
                    'duplicates' => $duplicates,
                    'total_duplicates' => count($duplicates),
                    'partial' => true,
                    'execution_time' => round(microtime(true) - $startTime, 2) . 's',
                    'articles_checked' => $articleCount,
                ],
            ]);
        }

        // Step 2: Find exact title matches using optimized query with LIMIT
        // Only check first 10,000 articles to avoid timeout
        $limitedArticles = min($articleCount, 10000);
        
        $exactTitleDuplicates = \DB::select("
            SELECT a1.id as article1_id, a2.id as article2_id, 
                   a1.title as article1_title, a2.title as article2_title
            FROM (
                SELECT id, title FROM articles 
                WHERE review_id = ? 
                ORDER BY id 
                LIMIT ?
            ) a1
            INNER JOIN (
                SELECT id, title FROM articles 
                WHERE review_id = ? 
                ORDER BY id 
                LIMIT ?
            ) a2 ON LOWER(TRIM(a1.title)) = LOWER(TRIM(a2.title))
            WHERE a1.id < a2.id
        ", [$review->id, $limitedArticles, $review->id, $limitedArticles]);

        $processed = [];
        foreach ($exactTitleDuplicates as $dup) {
            $duplicates[] = [
                'article1_id' => $dup->article1_id,
                'article2_id' => $dup->article2_id,
                'article1_title' => $dup->article1_title,
                'article2_title' => $dup->article2_title,
                'similarity' => 100,
                'reason' => 'Exact title match',
            ];
            $processed[$dup->article1_id . '-' . $dup->article2_id] = true;
        }

        $executionTime = round(microtime(true) - $startTime, 2);

        return response()->json([
            'message' => 'Duplicate detection completed',
            'data' => [
                'duplicates' => $duplicates,
                'total_duplicates' => count($duplicates),
                'execution_time' => $executionTime . 's',
                'articles_checked' => $articleCount,
                'partial' => $articleCount > 10000,
            ],
        ]);
    }

    /**
     * Create a fingerprint for a title (first 3 words + last 3 words).
     */
    private function createTitleFingerprint(string $title): string
    {
        $title = strtolower(trim($title));
        $title = preg_replace('/[^a-z0-9\s]/', '', $title);
        $words = array_filter(explode(' ', $title));
        
        if (count($words) <= 6) {
            return implode(' ', $words);
        }
        
        $first3 = array_slice($words, 0, 3);
        $last3 = array_slice($words, -3);
        
        return implode(' ', array_merge($first3, $last3));
    }

    /**
     * Quick similarity check using character overlap (faster than Levenshtein).
     */
    private function quickSimilarity(string $str1, string $str2): int
    {
        $str1 = strtolower(trim($str1));
        $str2 = strtolower(trim($str2));

        // If strings are identical, return 100
        if ($str1 === $str2) {
            return 100;
        }

        $len1 = strlen($str1);
        $len2 = strlen($str2);
        
        // If length difference is more than 30%, likely not duplicates
        if (abs($len1 - $len2) / max($len1, $len2) > 0.3) {
            return 0;
        }

        // Use similar_text for faster comparison
        similar_text($str1, $str2, $percent);
        
        return (int) round($percent);
    }

    /**
     * Delete an article.
     */
    public function destroy(Article $article, Request $request): JsonResponse
    {
        $user = $request->user();
        $review = $article->review;

        // Check if user has access to this review
        if ($review->user_id !== $user->id && !$review->isCoordinator($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Delete file if exists
        if ($article->file_path) {
            \Storage::disk('public')->delete($article->file_path);
        }

        $article->delete();

        return response()->json(['message' => 'Article deleted successfully']);
    }

    /**
     * Delete all articles belonging to a specific imported file (by file_path).
     */
    public function deleteByFilePath(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'file_path' => 'required|string',
        ]);

        $filePath = $validated['file_path'];

        // Count before deleting so we can report back
        $count = $review->articles()->where('file_path', $filePath)->count();

        if ($count === 0) {
            return response()->json(['message' => 'No articles found for this file'], 404);
        }

        // Delete the physical file from storage (only once — all articles share the same file)
        \Storage::disk('public')->delete($filePath);

        // Bulk delete all articles with this file_path
        $review->articles()->where('file_path', $filePath)->delete();

        return response()->json([
            'message' => "Deleted $count article(s) from imported file.",
            'deleted_count' => $count,
        ]);
    }

    /**
     * Return per-file article counts for a review (full DB count, not paginated).
     * Returns: [{ file_path, original_file_name, count }]
     */
    public function getFileCounts(Review $review, Request $request): JsonResponse
    {
        $user = $request->user();

        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $files = $review->articles()
            ->whereNotNull('file_path')
            ->whereNotNull('original_file_name')
            ->selectRaw('file_path, original_file_name, COUNT(*) as count')
            ->groupBy('file_path', 'original_file_name')
            ->orderBy('original_file_name')
            ->get();

        return response()->json($files);
    }

    /**
     * Look up open-access availability for an article via the Unpaywall API
     * (https://unpaywall.org/products/api), using a DOI extracted from the
     * article's stored `url` field. That field holds either a bare DOI or a
     * URL containing one, depending on the import source (NBIB/RIS/BibTeX/CSV),
     * so we normalize it with a regex rather than assuming a fixed shape.
     */
    public function unpaywall(Article $article, Request $request): JsonResponse
    {
        $user = $request->user();
        $review = $article->review;

        if ($review->user_id !== $user->id && !$review->hasMember($user)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (!preg_match('/10\.\d{4,9}\/\S+/', (string) $article->url, $matches)) {
            return response()->json(['message' => 'No DOI found for this article.'], 404);
        }

        // Trim trailing punctuation that's sometimes attached to a DOI but isn't part of it.
        $doi = rtrim($matches[0], '.,;)]}"\'');

        $contactEmail = 'support@statanex.com';
        try {
            if (\Storage::disk('local')->exists('settings.json')) {
                $settings = json_decode(\Storage::disk('local')->get('settings.json'), true);
                if (!empty($settings['contact_email'])) {
                    $contactEmail = $settings['contact_email'];
                }
            }
        } catch (\Exception $e) {
            // Fall back to the default contact email.
        }

        try {
            $response = Http::timeout(10)->get("https://api.unpaywall.org/v2/{$doi}", [
                'email' => $contactEmail,
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Could not reach Unpaywall right now. Please try again later.'], 503);
        }

        if ($response->status() === 404) {
            return response()->json([
                'doi' => $doi,
                'is_oa' => false,
                'message' => 'No Unpaywall record found for this DOI.',
            ]);
        }

        if (!$response->successful()) {
            return response()->json(['message' => 'Unpaywall lookup failed. Please try again later.'], 502);
        }

        $data = $response->json();
        $best = $data['best_oa_location'] ?? null;

        return response()->json([
            'doi' => $doi,
            'is_oa' => (bool) ($data['is_oa'] ?? false),
            'oa_status' => $data['oa_status'] ?? null,
            'title' => $data['title'] ?? null,
            'best_oa_url' => $best['url'] ?? null,
            'best_oa_pdf_url' => $best['url_for_pdf'] ?? null,
            'host_type' => $best['host_type'] ?? null,
            'license' => $best['license'] ?? null,
        ]);
    }
}

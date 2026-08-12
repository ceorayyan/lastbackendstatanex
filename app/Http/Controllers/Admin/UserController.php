<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Mail\UserWelcome;
use App\Utils\PasswordGenerator;
use App\Models\UserPassword;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Inertia\Inertia;

class UserController extends Controller
{
    /**
     * Show all users (admin only), with search, role filter, and pagination.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $role = $request->query('role', 'all');
        $sort = $request->query('sort', 'created_at');
        $direction = $request->query('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        $allowedSorts = ['id', 'name', 'email', 'role', 'last_login_at', 'created_at'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'created_at';
        }

        $query = User::with('plainPassword');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if (in_array($role, ['admin', 'user'], true)) {
            $query->where('role', $role);
        }

        $users = $query->orderBy($sort, $direction)
            ->paginate(10)
            ->withQueryString()
            ->through(function ($user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'plain_password' => $user->plainPassword ? $user->plainPassword->plain_password : 'N/A',
                    'last_login_at' => $user->last_login_at,
                    'created_at' => $user->created_at,
                ];
            });

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $role,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    /**
     * Show create user form (admin only).
     */
    public function create()
    {
        return Inertia::render('Admin/Users/Create');
    }

    /**
     * Store a new admin user (admin only).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:admin,user',
        ]);

        $validated['password'] = trim($validated['password']);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
        ]);

        // Store plain password for admin reference
        UserPassword::create([
            'user_id' => $user->id,
            'plain_password' => $validated['password'],
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully');
    }

    /**
     * Show edit user form (admin only).
     */
    public function show(User $user)
    {
        return Inertia::render('Admin/Users/Show', ['user' => $user]);
    }

    /**
     * Show edit user form (admin only).
     */
    public function edit(User $user)
    {
        return Inertia::render('Admin/Users/Edit', ['user' => $user]);
    }

    /**
     * Update user (admin only).
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,user',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ]);

        if ($validated['password'] ?? null) {
            $validated['password'] = trim($validated['password']);
            $user->update(['password' => Hash::make($validated['password'])]);

            // Update or create plain password record
            UserPassword::updateOrCreate(
                ['user_id' => $user->id],
                ['plain_password' => $validated['password']]
            );
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully');
    }

    /**
     * Delete user (admin only).
     */
    public function destroy(User $user)
    {
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully');
    }

    /**
     * Bulk import users from CSV or email list (admin only).
     */
    public function bulkImport(Request $request)
    {
        $validated = $request->validate([
            'emails' => 'required|string',
            'send_emails' => 'boolean',
        ]);

        $emailsText = $validated['emails'];
        $sendEmails = $validated['send_emails'] ?? true;

        // Parse emails from various formats (comma-separated, newline-separated, etc.)
        $emails = $this->parseEmails($emailsText);

        if (empty($emails)) {
            return response()->json([
                'success' => false,
                'message' => 'No valid emails found in the provided text.',
            ], 422);
        }

        if (count($emails) > 500) {
            return response()->json([
                'success' => false,
                'message' => 'Maximum 500 users can be imported at once.',
            ], 422);
        }

        $results = [
            'created' => [],
            'failed' => [],
            'skipped' => [],
        ];

        // Users to email, collected here but only sent *after* the transaction
        // below commits — mailing from inside a long DB transaction is what let a
        // slow/rate-limited SMTP server hold the whole import open and roll back
        // already-created accounts if the request timed out partway through.
        $toEmail = [];

        DB::beginTransaction();

        try {
            foreach ($emails as $email) {
                $email = trim($email);

                // Check if email already exists
                if (User::where('email', $email)->exists()) {
                    $results['skipped'][] = [
                        'email' => $email,
                        'reason' => 'Email already exists',
                    ];
                    continue;
                }

                // Validate email format
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $results['failed'][] = [
                        'email' => $email,
                        'reason' => 'Invalid email format',
                    ];
                    continue;
                }

                try {
                    // Generate password and create user
                    $password = PasswordGenerator::generate();
                    $name = explode('@', $email)[0]; // Use email prefix as default name

                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make($password),
                        'role' => 'user',
                    ]);

                    // Store plain password for admin reference
                    UserPassword::create([
                        'user_id' => $user->id,
                        'plain_password' => $password,
                    ]);

                    if ($sendEmails) {
                        $toEmail[] = ['user' => $user, 'email' => $email, 'password' => $password];
                    }

                    $results['created'][] = [
                        'email' => $email,
                        'name' => $name,
                        'password' => $password,
                    ];
                } catch (\Exception $e) {
                    $results['failed'][] = [
                        'email' => $email,
                        'reason' => 'Error creating user: ' . $e->getMessage(),
                    ];
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'An error occurred during bulk import: ' . $e->getMessage(),
            ], 500);
        }

        // Queue welcome emails now that the accounts are safely committed. Queueing
        // (rather than sending inline) returns this request instantly regardless of
        // batch size, and the 'bulk-emails' rate limiter on UserWelcome paces
        // delivery so the mailbox's SMTP sending limit is never exceeded.
        if (!empty($toEmail)) {
            $frontendUrls = config('app.frontend_url', 'http://localhost:3000');
            $appUrl = trim(explode(',', $frontendUrls)[0]);

            foreach ($toEmail as $entry) {
                try {
                    Mail::to($entry['email'])->queue(new UserWelcome($entry['user'], $entry['password'], $appUrl));
                } catch (\Exception $e) {
                    \Log::error("Failed to queue welcome email to {$entry['email']}: " . $e->getMessage());
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => sprintf(
                'Bulk import completed. Created: %d, Failed: %d, Skipped: %d',
                count($results['created']),
                count($results['failed']),
                count($results['skipped'])
            ),
            'results' => $results,
        ]);
    }

    /**
     * Parse emails from various formats.
     * Supports: comma-separated, newline-separated, space-separated
     */
    private function parseEmails(string $text): array
    {
        // Replace common separators with newlines
        $text = str_replace([',', ';', "\t"], "\n", $text);

        // Split by newlines and filter empty values
        $emails = array_filter(
            array_map('trim', explode("\n", $text)),
            fn($email) => !empty($email)
        );

        return array_values($emails);
    }
}

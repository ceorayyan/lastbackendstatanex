<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ComplaintController extends Controller
{
    /**
     * Show all complaints (admin only), with status filter + pagination.
     * Each row carries the submitting account's name/email via the
     * belongsTo(User) relationship — set server-side on submit, never
     * client-supplied.
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = Complaint::with('user:id,name,email');

        if (in_array($status, ['open', 'in_progress', 'resolved'], true)) {
            $query->where('status', $status);
        }

        $complaints = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(function ($complaint) {
                return [
                    'id' => $complaint->id,
                    'title' => $complaint->title,
                    'description' => $complaint->description,
                    'status' => $complaint->status,
                    'admin_notes' => $complaint->admin_notes,
                    'screenshot_url' => $complaint->screenshot_path
                        ? Storage::disk('public')->url($complaint->screenshot_path)
                        : null,
                    'created_at' => $complaint->created_at,
                    'user' => $complaint->user ? [
                        'id' => $complaint->user->id,
                        'name' => $complaint->user->name,
                        'email' => $complaint->user->email,
                    ] : null,
                ];
            });

        return Inertia::render('Admin/Complaints/Index', [
            'complaints' => $complaints,
            'filters' => [
                'status' => $status,
            ],
            'stats' => [
                'total' => Complaint::count(),
                'open' => Complaint::byStatus('open')->count(),
                'in_progress' => Complaint::byStatus('in_progress')->count(),
                'resolved' => Complaint::byStatus('resolved')->count(),
            ],
        ]);
    }

    /**
     * Update a complaint's status / admin notes (admin only).
     */
    public function update(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'status' => 'required|in:open,in_progress,resolved',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $complaint->update($validated);

        return redirect()->route('admin.complaints.index')->with('success', 'Complaint updated.');
    }
}

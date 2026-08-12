<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ComplaintController extends Controller
{
    /**
     * Submit a complaint/support ticket. Auth required (auth:sanctum) so the
     * submitting account is always taken from the authenticated request —
     * never trusted from client input.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:5000',
            'screenshot' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120', // 5MB
        ]);

        $screenshotPath = null;
        if ($request->hasFile('screenshot')) {
            $screenshotPath = $request->file('screenshot')->store('complaints', 'public');
        }

        $complaint = Complaint::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'screenshot_path' => $screenshotPath,
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Your complaint has been submitted. Our team will get back to you soon.',
            'complaint' => [
                'id' => $complaint->id,
                'title' => $complaint->title,
                'status' => $complaint->status,
                'created_at' => $complaint->created_at?->toISOString(),
                'screenshot_url' => $screenshotPath ? Storage::disk('public')->url($screenshotPath) : null,
            ],
        ], 201);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /**
     * Subscribe an email address to the newsletter (public endpoint).
     * Upserts by email so re-subscribing after an unsubscribe just clears
     * unsubscribed_at instead of creating a duplicate row.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|string|email|max:255',
            'source' => 'nullable|string|max:100',
        ]);

        $email = strtolower(trim($validated['email']));

        NewsletterSubscriber::updateOrCreate(
            ['email' => $email],
            [
                'source' => $validated['source'] ?? 'landing_page',
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ]
        );

        return response()->json([
            'message' => "Thanks! We'll keep you posted at {$email}.",
        ], 201);
    }
}

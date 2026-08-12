<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Get website settings (public endpoint).
     */
    public function getSettings()
    {
        $defaultSettings = [
            'website_name' => 'StataNex.Ai',
            'logo_url' => null,
            'contact_email' => 'support@statanex.com',
            'contact_phone' => '',
            'social_twitter' => '',
            'social_linkedin' => '',
            'social_facebook' => '',
            'social_instagram' => '',
            'social_github' => '',
        ];

        try {
            if (Storage::disk('local')->exists('settings.json')) {
                $settings = json_decode(Storage::disk('local')->get('settings.json'), true);
                
                // If logo_path exists, generate the correct URL for the frontend
                if (!empty($settings['logo_path'])) {
                    // Use the request URL to generate the logo URL
                    $backendUrl = rtrim(request()->getSchemeAndHttpHost(), '/');
                    $settings['logo_url'] = $backendUrl . '/storage/' . $settings['logo_path'];
                }
                
                return response()->json(array_merge($defaultSettings, $settings));
            }
        } catch (\Exception $e) {
            \Log::error('Failed to read settings: ' . $e->getMessage());
        }

        return response()->json($defaultSettings);
    }
}

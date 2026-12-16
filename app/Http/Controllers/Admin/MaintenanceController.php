<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class MaintenanceController extends Controller
{
    /**
     * Clear framework caches and ensure the storage symlink exists for authorized Admins.
     */
    public function clearCache(Request $request): JsonResponse|RedirectResponse
    {
        Artisan::call('optimize:clear');

        if (! file_exists(public_path('storage'))) {
            try {
                Artisan::call('storage:link');
            } catch (\Throwable $e) {
                Log::warning('Failed to create public storage symlink during maintenance.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Log::info('Admin executed maintenance cache clear.', [
            'user_id' => $request->user()?->id,
            'email' => $request->user()?->email,
            'environment' => app()->environment(),
            'ip' => $request->ip(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => true,
                'message' => 'Application caches cleared successfully.',
            ]);
        }

        return back()->with('success', 'Application caches cleared successfully.');
    }
}

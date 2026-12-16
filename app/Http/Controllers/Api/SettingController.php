<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateSettingRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        $setting = Setting::first();

        return response()->json([
            'status' => true,
            'data' => $setting,
        ]);
    }

    public function update(UpdateSettingRequest $request): JsonResponse
    {
        $data = $request->validated();

        $setting = Setting::firstOrCreate([]);

        DB::transaction(function () use ($request, $data, $setting) {

            $setting->site_name = $data['site_name'];
            $setting->footer_text = $data['footer_text'] ?? null;

            // Upload new logo and delete previous logo.
            if ($request->hasFile('logo')) {

                $this->deleteOldFile($setting->logo);

                $setting->logo = $this->uploadFile(
                    $request->file('logo'),
                    'logo'
                );
            }

            // Upload new favicon and delete previous favicon.
            if ($request->hasFile('favicon')) {

                $this->deleteOldFile($setting->favicon);

                $setting->favicon = $this->uploadFile(
                    $request->file('favicon'),
                    'favicon'
                );
            }

            $setting->save();
        });

        Cache::forget('app_settings');

        return response()->json([
            'status' => true,
            'message' => 'Settings updated successfully.',
            'data' => $setting->fresh(),
        ]);
    }

    /**
     * Upload logo or favicon.
     */
    private function uploadFile($file, string $name): string
    {
        $folder = public_path('uploads/settings');

        if (! File::exists($folder)) {
            File::makeDirectory($folder, 0755, true);
        }

        $fileName = $name . '-' . uniqid() . '.' .
            $file->getClientOriginalExtension();

        $file->move($folder, $fileName);

        return 'uploads/settings/' . $fileName;
    }

    /**
     * Delete previous logo or favicon.
     */
    private function deleteOldFile(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $folder = realpath(public_path('uploads/settings'));

        if ($folder === false) {
            return;
        }

        $filePath = public_path($path);
        $realFilePath = realpath($filePath);

        // Only delete files inside uploads/settings.
        if (
            $realFilePath !== false &&
            str_starts_with(
                $realFilePath,
                $folder . DIRECTORY_SEPARATOR
            ) &&
            File::isFile($realFilePath)
        ) {
            File::delete($realFilePath);
        }
    }
}

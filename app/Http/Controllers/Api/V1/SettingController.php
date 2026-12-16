<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\UpdateSettingRequest;
use App\Http\Resources\SettingResource;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

class SettingController extends BaseV1Controller
{
    public function index(): JsonResponse
    {
        $setting = Cache::rememberForever('app_settings', function () {
            return Setting::first();
        });

        if (! $setting) {
            return response()->json([
                'status' => true,
                'data' => null,
            ]);
        }

        return $this->item(new SettingResource($setting));
    }

    public function update(UpdateSettingRequest $request): JsonResponse
    {
        $data = $request->validated();

        $setting = Setting::firstOrCreate([]);

        $oldLogo = $setting->logo;
        $oldFavicon = $setting->favicon;

        $setting->site_name = $data['site_name'];
        $setting->footer_text = $data['footer_text'] ?? null;

        if ($request->hasFile('logo')) {
            $setting->logo = $this->uploadFile(
                $request->file('logo'),
                'logo'
            );
        }

        if ($request->hasFile('favicon')) {
            $setting->favicon = $this->uploadFile(
                $request->file('favicon'),
                'favicon'
            );
        }

        $setting->save();

        // Clear old files only after successful database save.
        if ($request->hasFile('logo')) {
            $this->deleteOldFile($oldLogo);
        }

        if ($request->hasFile('favicon')) {
            $this->deleteOldFile($oldFavicon);
        }

        // Clear cached application settings.
        Cache::forget('app_settings');

        return $this->item(
            new SettingResource($setting->fresh()),
            'Settings updated successfully.'
        );
    }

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

    private function deleteOldFile(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        $folder = realpath(public_path('uploads/settings'));

        if ($folder === false) {
            return;
        }

        $realFilePath = realpath(public_path($path));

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

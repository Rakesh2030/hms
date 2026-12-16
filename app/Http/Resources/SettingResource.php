<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'site_name' => $this->site_name,
            'logo_url' => $this->logo ? asset($this->logo) : null,
            'favicon_url' => $this->favicon ? asset($this->favicon) : null,
            'footer_text' => $this->footer_text,
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
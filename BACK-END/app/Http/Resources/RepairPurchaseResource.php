<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class RepairPurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $downloadPath = URL::temporarySignedRoute(
            'purchase-orders.download',
            now()->addMinutes(10),
            ['purchaseOrder' => $this->id],
            absolute: false,
        );

        return [
            'id' => $this->id,
            'file_path' => $this->file_path,
            'file_url' => rtrim(config('app.url'), '/').$downloadPath,
            'original_file_name' => $this->original_file_name,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'uploaded_by' => UserResource::make($this->whenLoaded('uploader')),
        ];
    }
}

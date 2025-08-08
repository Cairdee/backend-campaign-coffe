<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;

class PromotionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        $baseUrl = Config::get('app.url'); // Ambil dari .env (misalnya, https://10e5633bb6be.ngrok-free.app)
        $imagePath = $this->image ? basename($this->image) : null; // Ambil hanya nama file

        // Tambahkan subdirektori images/promotions/
        $fullImagePath = $imagePath ? 'images/promotions/' . $imagePath : null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'image' => $fullImagePath
                ? rtrim($baseUrl, '/') . '/storage/' . $fullImagePath
                : null,
        ];
    }
}

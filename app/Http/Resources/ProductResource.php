<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
{
    $baseUrl = Config::get('app.url');
    $imagePath = $this->image ? basename(trim($this->image)) : null;
    $fullImagePath = $imagePath ? 'images/menu/' . $imagePath : null;
    Log::info('Generated Image URL: ' . ($fullImagePath ? rtrim($baseUrl, '/') . '/storage/' . $fullImagePath : 'null'));
    return [
        'id' => $this->id,
        'name' => $this->name,
        'category' => $this->category->name ?? null,
        'price' => $this->price,
        'description' => $this->description,
        'rating' => $this->rating,
        'review_count' => $this->review_count,
        'stock' => $this->stock,
        'image' => $fullImagePath
                ? rtrim($baseUrl, '/') . '/storage/' . $fullImagePath
                : null,

    ];
}

}

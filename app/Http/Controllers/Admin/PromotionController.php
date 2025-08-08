<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\Request;
use App\Http\Traits\ResponseApi;
use App\Http\Resources\PromotionResource;

class PromotionController extends Controller
{
    use ResponseApi;

    public function index()
    {
        // Gunakan PromotionResource::collection untuk mengubah koleksi menjadi array dengan URL gambar
        return $this->success(PromotionResource::collection(Promotion::all()));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string',
            'image' => 'nullable|string',
        ]);

        // Jika ada image, pastikan path-nya benar
        if (!empty($validated['image'])) {
            $validated['image'] = basename($validated['image']);
        }

        $promotion = Promotion::create($validated);
        return $this->success(new PromotionResource($promotion), 201);
    }

    public function destroy($id)
    {
        Promotion::destroy($id);
        return $this->success(['message' => 'Promotion deleted']);
    }
}

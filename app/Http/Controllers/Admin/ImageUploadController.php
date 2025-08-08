<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Traits\ResponseApi;
use App\Http\Controllers\Controller;

class ImageUploadController extends Controller
{
    use ResponseApi;

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'type' => 'required|in:menu,promotion'
        ]);

        $type = $request->type;
        $path = $type === 'menu' ? 'images/menu' : 'images/promotions';

        if ($request->hasFile('image')) {
            // Generate unique filename
            $imageName = time() . '_' . uniqid() . '.' . $request->image->extension();

            // Store the file
            $request->image->storeAs('public/' . $path, $imageName);

            return $this->success([
                'filename' => $imageName,
                'path' => $path . '/' . $imageName
            ]);
        }

        return $this->error('No image file uploaded', 400);
    }
}

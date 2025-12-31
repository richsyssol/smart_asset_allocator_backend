<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GalleryController extends Controller
{
    public function getCategories(): JsonResponse
    {
        try {
            $categories = GalleryCategory::where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'slug', 'description']);

            return response()->json([
                'success' => true,
                'data' => $categories,
                'message' => 'Categories fetched successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Gallery categories error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch categories',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function getImages(Request $request): JsonResponse
    {
        try {
            $images = GalleryImage::with(['category' => function($query) {
                $query->where('is_active', true)
                      ->select('id', 'name', 'slug');
            }])
            ->whereHas('category', function($query) {
                $query->where('is_active', true);
            })
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'gallery_category_id', 'title', 'image_path', 'description', 'sort_order']);

            $transformedImages = $images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'title' => $image->title,
                    'image_path' => $image->image_path,
                    'image_url' => $image->image_url,
                    'description' => $image->description,
                    'sort_order' => $image->sort_order,
                    'category' => $image->category ? [
                        'id' => $image->category->id,
                        'name' => $image->category->name,
                        'slug' => $image->category->slug
                    ] : null
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $transformedImages,
                'message' => 'Images fetched successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Gallery images error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch images',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function getImagesByCategory($categorySlug): JsonResponse
    {
        try {
            $category = GalleryCategory::where('slug', $categorySlug)
                ->where('is_active', true)
                ->first();

            if (!$category) {
                return response()->json([
                    'success' => false,
                    'message' => 'Category not found'
                ], 404);
            }

            $images = $category->activeImages()
                ->get(['id', 'title', 'image_path', 'description', 'sort_order']);

            $transformedImages = $images->map(function ($image) {
                return [
                    'id' => $image->id,
                    'title' => $image->title,
                    'image_path' => $image->image_path,
                    'image_url' => $image->image_url,
                    'description' => $image->description,
                    'sort_order' => $image->sort_order
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'category' => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'description' => $category->description
                    ],
                    'images' => $transformedImages
                ],
                'message' => 'Category images fetched successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Gallery category images error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch category images',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SampleProductImageSeeder extends Seeder
{
    public function run(): void
    {
        $uploadDirectory = 'media/sample-products';
        $disk = Storage::disk('public');

        foreach (glob(resource_path('sample-product-images/H2-*.webp')) as $source) {
            $filename = basename($source);
            $path = $disk->putFileAs($uploadDirectory, new File($source), $filename);
            if ($path === false) {
                throw new RuntimeException("Không thể lưu ảnh sản phẩm mẫu $filename.");
            }

            DB::table('products')
                ->where('sku', pathinfo($filename, PATHINFO_FILENAME))
                ->where(fn ($query) => $query->whereNull('image')->orWhere('image', ''))
                ->update(['image' => $path]);
        }
    }
}

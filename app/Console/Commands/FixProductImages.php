<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class FixProductImages extends Command
{
    protected $signature   = 'products:fix-images {--all : Also replace images that admins uploaded}';
    protected $description = 'Point products at the bundled photos in public/images/products/{slug}.jpg (no hot-linking)';

    public function handle(): int
    {
        $updated = 0;

        foreach (Product::all() as $product) {
            $local = "images/products/{$product->slug}.jpg";
            $uploaded = $product->image_path && !str_starts_with($product->image_path, 'http') && !str_starts_with($product->image_path, 'images/');

            if ($uploaded && !$this->option('all')) {
                $this->line("• kept uploaded image: {$product->slug}");
                continue;
            }
            if (!is_file(public_path($local))) {
                $this->warn("✗ no bundled image for: {$product->slug}");
                continue;
            }
            if ($product->image_path !== $local) {
                $product->update(['image_path' => $local]);
                $this->info("✓ {$product->slug}");
                $updated++;
            }
        }

        $this->newLine();
        $this->info("Done! {$updated} products updated.");
        return self::SUCCESS;
    }
}

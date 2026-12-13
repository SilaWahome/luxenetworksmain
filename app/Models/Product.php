<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $table = 'shop_products';

    protected $fillable = [
        'name',
        'description',
        'cost_price',
        'selling_price',
        'image_url',
        'stock',
    ];

    /**
     * Always return a proper absolute URL for the product image.
     * Handles both legacy "/storage/products/..." paths and clean "products/..." paths.
     */
    public function getImageUrlAttribute($value): ?string
    {
        if (!$value) return null;

        // If already a full URL, return as-is
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        // Strip any leading /storage/ prefix (legacy format)
        $relativePath = ltrim($value, '/');
        if (str_starts_with($relativePath, 'storage/')) {
            $relativePath = substr($relativePath, strlen('storage/'));
        }

        // Use asset() so URLs automatically match the active host & subdirectory (localhost or production)
        return asset('storage/' . $relativePath);
    }

    /**
     * Get the numeric price converted to the target or current session currency.
     * Base prices in DB (selling_price) are stored in USD.
     * Rates: 1 USD = 130 KES, 1 USD = 4000 UGX.
     */
    public function getConvertedPrice($currency = null)
    {
        if (!$currency) {
            $currency = session()->get('currency', 'USD');
        }
        $currency = strtoupper((string) $currency);
        $priceUsd = (float) $this->selling_price;

        if ($currency === 'UGX') {
            return round($priceUsd * 4000);
        }
        if ($currency === 'KES') {
            return round($priceUsd * 130, 2);
        }

        return round($priceUsd, 2);
    }

    /**
     * Get the formatted price with the currency symbol.
     */
    public function getFormattedPrice($currency = null)
    {
        if (!$currency) {
            $currency = session()->get('currency', 'USD');
        }
        $currency = strtoupper((string) $currency);
        $convertedPrice = $this->getConvertedPrice($currency);

        if ($currency === 'UGX') {
            return 'UGX ' . number_format($convertedPrice, 0);
        }
        if ($currency === 'KES') {
            return 'KES ' . number_format($convertedPrice, 0);
        }

        return '$' . number_format($convertedPrice, 2);
    }

    public function getFormattedUsdPrice(): string
    {
        return '$' . number_format((float) $this->selling_price, 2);
    }
}


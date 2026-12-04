<?php

namespace App\Models;

use Spatie\MediaLibrary\MediaCollections\Models\Media as BaseMedia;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\Support\PathGenerator\PathGeneratorFactory;

class TenantMedia extends BaseMedia
{
    /**
     * Constants for Letter Media status (visibility)
     */
    const STATUS_PUBLISHED = "publish";
    const STATUS_PRIVATE = "private";

    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        if (function_exists('tenancy') && tenancy()->initialized) {
            $this->setTable(tenancy()->tenant->table_prefix . '__media');
        }
    }

    public function newQuery()
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            return parent::newQuery()->from(tenancy()->tenant->table_prefix . '__media');
        }

        return parent::newQuery();
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function ($media) {
            if (function_exists('tenancy') && tenancy()->initialized) {
                $media->setTable(tenancy()->tenant->table_prefix . '__media');
            }

            // Ensure unique filename
            if (!$media->file_name) {
                $media->file_name = \Illuminate\Support\Str::uuid() . '.' . pathinfo($media->name, PATHINFO_EXTENSION);
            }

            // Remove 'conversions_disk' column to avoid SQL errors
            unset($media->attributes['conversions_disk']);

            // Move generated_conversions from custom_properties to its own JSON column
            $custom = $media->custom_properties;
            if (isset($custom['generated_conversions'])) {
                $media->generated_conversions = json_encode($custom['generated_conversions']);
                unset($custom['generated_conversions']);
                $media->custom_properties = $custom;
            }
        });

        static::updating(function ($media) {
            // Remove 'conversions_disk' to prevent update errors
            unset($media->attributes['conversions_disk']);

            $custom = $media->custom_properties;
            if (isset($custom['generated_conversions'])) {
                $media->generated_conversions = json_encode($custom['generated_conversions']);
                unset($custom['generated_conversions']);
                $media->custom_properties = $custom;
            }
        });
    }

    /**
     * Fix UUID issues by ensuring correct filename structure.
     */
    public function getUuidAttribute()
    {
        return pathinfo($this->file_name, PATHINFO_FILENAME);
    }

    public function setUuidAttribute($value)
    {
        $this->attributes['file_name'] = $value . '.' . pathinfo($this->name, PATHINFO_EXTENSION);
    }

    public function getHighestOrderNumber(): int
    {
        return static::query()
            ->from(tenancy()->tenant->table_prefix . '__media')
            ->where('model_type', $this->model_type)
            ->where('model_id', $this->model_id)
            ->max('order_column') ?? 0;
    }

    /**
     * Build the original or conversion path relative to its storage disk
     * Bypass conversion registration so existing watermarks can still be located when the logo file is missing and Letter no longer registers that conversion
     */
    public function getLetterMediaPath(string $conversionName = ''): string
    {
        if ($conversionName === '') {
            return $this->getPathRelativeToRoot();
        }

        $pathGenerator = PathGeneratorFactory::create($this);
        $conversion = Conversion::create($conversionName)->keepOriginalImageFormat();

        return $pathGenerator->getPathForConversions($this) . $conversion->getConversionFile($this);
    }

    public function getUrl(string $conversionName = ''): string
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            $tenantPrefix = tenancy()->tenant->table_prefix;

            if ($conversionName && !$this->hasGeneratedConversion($conversionName)) {
                $conversionName = '';
            }
            $path = implode('/', array_map('rawurlencode', explode('/', $this->getLetterMediaPath($conversionName))));

            return asset("storage/{$tenantPrefix}/{$path}");
        }

        return parent::getUrl($conversionName);
    }
}

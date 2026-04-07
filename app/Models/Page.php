<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Page extends Model
{
    use HasTranslations, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'is_active',
    ];

    public $translatable = [
        'title',
        'slug',
        'content',
    ];

    /**
     * Get slug for current locale with fallback
     */
    public function getCurrentSlugAttribute()
    {
        return $this->getTranslation('slug', app()->getLocale())
            ?? $this->getTranslation('slug', 'en');
    }

    /**
     * Generate page URL safely
     */
    public function getUrlAttribute()
    {
        return route('pages.show', $this->current_slug);
    }
}

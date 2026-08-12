<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryCustomRequest extends Model
{
    use HasFactory;

    public const TYPE_GENERAL = 'general';
    public const TYPE_ICE = 'ice';
    public const TYPE_SUGAR = 'sugar';

    protected $fillable = [
        'category_id',
        'type',
        'name',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}

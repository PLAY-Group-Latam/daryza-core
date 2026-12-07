<?php

namespace App\Models\Blogs;

use App\Casts\SafeHtml;
use App\Models\Metadata;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Blog extends Model
{
  use HasFactory, HasUlids;

  protected $table = 'blogs';
  protected $keyType = 'string';
  public $incrementing = false;

  protected $fillable = [
    'title',
    'slug',
    'description',
    'content',
    'image',
    'visibility',
    'author',
    'miniature',
    'publication_date',
  ];

  protected $casts = [
    'content' => SafeHtml::class,
  ];

  protected $appends = ['legacy_path'];

  public function metadata()
  {
    return $this->morphOne(Metadata::class, 'metadatable');
  }


  /**
   * Relación muchos a muchos con BlogCategory
   */
  public function categories(): BelongsToMany
  {
    return $this->belongsToMany(
      BlogCategory::class,
      'blog_category_blog',
      'blog_id',
      'category_id'
    )->withTimestamps();
  }
  protected function legacyPath(): Attribute
{
    return Attribute::get(fn () => $this->publication_date
        ? '/' . Carbon::parse($this->publication_date)->format('Y/m/d') . '/' . $this->slug . '/'
        : null);
}
}
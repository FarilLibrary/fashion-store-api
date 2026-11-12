<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
use SoftDeletes;
protected $fillable = ['category_id', 'name', 'slug', 'description', 'base_price', 'is_active'];
protected $casts = ['is_active' => 'boolean'];

public function category() { return $this->belongsTo(Category::class); }
public function variants() { return $this->hasMany(ProductVariant::class); }
public function images() { return $this->hasMany(ProductImage::class); }
}

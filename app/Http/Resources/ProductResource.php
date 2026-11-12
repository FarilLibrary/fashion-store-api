<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Filament\Resources\Products\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'slug'        => $this->slug,
            'description' => $this->description,
            'price_from'  => $this->min_price,
            'price_to'    => $this->max_price,
            'total_stock' => $this->total_stock,
            'category'    => new CategoryResource($this->whenLoaded('category')),
            'variants'    => ProductVariantResource::collection($this->whenLoaded('variants')),
            'images'      => ProductImageResource::collection($this->whenLoaded('images')),
        ];
    }
    public static function getRelations(): array
{
    return [
        VariantsRelationManager::class,
        ImagesRelationManager::class,
    ];
}
}

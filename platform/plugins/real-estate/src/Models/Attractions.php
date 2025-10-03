<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Traits\EnumCastable;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Slug\Models\Slug;
use Illuminate\Support\Arr;
use Botble\Base\Models\BaseModel;

class Attractions extends BaseModel
{
    protected $table = 're_attractions';

    protected   $guarded=[];


     protected $fillable = [
        'type',
        'title',
        'image',
        'icon',
        'location',
        'lat',
        'long',
    ];


    public function projectAttractions(): HasMany
    {
        return $this->hasMany(ProjectAttractions::class, 'attraction_id');
    }




        public function propertyAttractions(): HasMany
    {
        return $this->hasMany(PropertyAttractions::class, 'attraction_id');
    }



      public function getIconImageAttribute(): ?string
    {
        return Arr::first($this->icon) ?? null;
    }

//     public function developers()
// {
//     return $this->hasManyThrough(
//         Investor::class,
//         Project::class,
//         'dubai_location_id', // FK on projects
//         'id',                // PK on investors
//         'id',                // PK on locations
//         'investor_id'        // FK on projects
//     )->distinct(); // Only unique investors
// }




    public function slug()
    {
        return $this->morphOne(Slug::class, 'reference', 'reference_type', 'reference_id');
    }



}

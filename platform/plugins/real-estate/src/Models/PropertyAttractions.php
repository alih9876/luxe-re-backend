<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Traits\EnumCastable;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Slug\Models\Slug;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;


class PropertyAttractions extends BaseModel
{
    protected $table = 're_property_attractions';

    protected   $guarded=[];


     protected $fillable = [
        'attraction_id',
        'property_id',
        'title'
    ];



        public function attraction(): BelongsTo
    {
        return $this->belongsTo(Attractions::class, 'attraction_id');
    }



          public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }










}

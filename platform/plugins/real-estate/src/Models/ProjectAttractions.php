<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Traits\EnumCastable;
use Botble\Base\Enums\BaseStatusEnum;
use Botble\Slug\Models\Slug;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectAttractions extends BaseModel
{
    protected $table = 're_project_attractions';

    protected   $guarded=[];


     protected $fillable = [
        'attraction_id',
        'project_id',
         'title'
    ];



        public function attraction(): BelongsTo
    {
        return $this->belongsTo(Attractions::class, 'attraction_id')->withDefault();
    }




          public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

//     public function properties(): HasMany
//     {
//         return $this->hasMany(Property::class, 'dubai_location_id');
//     }


//    public function projects()
// {
//     return $this->hasMany(Project::class, 'dubai_location_id');
// }








}

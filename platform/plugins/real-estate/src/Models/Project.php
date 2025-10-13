<?php

namespace Botble\RealEstate\Models;

use Botble\Base\Models\BaseModel;
use Botble\Base\Traits\EnumCastable;
use Botble\Location\Models\City;
use Botble\RealEstate\Models\DubaiLocations;
use Botble\RealEstate\Enums\ProjectStatusEnum;
use Botble\Slug\Traits\SlugTrait;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

class Project extends BaseModel
{
    use SlugTrait;
    use EnumCastable;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 're_projects';

    /**
     * @var array
     */
    protected $fillable = [
        'name',
        'description',
        'content',
        'location',
        'images',
        'status',
        'is_featured',
        'investor_id',
        'number_block',
        'number_floor',
        'number_flat',
        'date_finish',
        'amenities',
        'date_sell',
        'price_from',
        'price_to',
        'currency_id',
        'city_id',
        'author_id',
        'author_type',
        'category_id',
        'brochure',
        'payment_plan',
        'video',
        'main_image',
        'amenity_text',
        'dld_waiver',
        'agent_id',
        'number_bedroom',
        'number_bathroom',
        'floor_plan',
        'permit_number',
        'living_type',
        'Community',
        'subcommunity',
        'payment_plan_single',
        'banner_image',
        'banner_image_updated',
        'completion_status',
        'project_ref_number',
        'area_from',
        'area_to',
        'dubai_location_id',
        'is_dubai',
        'lat',
        'long',
        'faqs',
        'floor_plan_details',
        'qr_code',
        'qr_code_desc',
        'logo',
        'new_launch',
        'content_bayut',
        'content_property_finder',
        'content_dubizzle',
        'bedroom_option',
        'installments',
        'installment_details',
        'xml_feed',
        'bayut_feed',
        'dubizzle_feed',
          'attraction_desc',
            'attraction_secondary_title',
            'attraction_secondary_desc',
            'attraction_secondary_image',
            'features_text',
            'investment_potential',
            'brochure_image',
            'gallery_interior',
        'generic_feed'
    ];

  
    /**
     * @var array
     */
    protected $casts = [
        'status' => ProjectStatusEnum::class,
        'images' => 'array',
        'brochure' => 'array',
        'payment_plan' => 'array',
        'floor_plan' => 'array',
        'gallery_interior' => 'array',
        'banner_image' => 'array',
        'main_image' => 'array',
        'project_attractions' => 'array',
    ];

    public function project_categories(){
        return $this->hasMany('Botble\RealEstate\Models\ProjectCategories','project_id','id');
    } 
    

 
    /**
     * @return HasMany
     */
    public function property(): HasMany
    {
        return $this->hasMany(Property::class, 'project_id');
    }


     public function projectSites(): HasMany
    {
        return $this->hasMany(ProjectSite::class, 'project_id');
    }

    

        public function projectFloorPlans(): HasMany
    {
        return $this->hasMany(ProjectFloorPlan::class, 'project_id');
    }

        public function projectAttractions(): HasMany
    {
        return $this->hasMany(ProjectAttractions::class, 'project_id');
    }


        public function projectAttractionsData()
    {
        return $this->belongsToMany(
            \Botble\RealEstate\Models\Attractions::class, 
            're_project_attractions', 
            'project_id', 
            'attraction_id'
        )->withPivot('title');
    }


    public function dubaiLocation()
    {
        return $this->belongsTo(DubaiLocations::class);
    }



       public function dubai_location(): BelongsTo
    {
        return $this->belongsTo(DubaiLocations::class, 'dubai_location_id')->withDefault();
    }

    


    /**
     * @param string $value
     * @return array
     */
    public function getImagesAttribute($value)
    {
        try {
            if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];
        } catch (Exception $exception) {
            return [];
        }
    }



     public function getGalleryInteriorAttribute($value)
    {
        try {

            if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];

        } catch (Exception $exception) {
            return [];
        }
    }

    
      /**
     * @return MorphTo
     */
    public function author(): MorphTo
    {
        if (!is_plugin_active('vendor')) {
            return $this->morphTo(null, User::class)->withDefault();
        }

        return $this->morphTo()->withDefault();
    }

    
    /**
     * @param string $value
     * @return array
     */
    public function getBannerImageAttribute($value)
    {
        try {

            if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];

        } catch (Exception $exception) {
            return [];
        }
    }

    //  /**
    //  * @return string|null
    //  */
    // public function getMainImageAttribute(): ?string
    // {
    //     if($this->main_image != null && !empty($this->main_image))
    //         return $this->main_image;

    //     return Arr::first($this->images) ?? null; 
    // }


    /**
     * @return string|null
     */
    public function getImageAttribute(): ?string
    {
        $images = $this->images;
    
        // Decode if it's a JSON string
        if (is_string($images)) {
            $decoded = json_decode($images, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $images = $decoded;
            } else {
                // Fallback: treat invalid string as empty
                $images = [];
            }
        }
    
        // Ensure it's an array before passing to Arr::first
        if (!is_array($images)) {
            $images = [];
        }
    
        return Arr::first($images) ?? null;
    }





    public function getSecondImageAttribute(): ?string
    {
        $images = $this->images;

        if (!is_array($images) || count($images) < 2) {
            return null;
        }

        $values = array_values($images); // Ensure sequential keys
        return $values[1] ?? null;
    }



    /**
     * @return string|null
     */
    // public function getBannerAttribute(): ?string
    // {
    //     // dd($this->banner_image);
    //     return Arr::first($this->banner_image) ?? null;
    // }

    public function getBannerAttribute(): ?string
    {
        $banners = $this->banner_image;

        // Decode if it's a JSON string
        if (is_string($banners)) {
            $decoded = json_decode($banners, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $banners = $decoded;
            } else {
                // Fallback: treat invalid string as empty
                $banners = [];
            }
        }

        // Ensure it's an array before passing to Arr::first
        if (!is_array($banners)) {
            $banners = [];
        }

        return Arr::first($banners) ?? null;
    }
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'agent_id')->withDefault();
    }

    /**
     * @param string $value
     */
    /*public function setDateFinishAttribute(?string $value): void
    {
        $this->attributes['date_finish'] = Carbon::parse($value)->toDateString();
    }*/

    /**
     * @param string $value
     */
    public function setDateSellAttribute(?string $value): void
    {
        $this->attributes['date_sell'] = Carbon::parse($value)->toDateString();
    }

    /**
     * @return BelongsTo
     */
    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class)->withDefault();
    }

    /**
     * @return BelongsToMany
     */
    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 're_project_features', 'project_id', 'feature_id');
    }

    /**
     * @return BelongsTo
     */
    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class)->withDefault();
    }

    /**
     * @return BelongsTo
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class)->withDefault();
    }

    /**
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id')->withDefault();
    }


    /**
     * @param string $value
     * @return array
     */
    public function getFloorPlanAttribute($value)
    {
        try {
            if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];
        } catch (Exception $exception) {
            return [];
        }
    }

    /**
     * @param string $value
     * @return array
     */
    public function getBrochureAttribute($value)
    {
        try {
           
            if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];



            // if (empty($value) || $value === '[null]' || $value === '[]') {
            //     return [];
            // }
        
            //  // First, clean the string (remove extra escape slashes)
            // $cleaned = stripslashes($value);
         
            // // Decode once
            // $decoded = json_decode($cleaned, true);
             
            // // If it’s still a string, decode again
            // if (is_string($decoded)) {
            //     $decoded = json_decode($decoded, true);
            // }
         
            // // Ensure array
            // return is_array($decoded) ? $decoded : [];
        } catch (Exception $exception) {
            return [];
        }
    }

    /**
     * @param string $value
     * @return array
     */
    public function getSingleBrochureAttribute($value)
    {
         $brochures = $this->brochure;

        // Decode if it's a JSON string
        if (is_string($brochures)) {
            $decoded = json_decode($brochures, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $brochures = $decoded;
            } else {
                // Fallback: treat invalid string as empty
                $brochures = [];
            }
        }

        // Ensure it's an array before passing to Arr::first
        if (!is_array($brochures)) {
            $brochures = [];
        }

        return Arr::first($brochures) ?? null;
    }

    

    /**
     * @param string $value
     * @return array
     */
    public function getPaymentPlanAttribute($value)
    {
        try {
            if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];
        } catch (Exception $exception) {
            return [];
        }
    }

    /**
     * @param string $value
     * @return array
     */
    public function getPaymentPlansAttribute($value)
    {
        try {
             if (empty($value) || $value === '[null]' || $value === '[]') {
                return [];
            }
            // Case 2: already an array
            if (is_array($value)) {
                return $value;
            }

           
             // Case 3: string → clean slashes then decode
            if (is_string($value)) {
                $cleaned = $value;
             
                if (
                    strlen($cleaned) > 2 &&
                    str_starts_with($cleaned, '"') &&
                    str_ends_with($cleaned, '"') &&
                    (strpos($cleaned, '[', 1) !== false || strpos($cleaned, '{', 1) !== false)
                ) 
                {
                    $cleaned = trim($cleaned, '"');
                }
                
                // 🔹 Remove escape slashes
                $cleaned = stripslashes($cleaned);
                 
                // Decode JSON
                $decoded = json_decode($cleaned, true);
                // If decoding still gives a string (double-encoded JSON), decode again
                if (is_string($decoded)) {
                    $decoded = json_decode($decoded, true);
                }

                return is_array($decoded) ? $decoded : [];
            }
            return json_decode($value) ?: [];
        } catch (Exception $exception) {
            return [];
        }
    }

    public function getPdfFloorPlanAttribute()
    {
        try {
            /*if ($value === '[null]' || $value === '[]') {
                return [];
            }*/
        if (is_string($this->floor_plan)) {
            $fps = json_decode($this->floor_plan);
            if(is_array($fps) &&!empty($fps)){
                foreach ($fps as $fp) {
                    if(strpos($fp, ".pdf") === true){
                        return $fp;
                    }
                }
            }
        }
           


            // return json_decode($value) ?: [];
        } catch (Exception $exception) {
            return [];
        }

        // return Arr::first($this->images) ?? null;
    }


}

<?php

namespace Botble\RealEstate\Models;

use Botble\RealEstate\Enums\ConsultStatusEnum;
use Botble\Base\Traits\EnumCastable;
use Illuminate\Support\Facades\Crypt;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consult extends BaseModel
{
    use EnumCastable;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'consults';

    /**
     * @var array
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'content',
        'project_id',
        'property_id',
        'template_id',
        'project_site_id',
        'status',
        'source',
        'lead_number',
        'property_type_id',
        'property_ref_no',
         'has_invested_before',
         'category_id',
         'is_brochure',
         'is_floor_plan',
        'lead_date'
    ];


     public function consultEmails(): HasMany
    {
        return $this->hasMany(ConsultEmail::class, 'consult_id');
    }


     // Encrypt before saving to database
     public function setEmailAttribute($value)
     {
         $this->attributes['email'] = Crypt::encryptString($value);
     }

     public function setPhoneAttribute($value)
     {
         $this->attributes['phone'] = Crypt::encryptString($value);
     }

     // Decrypt when retrieving from database
    public function getEmailAttribute($value)
    {
        return Crypt::decryptString($value);
    }

    public function getPhoneAttribute($value)
    {
        return Crypt::decryptString($value);
    }
    


     public function getEmailOriginalAttribute($value)
    {
        return Crypt::decryptString($value);
    }

    public function getPhoneOriginalAttribute($value)
    {
        return Crypt::decryptString($value);
    }


    /**
     * @var array
     */
    protected $casts = [
        'status' => ConsultStatusEnum::class,
    ];

    /**
     * @return BelongsTo
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }
}

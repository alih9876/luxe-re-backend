<?php

namespace Botble\RealEstate\Models;

use Botble\RealEstate\Enums\ConsultStatusEnum;
use Botble\Base\Traits\EnumCastable;
use Illuminate\Support\Facades\Crypt;
use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsultEmail extends BaseModel
{
    use EnumCastable;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'consult_emails';

    /**
     * @var array
     */
    protected $fillable = [
        'consult_id',
        'email',
        'is_brochure',
        'is_floor_plan',
        'lead_date'
    ];

   
    public function consult(): BelongsTo
    {
        return $this->belongsTo(Consult::class);
    }

 
}

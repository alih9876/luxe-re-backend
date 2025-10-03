<?php

namespace Botble\RealEstate\Http\Requests;

use Botble\RealEstate\Enums\ProjectStatusEnum;
use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class AttractionRequest extends Request
{

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'type'         => 'required|max:120',
            'title'         => 'required|max:120',
            // 'image'         => 'required',
            // 'icon'         => 'required',
            'location'         => 'required',
            'lat'         => 'required',
            'long'         => 'required',
        ];
    }
}

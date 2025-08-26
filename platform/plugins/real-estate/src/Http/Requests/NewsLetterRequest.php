<?php

namespace Botble\RealEstate\Http\Requests;


use Botble\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class NewsLetterRequest extends Request
{
   
    public function rules()
    {
        return [
            'email'   => 'required|email',
        ];
    }

    public function messages()
    {
        return [
            'email.required'                => trans('plugins/contact::contact.email.required'),
            'email.email'                   => trans('plugins/contact::contact.email.email'),
        ];
    }

}

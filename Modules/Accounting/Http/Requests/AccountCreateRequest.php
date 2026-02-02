<?php

namespace Modules\Accounting\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AccountCreateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'code' => ['required', 'max:8', 'unique:accounts,code'],
            'name' => ['required'],
            'parent_id' => ['required'],
            'type' => ['in:Assets,Liabilities,Equity,Revenues,Expenses'],
            'postable' => ['in:Y,N'],            
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }
}

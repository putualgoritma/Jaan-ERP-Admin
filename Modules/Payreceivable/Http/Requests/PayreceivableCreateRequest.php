<?php

namespace Modules\Payreceivable\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayreceivableCreateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'code' => ['required', 'string', 'max:14', 'unique:payreceivables,code'],
            'register' => ['required', 'date'],
            'amount' => ['required', 'decimal:0'],
            'type' => ['in:payable,receivable'],
            'status' => ['in:pending,approved,close'],
            'user_id' => ['required', 'integer'],
            'account_id' => ['required', 'integer'],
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

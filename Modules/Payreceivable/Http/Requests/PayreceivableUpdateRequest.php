<?php

namespace Modules\Payreceivable\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayreceivableUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules($id = null)
    {
        return [
            'code' => ['string', 'max:14', 'unique:payreceivables,code' . $id],
            'register' => ['date'],
            'amount' => ['decimal:0'],
            'type' => ['in:payable,receivable'],
            'status' => ['in:pending,approved,close'],
            'user_id' => ['integer'],
            'account_id' => ['integer'],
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

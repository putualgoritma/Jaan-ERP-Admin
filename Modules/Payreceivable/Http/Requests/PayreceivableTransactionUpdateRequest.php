<?php

namespace Modules\Payreceivable\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayreceivableTransactionUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules($id = null)
    {
        return [
            'code' => ['string', 'max:14', 'unique:payreceivable_transaction,code' . $id],
            'title' => ['string'],
            'memo' => ['string'],
            'register' => ['date'],
            'amount' => ['decimal:0'],
            'type' => ['in:D,C'],
            'status' => ['in:pending,approved,close'],
            'payreceivable_id' => ['integer'],
            'account_id' => ['integer'],
            'ledger_id' => ['integer'],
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

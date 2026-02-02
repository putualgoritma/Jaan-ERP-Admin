<?php

namespace Modules\Payreceivable\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PayreceivableTransactionCreateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'code' => ['required', 'string', 'max:14', 'unique:payreceivable_transaction,code'],
            'title' => ['required', 'string'],
            'memo' => ['required', 'string'],
            'register' => ['required', 'date'],
            'amount' => ['required', 'decimal:0'],
            'type' => ['in:D,C'],
            'status' => ['in:pending,approved,close'],
            'payreceivable_id' => ['required', 'integer'],
            'account_id' => ['required', 'integer'],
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

<?php

namespace Modules\Trades\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RefillcontainersUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules($id = null)
    {
        return [
            'product_id' => 'required',
            'transaction_id' => 'required',
            'amount' => 'required',
            'model' => ['required','in:empty,filled,reject'],
            'type' => ['required','in:D,C'],
            'register' => 'required',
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

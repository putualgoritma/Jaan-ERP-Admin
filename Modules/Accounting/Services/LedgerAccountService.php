<?php

namespace Modules\Accounting\Services;

use Illuminate\Http\Request;
use Modules\Accounting\Entities\LedgerAccount as Model;
use Modules\Accounting\Http\Requests\LedgerAccountCreateRequest;
use Modules\Accounting\Http\Requests\LedgerAccountUpdateRequest;
use Validator;

class LedgerAccountService
{
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->createRequest = new LedgerAccountCreateRequest();
        $this->updateRequest = new LedgerAccountUpdateRequest();
    }

    public function store(Request $request)
    {
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::create($data);
            $row = $row->refresh();
            return sendResponse($row, 'Data store successfully', 'plain');
        }
    }

    public function update(Request $request)
    {
        //if data not exist
        if (!($row = Model::where('id', $request->id)->exists())) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data update error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::find($request->id);
            $row->fill($data)->save();
            return sendResponse($row, 'Data update successfully', 'plain');
        }
    }

    public function destroy(Request $request)
    {
        Model::FilterDelete($request)->delete();
    }
}

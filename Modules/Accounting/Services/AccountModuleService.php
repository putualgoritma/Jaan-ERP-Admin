<?php

namespace Modules\Accounting\Services;

use Illuminate\Http\Request;
use Modules\Accounting\Entities\AccountModule as Model;
use Modules\Accounting\Http\Requests\AccountModuleCreateRequest;
use Modules\Accounting\Http\Requests\AccountModuleUpdateRequest;
use Validator;

class AccountModuleService
{
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->createRequest = new AccountModuleCreateRequest();
        $this->updateRequest = new AccountModuleUpdateRequest();
    }

    public function show(Request $request)
    {
        $row = Model::select('*')->FilterInput($request)->with('accounts')->first();

        return sendResponse($row, 'Data index successfully', 'plain');
    }
    
    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->FilterInput()
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->FilterInput($request)->get();
        }

        return sendResponse($rows, 'Data index successfully', 'plain');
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
        //if row not exist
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
}

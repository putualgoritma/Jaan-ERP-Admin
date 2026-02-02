<?php

namespace Modules\Trades\Services;

use Illuminate\Http\Request;
use Modules\Trades\Entities\ProductUnits as Model;
use Modules\Trades\Http\Requests\ProductUnitCreateRequest;
use Modules\Trades\Http\Requests\ProductUnitUpdateRequest;
use Validator;

class ProductUnitService
{
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->createRequest = new ProductUnitCreateRequest();
        $this->updateRequest = new ProductUnitUpdateRequest();
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->with('contact')
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->with('contact')->get();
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
        }
        //store
        $row = Model::create($data);
        $row = $row->refresh();

        return sendResponse($row, 'Data store successfully', 'plain');
    }

    public function update(Request $request)
    {
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data update error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        }
        //update
        $row = Model::find($request->id);
        $row->fill($data)->save();

        return sendResponse($row, 'Data update successfully', 'plain');
    }
}

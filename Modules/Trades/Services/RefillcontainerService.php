<?php

namespace Modules\Trades\Services;

use Illuminate\Http\Request;
use Modules\Trades\Entities\Refillcontainers as Model;
use Modules\Trades\Http\Requests\RefillcontainersCreateRequest;
use Modules\Trades\Http\Requests\RefillcontainersUpdateRequest;
use Validator;

class RefillcontainerService
{
   private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->createRequest = new RefillcontainersCreateRequest();
        $this->updateRequest = new RefillcontainersUpdateRequest();
    }

    public function patch(Request $request)
    {
        //if row not exist
        if (!($row = Model::where('id', $request->id)->exists())) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        $row = Model::find($request->id);
        $data = array_merge($request->all());
        $row->fill($data)->save();
        return sendResponse($row, 'Data Patch successfully', 'plain');
    }
    
   public function index(Request $request)
    {
        $rows = Model::select('*')->with('products')->with('transactions')->with('users')
            ->FilterInput($request)
            ->SetOrderBy($request)
            ->paginate($request->per_page, ['*'], 'page', $request->page);

        // $rows[] = ['code' => $code];

        return sendResponse($rows, 'Data index successfully', 'plain');
    }    

    public function store(Request $request)
    {
        //check register
        if (!isset($request->register)) {
            $register = date('Y') . '-' . date('m') . '-' . date('d');
            $request->request->add(['register' => $register]);
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            //create
            $row = Model::create($data);
            return sendResponse($row, 'Data store successfully', 'plain');
        }
    }

    public function update(Request $request)
    {
        //check register
        if (!isset($request->register)) {
            $register = date('Y') . '-' . date('m') . '-' . date('d');
            $request->request->add(['register' => $register]);
        }

        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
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

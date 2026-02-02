<?php

namespace Modules\Trades\Services;

use Illuminate\Http\Request;
use Modules\Trades\Entities\Products as Model;
use Modules\Trades\Http\Requests\ProductsCreateRequest;
use Modules\Trades\Http\Requests\ProductsUpdateRequest;
use Modules\Trades\Services\ProductQtyPriceService;
use Validator;

class ProductService
{
    private $productQtyPriceService;
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->productQtyPriceService = new ProductQtyPriceService();
        $this->createRequest = new ProductsCreateRequest();
        $this->updateRequest = new ProductsUpdateRequest();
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
    
    public function getStock($id)
    {
        $row = Model::selectRaw('products.cogs, SUM(CASE WHEN product_inventories.type = "D" THEN qty ELSE 0 END) as totalD, SUM(CASE WHEN product_inventories.type = "C" THEN qty ELSE 0 END) as totalC')
            ->leftJoin('product_inventories', 'product_inventories.product_id', '=', 'products.id')
            ->groupBy('products.id')
            ->where('products.id', $id)
            ->first();

        return sendResponse($row, 'Data index successfully', 'plain');
    }

    public function index(Request $request)
    {
        $rows = Model::with('productUnits')->with('productQtyPrices')->with('product_materials.units')->with('units')->selectRaw('products.*, SUM(CASE WHEN product_inventories.type = "D" THEN qty ELSE 0 END) as inProudct, SUM(CASE WHEN product_inventories.type = "C" THEN qty ELSE 0 END) as outProudct')
            ->leftJoin('product_inventories', 'product_inventories.product_id', '=', 'products.id')
            ->groupBy('products.id')
            ->FilterInput($request)
            ->SetOrderBy($request)
            ->paginate($request->per_page, ['*'], 'page', $request->page);

        // $rows[] = ['code' => $code];

        return sendResponse($rows, 'Data index successfully', 'plain');
    }    

    public function store(Request $request)
    {
        //check code
        if (!isset($request->code)) {
            $code = $this->codeGenerate();
            $request->request->add(['code' => $code]);
        }

        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            //create
            $row = Model::create($data);
            //store list_price
            if (count($request->list_price) > 0) {
                foreach ($request->list_price as $value) {
                    $requestData = setRequest(['product_id' => $row->id, "price" => $value['price'], "qty" => $value['qty']]);
                    $responseData = $this->productQtyPriceService->store($requestData);
                    if (!$responseData->success) {
                        return sendError($responseData->message, '', '404', 'plain');
                    }
                }
            }
            //sync materials
            if (count($request->materials) > 0) {
                if ($request->materials) {
                    foreach ($request->materials as $material) {
                        $materials[] = ['child_id' => $material['child_id'], 'qty' => $material['qty']];
                    }
                }
                $row->product_materials()->sync($materials);
            }
            return sendResponse($row, 'Data store successfully', 'plain');
        }
    }

    public function update(Request $request)
    {
        //check code
        if (!isset($request->code)) {
            $code = $this->codeGenerate();
            $request->request->add(['code' => $code]);
        }

        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::find($request->id);
            $row->fill($data)->save();
            if (count($request->list_price) > 0) {
                //store list_price
                //delete old
                $requestData = setRequest(['product_id' => $row->id]);
                $this->productQtyPriceService->destroy($requestData);
                foreach ($request->list_price as $value) {
                    $requestData = setRequest(['product_id' => $row->id, "price" => $value['price'], "qty" => $value['qty']]);
                    $responseData = $this->productQtyPriceService->store($requestData);
                    if (!$responseData->success) {
                        return sendError($responseData->message, '', '404', 'plain');
                    }
                }
            }
            //sync materials
            if (count($request->materials) > 0) {
                $materials = [];
                if ($request->materials) {
                    foreach ($request->materials as $material) {
                        $materials[] = ['child_id' => $material['child_id'], 'qty' => $material['qty']];
                    }
                }
                $row->product_materials()->sync($materials);
            }
            return sendResponse($row, 'Data update successfully', 'plain');
        }
    }

    public function codeGenerate()
    {
        $prefix = 'PRD';
        $rows = Model::orderBy('code', 'desc')->first();
        if ($rows && (strlen($rows->code) == 8)) {
            $last_code = $rows->code;
        } else {
            $last_code = acc_codedef_generate($prefix, 8);
        }
        $code = acc_code_generate($last_code, 8, 3);
        return $code;
    }
}

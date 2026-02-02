<?php

namespace Modules\Trades\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Trades\Entities\ProductQtyPrices;
use Modules\Trades\Entities\Products;
use Modules\Trades\Entities\ProductUnits;
use Modules\Trades\Entities\Units;
use Modules\Trades\Entities\Warehouses;
use Modules\Trades\Services\ProductService;

class ProductsController extends Controller
{
    public function getCode(ProductService $productService)
    {
        $data = $productService->codeGenerate();

        return sendResponse($data, 'Code Generate successfully.');
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, ProductService $productService)
    {

        $data = $productService->index($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function store(Request $request, ProductService $productService)
    {

        $data = $productService->store($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function update(Request $request, ProductService $productService)
    {
        $data = $productService->update($request);

        if (!$data->success) {
            return sendError($data->message, '', '404');
        }
        // $data = response()->json([
        //     "data" => $request->all()
        // ]);

        return $data;
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id)
    {
        $data = Products::where('id', $id)->first();

        $data->product_materials()->detach();
        ProductUnits::where('product_id', $id)->delete();
        ProductQtyPrices::where('product_id', $id)->delete();

        Products::where('id', $id)->delete();
        $response = [
            'success' => true,
            'message' => 'delete data success',
        ];

        return response()->json($response, 200);
    }

    public function storeUnit(Request $request)
    {
        //validate input
        $units = [];
        $data = Products::where('id', $request->id)->first();

        return sendResponse($units, 'Transaction update successfully', 'plain');
    }

    public function getUnit(Request $request)
    {
        if ($request->name != "") {
            $data = Units::where('name', 'like', $request->name . '%')->get();
        } else {
            $data = Units::where('name', 'like', $request->name . '%')->limit(5)->get();
        }

        $response = [
            'success' => true,
            'data' => $data,
            'message' => 'get data success',
        ];

        return response()->json($response, 200);
    }

    public function getWarehouse()
    {
        $data = Warehouses::get();

        $response = [
            'success' => true,
            'data' => $data,
            'message' => 'get data success',
        ];

        return response()->json($response, 200);
    }
}

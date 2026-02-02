<?php

namespace Modules\Trades\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Trades\Entities\Products;
use Modules\Trades\Entities\Warehouses;
use Modules\Trades\Services\TransactionService;
use Modules\User\Services\UserService;

class TransactionsController extends Controller
{
    public function storeShopify(Request $request, TransactionService $service)
    {

        $data = $service->storeShopify($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, TransactionService $transactions)
    {

        $data = $transactions->index($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function getProduct(Request $request)
    {

        if ($request->keyword != "") {
            $data = Products::with('productUnits')->with('productQtyPrices')->with('product_materials.units')->with('units')->selectRaw('products.*, SUM(CASE WHEN product_inventories.type = "D" THEN 1 ELSE 0 END) as inProudct, SUM(CASE WHEN product_inventories.type = "C" THEN 1 ELSE 0 END) as outProudct')
                ->leftJoin('product_inventories', 'product_inventories.product_id', '=', 'products.id')
                ->groupBy('products.id')
                ->FilterInput($request)
                ->get();
        } else {
            $data = Products::with('productUnits')->with('productQtyPrices')->with('product_materials.units')->with('units')->selectRaw('products.*, SUM(CASE WHEN product_inventories.type = "D" THEN 1 ELSE 0 END) as inProudct, SUM(CASE WHEN product_inventories.type = "C" THEN 1 ELSE 0 END) as outProudct')
                ->leftJoin('product_inventories', 'product_inventories.product_id', '=', 'products.id')
                ->groupBy('products.id')
                ->FilterInput($request)
                ->limit(5)
                ->get();
        }

        $response = [
            'success' => true,
            'data' => $data,
            'message' => 'get data success',
        ];

        return response()->json($response, 200);
    }

    public function getProductProduction(Request $request)
    {
        if ($request->keyword != "") {
            $data = Products::with('productUnits')->with('productQtyPrices')->with('product_materials.units')->with('units')->selectRaw('products.*')
                ->rightJoin('product_materials', 'product_materials.parent_id', '=', 'products.id')
                ->groupBy('products.id')
                ->FilterInput($request)
                ->get();
        } else {
            $data = Products::with('productUnits')->with('productQtyPrices')->with('product_materials.units')->with('units')->selectRaw('products.*')
                ->rightJoin('product_materials', 'product_materials.parent_id', '=', 'products.id')
                ->groupBy('products.id')
                ->FilterInput($request)
                ->limit(5)
                ->get();
        }

        $response = [
            'success' => true,
            'data' => $data,
            'message' => 'get data success',
        ];

        return response()->json($response, 200);
    }

    public function getSupplier(Request $request, UserService $userService)
    {
        //if type not set
        if (!isset($request->type)) {
            $request->request->add(['type' => "supplier"]);
        }
        //set user
        $user = $userService->index($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        return sendResponse($user->data, 'User list successfully.');
    }

    public function getCustomer(Request $request, UserService $userService)
    {
        //if type not set
        if (!isset($request->type)) {
            $request->request->add(['type' => "member"]);
        }
        //set user
        $user = $userService->index($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        return sendResponse($user->data, 'User list successfully.');
    }

    public function getWarehouse(Request $request)
    {
        if ($request->search != "") {
            $data = Warehouses::where('name', 'like', '%' . $request->search . '%')->get();
        } else {
            $data = Warehouses::limit(5)->get();
        }

        $response = [
            'success' => true,
            'data' => $data,
            'message' => 'get data success',
        ];

        return response()->json($response, 200);
    }

    public function store(Request $request, TransactionService $service)
    {

        $data = $service->store($request);

        return $data;
    }

    public function continue (Request $request, TransactionService $service)
    {

        $data = $service->continue($request);

        return $data;
    }

    public function production(Request $request, TransactionService $service)
    {

        $data = $service->production($request);

        return $data;
    }

    public function productionUpdate(Request $request, TransactionService $service)
    {

        $data = $service->productionUpdate($request);

        return $data;
    }

    public function update(Request $request, TransactionService $service)
    {

        $data = $service->update($request);

        return $data;
    }

    public function show($id, TransactionService $service)
    {

        $data = $service->show($id);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id, TransactionService $service)
    {
        $data = $service->destroy($id);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }
}

<?php

namespace Modules\Trades\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Trades\Services\ProductUnitService;

class ProductUnitsController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, ProductUnitService $service)
    {
        $data = $service->index($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function store(Request $request, ProductUnitService $service)
    {
        if (isset($request->units)) {
            $units = json_decode($request->units);
            foreach ($units as $value) {
                $requestData = setRequest(["product_id" => $request->id, "name" => $value->name, "price" => $value->price, "qty" => $value->qty]);
                $data = $service->store($requestData);
            }
        } else {
            $data = $service->store($request);
        }
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function update(Request $request, ProductUnitService $service)
    {
        if (isset($request->units)) {
            $units = json_decode($request->units);
            foreach ($units as $value) {
                $requestData = setRequest(["product_id" => $request->id, "name" => $value->name, "price" => $value->price, "qty" => $value->qty]);
                $data = $service->store($requestData);
            }
        } else {
            $data = $service->update($request);
        }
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
    public function destroy($id)
    {
        //
    }
}

<?php

namespace Modules\Trades\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Trades\Services\ProductQtyPricesService;

class ProductQtyPricesController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, ProductQtyPricesService $service)
    {
        $data = $service->index($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }


    public function store(Request $request, ProductQtyPricesService $service)
    {
        $data = $service->store($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function update(Request $request, ProductQtyPricesService $service)
    {
        $data = $service->update($request);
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

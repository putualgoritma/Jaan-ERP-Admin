<?php

namespace Modules\Trades\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Trades\Entities\Warehouses;
use Modules\Trades\Services\WarehouseService;

class WarehousesController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, WarehouseService $service)
    {
        $data = $service->index($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function store(Request $request, WarehouseService $service)
    {
        $data = $service->store($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function update(Request $request, WarehouseService $service)
    {
        $data = $service->update($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }

    public function destroy($id)
    {
        $data = Warehouses::where('id', $id)->first();
        $data->delete();
        $response = [
            'success' => true,
            'message' => 'delete data success',
        ];

        return response()->json($response, 200);
    }
}

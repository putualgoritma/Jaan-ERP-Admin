<?php

namespace Modules\Payreceivable\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Payreceivable\Services\PayreceivableService;

class PayreceivableController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, PayreceivableService $service)
    {
        //set rows
        $rows = $service->index($request);
        if (!$rows->success) {
            return sendError($rows->message, '', '404');
        }

        return sendResponse($rows->data, 'Data list successfully.');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request, PayreceivableService $service)
    {
        //set row
        $row = $service->store($request);
        if (!$row->success) {
            return sendError($row->message, '', '404');
        }

        return sendResponse($row->data, 'Data store successfully.');
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id, PayreceivableService $service)
    {
        $row = $service->show($id);
        if (!$row->success) {
            return sendError($row->message, '', '404');
        }

        return sendResponse($row->data, 'Data show successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, PayreceivableService $service)
    {
        //set row
        $row = $service->update($request);
        if (!$row->success) {
            return sendError($row->message, '', '404');
        }

        return sendResponse($row->data, 'Data update successfully.');
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Renderable
     */
    public function destroy($id, PayreceivableService $service)
    {
        $data = $service->destroy($id);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }
}

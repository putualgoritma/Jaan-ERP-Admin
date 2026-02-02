<?php

namespace Modules\Accounting\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Accounting\Entities\Ledger;
use Modules\Accounting\Services\LedgerService;
use Modules\Accounting\Transformers\LedgerResource;

class LedgerController extends Controller
{    
      
    public function mutation(Request $request, LedgerService $service)
    {
        //set ledger
        $rows = $service->mutation($request);
        if (!$rows->success) {
            return sendError($rows->message, '', '404');
        }

        return sendResponse($rows->data, 'Data retrieve successfully.');
    }

    public function patch(Request $request, LedgerService $ledgerService)
    {
        //set ledger
        $ledger = $ledgerService->patch($request);
        if (!$ledger->success) {
            return sendError($ledger->message, '', '404');
        }

        return sendResponse($ledger->data, 'Patching ledger successfully.');
    }
    
    public function test(Request $request, LedgerService $ledgerService)
    {
        $code = $ledgerService->codeGenerate();
        return $code;
    }

    /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, LedgerService $ledgerService)
    {
        //set ledger
        $ledger = $ledgerService->index($request);
        if (!$ledger->success) {
            return sendError($ledger->message, '', '404');
        }

        return sendResponse($ledger->data, 'Ledger retrieve successfully.');
    }

    /**
     * Show the form for creating a new resource.
     * @return Renderable
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Renderable
     */
    public function store(Request $request, LedgerService $ledgerService)
    {
        //set ledger
        $ledger = $ledgerService->store($request);
        if (!$ledger->success) {
            return sendError($ledger->message, '', '404');
        }

        return sendResponse(new LedgerResource($ledger->data), 'Ledger register successfully.');
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function show($id)
    {
        $ledger = Ledger::where('id',$id)->with('accounts')->first();

        if (is_null($ledger)) {
            return sendError('Ledger not found.', '', '404');
        }

        return sendResponse($ledger, 'Ledger retrieved successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Renderable
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Renderable
     */
    public function update(Request $request, LedgerService $ledgerService)
    {
        //set ledger
        $ledger = $ledgerService->update($request);
        if (!$ledger->success) {
            return sendError($ledger->message, '', '404');
        }

        return sendResponse(new LedgerResource($ledger->data), 'Update Ledger Profile successfully.');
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

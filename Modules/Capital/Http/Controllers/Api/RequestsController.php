<?php

namespace Modules\Capital\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as Controller;
use Modules\User\Entities\Requests;
use Modules\User\Services\RequestService;

class RequestsController extends Controller
{

    public function index(Request $request, RequestService $requestService)
    {
        //set request
        $request = $requestService->index($request);
        if (!$request->success) {
            return sendError($request->message, '', '404');
        }

        return sendResponse($request->data, 'Request register successfully.');
    }

    public function patch(Request $request, RequestService $requestService)
    {
        //set request
        $request = $requestService->patch($request);
        if (!$request->success) {
            return sendError($request->message, '', '404');
        }
        //event(new UserEvent($request->data));

        return sendResponse($request->data, 'Status approved successfully.');
    }
}

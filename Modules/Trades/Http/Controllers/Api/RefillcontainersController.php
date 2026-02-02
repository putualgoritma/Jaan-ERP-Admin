<?php

namespace Modules\Trades\Http\Controllers\Api;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Trades\Entities\Products;
use Modules\Trades\Entities\Warehouses;
use Modules\Trades\Services\RefillcontainerService;
use Modules\User\Services\UserService;

class RefillcontainersController extends Controller
{
   /**
     * Display a listing of the resource.
     * @return Renderable
     */
    public function index(Request $request, RefillcontainerService $transactions)
    {

        $data = $transactions->index($request);
        if (!$data->success) {
            return sendError($data->message, '', '404');
        }

        return $data;
    }
}

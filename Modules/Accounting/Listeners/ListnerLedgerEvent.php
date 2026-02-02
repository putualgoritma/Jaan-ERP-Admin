<?php

namespace Modules\Accounting\Listeners;

use Modules\Accounting\Events\LedgerEvent;
use Modules\User\Services\LogService;
use Modules\User\Services\RequestService;

class ListnerLedgerEvent
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param LedgerEvent $event
     * @return void
     */
    public function handle(LedgerEvent $event)
    {
        $request = $event->request;
        $memo = '';
        $user_id = 0;
        $type = '';
        $module = 'accounting';
        $authUser = auth('api')->user();
        $login_id = $authUser->id;

        //if store
        if ($event->type == 'store') {
            $memo = ' Ledger Store: ' . $request->code . ' - ' . $request->memo;
            $type = 'ledger_store';
            $user_id = $request->user_id;
            $transaction_id = $request->id;
        }

        //send request
        $requestService = new RequestService;
        $requestData = ['login_id' => $login_id, 'transaction_id' => $transaction_id, 'module' => $module, 'memo' => $memo, 'type' => $type];
        $requestLog = $requestService->store(setRequest($requestData));
        //send log
        $logService = new LogService;
        $logData = ['user_id' => $user_id, 'activity' => $type, 'login_id' => $login_id];
        $log = $logService->store(setRequest($logData));
        //return $log;
    }
}

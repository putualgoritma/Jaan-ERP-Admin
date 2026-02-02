<?php

namespace Modules\Capital\Listeners;

use Modules\Capital\Events\UserEvent;
use Modules\User\Services\LogService;
use Modules\User\Services\RequestService;

class ListnerUserEvent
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
     * @param UserEvent $event
     * @return void
     */
    public function handle(UserEvent $event)
    {
        $request = $event->request;
        $memo = '';
        $user_id = 0;
        $type = '';
        $module = 'capital';
        $authUser = auth('api')->user();
        $login_id = $authUser->id;

        //if register
        if ($event->type == 'register') {
            $memo = strtoupper($request->type) . ' Register: ' . $request->code . ' - ' . $request->contact->name;
            $user_id = $request->id;
            $type = $request->type . '_register';
        }

        //if activate
        if ($event->type == 'activate') {
            $memo = strtoupper($request->type) . ' Activate: ' . $request->code . ' - ' . $request->contact->name;
            $user_id = $request->id;
            $type = $request->type . '_activate';
        }

        //send request
        $requestService = new RequestService;
        $requestData = ['login_id' => $login_id, 'transaction_id' => $user_id, 'module' => $module, 'memo' => $memo, 'type' => $type];
        $requestLog = $requestService->store(setRequest($requestData));
        //send log
        $logService = new LogService;
        $logData = ['user_id' => $user_id, 'activity' => $type, 'login_id' => $login_id];
        $log = $logService->store(setRequest($logData));
        //return $log;
    }
}

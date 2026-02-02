<?php

namespace Modules\Capital\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller as Controller;
use Modules\User\Entities\User;
use Modules\Capital\Events\UserEvent;
use Modules\User\Services\UserService;
use Modules\User\Transformers\UserResource;
use Modules\Capital\Services\CapitalService;

class UsersController extends Controller
{

    public function login(Request $request, UserService $userService)
    {
        //set user
        $user = $userService->login($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        return sendResponse($user->data, 'User login successfully.');
    }

    public function index(Request $request, UserService $userService)
    {
        //set user
        $user = $userService->index($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        return sendResponse($user->data, 'User list successfully.');
    }

    public function store(Request $request, UserService $userService)
    {
        //set user
        $user = $userService->store($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        return sendResponse(new UserResource($user->data), 'User register successfully.');
    }

    public function register(Request $request, UserService $userService)
    {
        //set userContact
        $userContact = $userService->storeContact($request);
        if (!$userContact->success) {
            return sendError($userContact->message, '', '404');
        }
        
        //triger event
        event(new UserEvent($userContact->data, 'register'));

        return sendResponse(new UserResource($userContact->data), 'User contact successfully.');
    }

    public function activate(Request $request, UserService $userService)
    {
        //set user
        $user = $userService->patch($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }
        event(new UserEvent($user->data, 'activate'));

        return sendResponse($user->data, 'Status approupdateved successfully.');
    }

    public function registered(Request $request, UserService $userService)
    {
        //set user
        $user = $userService->patch($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        return sendResponse(new UserResource($user->data), 'Register approved successfully.');
    }

    public function activated(Request $request, UserService $userService)
    {
        //if not ledger status active
        $capitalService = new CapitalService();
        $ledgerUserIsActive = $capitalService->ledgerUserIsActive($request->id);
        if (!$ledgerUserIsActive->success) {
            return sendError('Ledger is pending', '', '404', 'plain');
        }       

        //set user
        $user = $userService->patch($request);
        if (!$user->success) {
            return sendError($user->message, '', '404');
        }

        //update capital status
        $userActivated = $capitalService->userActivated($request->id);

        return sendResponse(new UserResource($user->data), 'Register approved successfully.');
    }

    public function updateProfile(Request $request, UserService $userService)
    {
        //set userContact
        $userContact = $userService->storeContact($request);
        if (!$userContact->success) {
            return sendError($userContact->message, '', '404');
        }

        return sendResponse(new UserResource($userContact->data), 'Update User Profile successfully.');
    }

    public function show($id)
    {
        $user = User::with('contact')->where('id', '=', $id)->first();

        if (is_null($user)) {
            return sendError('User not found.');
        }

        return sendResponse($user, 'User retrieved successfully.');
    }

    public function update(Request $request, UserService $userService)
    {
    //set userContact
        $userContact = $userService->update($request);
        if (!$userContact->success) {
            return sendError($userContact->message, '', '404');
        }

        return sendResponse(new UserResource($userContact->data), 'Update User successfully.');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return sendResponse([], 'User deleted successfully.');
    }
}

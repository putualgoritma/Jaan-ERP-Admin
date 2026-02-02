<?php

namespace Modules\Capital\Services;

use Illuminate\Http\Request;
use Modules\Accounting\Services\AccountModuleService;
use Modules\Accounting\Services\LedgerService;
use Modules\Capital\Entities\Capital as Model;
use Modules\Capital\Http\Requests\CapitalCreateRequest;
use Modules\Capital\Http\Requests\CapitalUpdateRequest;
use Validator;

class CapitalService
{

    private $accountModuleService;
    private $ledgerService;
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->accountModuleService = new AccountModuleService();
        $this->ledgerService = new LedgerService();
        $this->createRequest = new CapitalCreateRequest();
        $this->updateRequest = new CapitalUpdateRequest();
    }

    public function userActivated($user_id)
    {
        //active all related row
        $rows = Model::where('user_id', $user_id)->update(['status' => 'active']);
    }

    public function ledgerUserIsActive($user_id)
    {
        //get row related to user_id
        $rows = Model::select('ledger_id')->where('user_id', $user_id)->get();
        foreach ($rows as $row) {
            //if ledger not active
            $isActive = $this->ledgerService->isActive($row->ledger_id);
            if (!$isActive->success) {
                return sendError($isActive->message, '', '404', 'plain');
                break;
            }
        }
        return sendResponse($rows, 'Data status active', 'plain');
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->with('ledger')
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->with('ledger')->get();
        }

        return sendResponse($rows, 'Data index successfully', 'plain');
    }

    public function store(Request $request)
    {
        //check register
        if (!isset($request->register)) {
            $register = date('Y') . '-' . date('m') . '-' . date('d');
            $request->request->add(['register' => $register]);
        }
        //check code
        if (!isset($request->code)) {
            $period = substr($request->register, 0, 7);
            $code = $this->codeGenerate($period);
            $request->request->add(['code' => $code]);
        }
        //check login_id
        if (!isset($request->login_id)) {
            $authUser = auth('api')->user();
            $request->request->add(['login_id' => $authUser->id]);
        }
        $data = array_merge($request->all());
        //validate input
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::create($data);
            //store ledger
            $storeLedger = $this->capitalLedger($request);
            if (!$storeLedger->success) {
                return sendError($storeLedger->message, '', '404', 'plain');
            }
            //return sendResponse($storeLedger->data, 'testttt', 'plain');
            $row->ledger_id = $storeLedger->data->id;
            $row->save();
            $row = $row->refresh();
            return sendResponse($row, 'Data store successfully', 'plain');
        }
    }

    public function update(Request $request)
    {
        //if row not exist
        if (!($row = Model::where('id', $request->id)->exists())) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data update error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::find($request->id);
            $row->fill($data)->save();
            //update ledger
            $updateLedger = $this->capitalLedger($request, 'update');
            if (!$updateLedger->success) {
                return sendError($updateLedger->message, '', '404', 'plain');
            }
            return sendResponse($row, 'Data update successfully', 'plain');
        }
    }

    public function codeGenerate($period = '')
    {
        if ($period == '') {
            $period = date('Y') . '-' . date('m');
        }
        $row = Model::where('register', 'LIKE', $period . '%')->orderBy('code', 'desc')->first();
        if ($row && (strlen($row->code) == 14)) {
            $last_code = $row->code;
        } else {
            $prefix = 'CAP' . str_replace("-", "", $period);
            $last_code = acc_codedef_generate($prefix, 14);
        }
        $code = acc_code_generate($last_code, 14, 9);
        return $code;
    }

    public function capitalLedger(Request $request, $type = 'store')
    {
        //set ledger request
        $request->request->add(['title' => $request->memo]);
        $accountsArr[] = [
            'account_id' => $request->account_debit_id,
            'amount' => $request->amount,
            'type' => $request->type,
        ];
        //get account module
        $accountModuleRequest = ['module' => config('capital.nameLower'), 'code' => $request->model];
        $accountModuleRequest = setRequest($accountModuleRequest);
        $accountModule = $this->accountModuleService->index($accountModuleRequest);
        if (!$accountModule->success) {
            return sendError($accountModule->message, '', '404', 'plain');
        }
        //return sendResponse($accountModule->data[0], 'testttttt', 'plain');
        //set payment type D C
        $paymentType = 'C';
        if ($request->type == 'C') {
            $paymentType = 'D';
        }
        $accountsArr[] = [
            'account_id' => $accountModule->data[0]->account_id,
            'amount' => $request->amount,
            'type' => $paymentType,
        ];
        //store ledger
        $request->request->add(['accounts' => $accountsArr]);
        $request->request->remove('code');
        if ($type == 'store') {
            $storeLedger = $this->ledgerService->store($request, true);
        } else {
            $storeLedger = $this->ledgerService->update($request, true);
        }
        if (!$storeLedger->success) {
            return sendError($storeLedger->message, '', '404', 'plain');
        }
        return sendResponse($storeLedger->data, 'Data store successfully', 'plain');
    }
}

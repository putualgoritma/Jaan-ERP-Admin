<?php

namespace Modules\Accounting\Services;

use Illuminate\Http\Request;
use Modules\Accounting\Entities\Ledger as Model;
use Modules\Accounting\Events\LedgerEvent;
use Modules\Accounting\Http\Requests\LedgerCreateRequest;
use Modules\Accounting\Http\Requests\LedgerUpdateRequest;
use Modules\Accounting\Services\LedgerAccountService;
use Validator;

class LedgerService
{

    private $ledgerAccountService;
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->ledgerAccountService = new LedgerAccountService();
        $this->createRequest = new LedgerCreateRequest();
        $this->updateRequest = new LedgerUpdateRequest();
    }

    public function mutation(Request $request)
    {
        $rows = Model::selectRaw("ledgers.register,ledgers.memo,ledger_account.type,ledger_account.amount,accounts.name")
            ->rightjoin('ledger_account', 'ledgers.id', '=', 'ledger_account.ledger_id')
            ->join('accounts', 'accounts.id', '=', 'ledger_account.account_id')
            ->FilterInput($request)
            ->SetOrderBy($request)
            ->paginate($request->per_page, ['*'], 'page', $request->page);

        return sendResponse($rows, 'Data Patch successfully', 'plain');
    }

    public function patch(Request $request)
    {
        //if row not exist
        if (!($row = Model::where('id', $request->id)->exists())) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        $row = Model::find($request->id);
        $data = array_merge($request->all());
        $row->fill($data)->save();
        return sendResponse($row, 'Data Patch successfully', 'plain');
    }

    public function isActive($id)
    {
        if (!($row = Model::where('id', $id)->where('status', 'active')->first())) {
            return sendError('Data status inactive!', '', '404', 'plain');
        }
        return sendResponse($row, 'Data status active', 'plain');
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->FilterInput($request)->with('accounts')->SetOrderBy($request)
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->FilterInput($request)->with('accounts')->SetOrderBy($request)->get();
        }

        if (count($rows) == 0) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        return sendResponse($rows, 'Data index successfully', 'plain');
    }

    public function store(Request $request, $triggerEvent = false)
    {
        //check account balance
        if (!$this->balanceAccount($request)) {
            return sendError('Account tidak balance!', '', '404', 'plain');
        }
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
            $request->request->add(['login_id' => $authUser ? $authUser->id:1]);
        }
        $data = array_merge($request->all());
        //validate input
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::create($data);
            $row = $row->refresh();
            //store accounts
            foreach ($request->accounts as $account) {
                $account_merge = array_merge($account, ['ledger_id' => $row->id]);
                $requestAccount = setRequest($account_merge);
                $storeLedgerAccount = $this->ledgerAccountService->store($requestAccount);
                if (!$storeLedgerAccount->success) {
                    return sendError($storeLedgerAccount->message, '', '404', 'plain');
                }
            }
            if ($triggerEvent && $row->status == 'pending') {
                event(new LedgerEvent($row, 'store'));
            }
            return sendResponse($row, 'Data store successfully', 'plain');
        }
    }

    public function update(Request $request, $triggerEvent = false)
    {
        //if row not exist
        if (!($row = Model::where('id', $request->id)->exists())) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        //check account balance
        if (!$this->balanceAccount($request)) {
            return sendError('Account tidak balance!', '', '404', 'plain');
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data update error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::find($request->id);
            $row->fill($data)->save();
            //reset accounts
            $requestData = setRequest(['ledger_id' => $row->id]);
            $this->ledgerAccountService->destroy($requestData);
            //store accounts
            foreach ($request->accounts as $account) {
                $account_merge = array_merge($account, ['ledger_id' => $row->id]);
                $requestAccount = setRequest($account_merge);
                $storeLedgerAccount = $this->ledgerAccountService->store($requestAccount);
                if (!$storeLedgerAccount->success) {
                    return sendError($storeLedgerAccount->message, '', '404', 'plain');
                }
            }
            if ($triggerEvent && $row->status == 'pending') {
                event(new LedgerEvent($row, 'store'));
            }
            return sendResponse($row, 'Data update successfully', 'plain');
        }
    }

    public function balanceAccount(Request $request)
    {
        $balanceStatus = true;
        $amountDebit = 0;
        $amountCredit = 0;
        if (count($request->accounts) > 1) {
            foreach ($request->accounts as $account) {
                if ($account['type'] == 'D') {
                    $amountDebit += $account['amount'];
                } else {
                    $amountCredit += $account['amount'];
                }
            }
            if ($amountDebit != $amountCredit) {
                $balanceStatus = false;
            }
        }
        return $balanceStatus;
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
            $prefix = 'LDG' . str_replace("-", "", $period);
            $last_code = acc_codedef_generate($prefix, 14);
        }
        $code = acc_code_generate($last_code, 14, 9);
        return $code;
    }

    public function destroy($id)
    {
        $row = Model::where('id', $id)->first();
        //destroy trs
        $delArr = [
            'ledger_id' => $id
        ];
        $delRequest = setRequest($delArr);
        $this->ledgerAccountService->destroy($delRequest);
        //destroy ledger
        $row->delete();        

        return sendResponse($row, 'Data delete successfully', 'plain');
    }
}

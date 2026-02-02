<?php

namespace Modules\Payreceivable\Services;

use Illuminate\Http\Request;
use Modules\Accounting\Services\LedgerService;
use Modules\Payreceivable\Entities\Payreceivable;
use Modules\Payreceivable\Entities\PayreceivableTransaction as Model;
use Modules\Payreceivable\Http\Requests\PayreceivableTransactionCreateRequest;
use Modules\Payreceivable\Http\Requests\PayreceivableTransactionUpdateRequest;
use Validator;

class PayreceivableTransactionService
{
    private $ledgerService;
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->ledgerService = new LedgerService();
        $this->createRequest = new PayreceivableTransactionCreateRequest();
        $this->updateRequest = new PayreceivableTransactionUpdateRequest();
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->with('payreceivable')->with('account')->with('ledger')
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->with('payreceivable')->with('account')->with('ledger')->get();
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
        //get payreceivable type
        $payreceivable = Payreceivable::with('user')->where('id', $request->payreceivable_id)->first();
        //check code
        if (!isset($request->code)) {
            $period = substr($request->register, 0, 7);
            $prefix = config('payreceivable.type_trs_prefix')[$payreceivable->type][$request->type];
            $code = $this->codeGenerate($period, $prefix);
            $request->request->add(['code' => $code]);
        }
        //check login_id
        if (!isset($request->login_id)) {
            $authUser = auth('api')->user();
            $request->request->add(['login_id' => $authUser->id]);
        }
        $request->request->remove('ledger_id');
        $data = array_merge($request->all());
        //validate input
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::create($data);
            //store ledger
            $storeLedger = $this->payreceivableLedger($request, $payreceivable);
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
        //get payreceivable type
        $payreceivable = Payreceivable::with('user')->where('id', $request->payreceivable_id)->first();
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data update error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::find($request->id);
            $row->fill($data)->save();
            //update ledger
            $updateLedger = $this->payreceivableLedger($request, $payreceivable, 'update');
            if (!$updateLedger->success) {
                return sendError($updateLedger->message, '', '404', 'plain');
            }
            return sendResponse($row, 'Data update successfully', 'plain');
        }
    }

    public function codeGenerate($period = '', $prefix)
    {
        if ($period == '') {
            $period = date('Y') . '-' . date('m');
        }
        $row = Model::where('register', 'LIKE', $period . '%')->where('code', 'LIKE', $prefix . '%')->orderBy('code', 'desc')->first();
        if ($row && (strlen($row->code) == config('payreceivable.code_length'))) {
            $last_code = $row->code;
        } else {
            $prefix = $prefix . str_replace("-", "", $period);
            $last_code = acc_codedef_generate($prefix, config('payreceivable.code_length'));
        }
        $code = acc_code_generate($last_code, config('payreceivable.code_length'), 9);
        return $code;
    }

    public function destroy($id)
    {
        $row = Model::where('id', $id)->first();
        //destroy ledger
        $this->ledgerService->destroy($row->ledger_id);
        //destroy trs
        $row->delete();
        
        return sendResponse($row, 'Data delete successfully', 'plain');
    }

    public function destroyMass($request)
    {
        $rows = Model::where('payreceivable_id', $request->payreceivable_id)->get();
        foreach ($rows as $item) {
            $this->destroy($item->id);
        }
        
        return sendResponse($rows, 'Data delete successfully', 'plain');
    }

    public function payreceivableLedger(Request $request, $payreceivable, $type = 'store')
    {
        //get trsType & paymentType
        if ($payreceivable->type == 'payable') {
            $trsType = 'C';
            $paymentType = 'D';
            if ($request->type == 'C') {
                $trsType = 'D';
                $paymentType = 'C';
            }
        }
        if ($payreceivable->type == 'receivable') {
            $trsType = 'D';
            $paymentType = 'C';
            if ($request->type == 'C') {
                $trsType = 'C';
                $paymentType = 'D';
            }
        }
        //set ledger request
        $request->request->add(['title' => $request->memo]);
        $accountsArr[] = [
            'account_id' => $payreceivable->account_id,
            'amount' => $request->amount,
            'type' => $trsType,
        ];
        $accountsArr[] = [
            'account_id' => $request->account_id,
            'amount' => $request->amount,
            'type' => $paymentType,
        ];
        //store ledger
        $request->request->add(['accounts' => $accountsArr]);
        $request->request->remove('code');
        if ($type == 'store') {
            $storeLedger = $this->ledgerService->store($request, true);
        } else {
            $request->request->remove('id');
            $request->request->add(['id' => $request->ledger_id]);
            $storeLedger = $this->ledgerService->update($request, true);
        }
        if (!$storeLedger->success) {
            return sendError($storeLedger->message, '', '404', 'plain');
        }
        return sendResponse($storeLedger->data, 'Data store successfully', 'plain');
    }
}

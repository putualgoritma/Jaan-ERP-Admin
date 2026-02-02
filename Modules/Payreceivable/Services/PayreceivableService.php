<?php

namespace Modules\Payreceivable\Services;

use Illuminate\Http\Request;
use Modules\Payreceivable\Entities\Payreceivable as Model;
use Modules\Payreceivable\Http\Requests\PayreceivableCreateRequest;
use Modules\Payreceivable\Http\Requests\PayreceivableUpdateRequest;
use Modules\Payreceivable\Services\PayreceivableTransactionService;
use Validator;

class PayreceivableService
{
    private $payreceivableTransactionService;
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->payreceivableTransactionService = new PayreceivableTransactionService();
        $this->createRequest = new PayreceivableCreateRequest();
        $this->updateRequest = new PayreceivableUpdateRequest();
    }

    public function show($id)
    {
        $row = Model::with('user')->get()->find($id);

        if (is_null($row)) {
            return sendError('Data index error', '', '404', 'plain');
        }

        return sendResponse($row, 'Data index successfully', 'plain');
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::selectRaw('payreceivables.*, SUM(CASE WHEN payreceivable_transaction.type = "D" THEN amount ELSE 0 END) as payreceivableDebit, SUM(CASE WHEN payreceivable_transaction.type = "C" THEN amount ELSE 0 END) as payreceivableCredit')
                ->leftJoin('payreceivable_transaction', 'payreceivable_transaction.payreceivable_id', '=', 'payreceivables.id')
                ->groupBy('payreceivables.id')->FilterInput($request)->SetOrderBy($request)->with('user')
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::selectRaw('payreceivables.*, SUM(CASE WHEN payreceivable_transaction.type = "D" THEN amount ELSE 0 END) as payreceivableDebit, SUM(CASE WHEN payreceivable_transaction.type = "C" THEN amount ELSE 0 END) as payreceivableCredit')
                ->leftJoin('payreceivable_transaction', 'payreceivable_transaction.payreceivable_id', '=', 'payreceivables.id')
                ->groupBy('payreceivables.id')->FilterInput($request)->SetOrderBy($request)->with('user')->get();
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
            $prefix = config('payreceivable.type_prefix')[$request->type];
            $code = $this->codeGenerate($period, $prefix);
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
            //store init trs
            $request->request->add(['id' => $row->id]);
            $payreceivableTransaction = $this->payreceivableTransaction($request);
            if (!$payreceivableTransaction->success) {
                return sendError($payreceivableTransaction->message, '', '404', 'plain');
            }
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
       //destroy trs
        $delArr = [
            'payreceivable_id' => $id
        ];
        $delRequest = setRequest($delArr);
        $this->payreceivableTransactionService->destroyMass($delRequest);
        //del trs
        $row->delete();
        
        return sendResponse($row, 'Data delete successfully', 'plain');
    }

    public function payreceivableTransaction($row, $type = 'store')
    {
        $transactionArr = [
            'title' => $row->title,
            'memo' => $row->memo,
            'register' => $row->register,
            'amount' => $row->amount,
            'type' => 'D',
            'status' => $row->status,
            'payreceivable_id' => $row->id,
            'account_id' => $row->account_pay,
        ];
        $transactionRequest = setRequest($transactionArr);
        if ($type == 'store') {
            $transactionStore = $this->payreceivableTransactionService->store($transactionRequest, true);
        } else {
            $transactionStore = $this->payreceivableTransactionService->update($transactionRequest, true);
        }
        if (!$transactionStore->success) {
            return sendError($transactionStore->message, '', '404', 'plain');
        }
        return sendResponse($transactionStore->data, 'Data store successfully', 'plain');
    }
}

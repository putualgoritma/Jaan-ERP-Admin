<?php

namespace Modules\Accounting\Services;

use DB;
use Illuminate\Http\Request;
use Modules\Accounting\Entities\Account as Model;
use Modules\Accounting\Http\Requests\AccountCreateRequest;
use Modules\Accounting\Http\Requests\AccountUpdateRequest;
use Validator;

class AccountService
{
    private $createRequest;
    private $updateRequest;

    public function __construct()
    {
        $this->createRequest = new AccountCreateRequest();
        $this->updateRequest = new AccountUpdateRequest();
    }

    public function accountList($id, $list = array())
    {
        $row = Model::find($id);
        if (!$row) {
            $postable = 'N';
        } else {
            $postable = $row->postable;
        }
        //if postable N
        if ($postable == 'N') {
            //get list child
            $rows = Model::select('*')->where('parent_id', $id)->get();
            //add parent into list
            if (count($rows) > 0 && $id>0) {
                $array_adj = array('id' => $id, 'name' => $row->code . ' - ' . $row->name, 'postable' => 'N');
                array_push($list, $array_adj);
            }
            foreach ($rows as $item) {
                if ($item->postable == 'Y') {
                    $array_adj = array('id' => $item->id, 'name' => $item->code . ' - ' . $item->name, 'postable' => 'Y');
                    array_push($list, $array_adj);
                } else {
                    $list = $this->accountList($item->id, $list);
                }
            }
        }
        return $list;
    }

    public function balanceSheet(Request $request)
    {
        $listAssets = $this->balanceList($request, 'Assets');
        $listLiabilities = $this->balanceList($request, 'Liabilities');
        $listEquity = $this->balanceList($request, 'Equity');
        $listRevenues = $this->balanceList($request, 'Revenues');
        $listExpenses = $this->balanceList($request, 'Expenses');
        $rows['assets'] = $listAssets;
        $rows['liabilities'] = $listLiabilities;
        $rows['equity'] = $listEquity;
        $rows['revenues'] = $listRevenues;
        $rows['expenses'] = $listExpenses;
        return sendResponse($rows, 'Data Patch successfully', 'plain');
    }

    public function balanceList(Request $request, $type)
    {
        $requestArr = array_merge($request->all(), ['type' => $type]);
        $request = setRequest($requestArr);

        $rows = Model::selectRaw("accounts.*,SUM(CASE WHEN ledger_account.type = 'D' THEN ledger_account.amount ELSE 0 END) AS amount_debit,SUM(CASE WHEN ledger_account.type = 'C' THEN ledger_account.amount ELSE 0 END) AS amount_credit")
            ->leftjoin('ledger_account', 'ledger_account.account_id', '=', 'accounts.id')
            ->leftjoin('ledgers', 'ledgers.id', '=', 'ledger_account.ledger_id')
            ->FilterInput($request)
            ->SetOrderBy($request)
            ->groupBy('accounts.id')
            ->get();

        return $rows;
    }

    public function balance(Request $request)
    {
        $from = !empty($request->date_start) ? $request->date_start : '0-0-0';
        $to = !empty($request->date_end) ? $request->date_end : date('Y-m-d');

        $rows = Model::selectRaw("accounts.*,SUM(CASE WHEN ledger_account.type = 'D' THEN ledger_account.amount ELSE 0 END) AS amount_debit,SUM(CASE WHEN ledger_account.type = 'C' THEN ledger_account.amount ELSE 0 END) AS amount_credit")
            ->leftJoin('ledger_account', 'ledger_account.account_id', '=', 'accounts.id')
            ->leftjoin('ledgers', 'ledgers.id', '=', 'ledger_account.ledger_id')
            ->where('ledgers.status', '=', 'active')
            ->whereBetween(DB::raw('DATE(ledgers.register)'), [$from, $to])
            ->groupBy('accounts.id')
            ->SetOrderBy($request)
            ->get();

        return sendResponse($rows, 'Data Patch successfully', 'plain');
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->FilterInput($request)->SetOrderBy($request)->get();
        }

        if (count($rows) == 0) {
            return sendError('Data does not exist!', '', '404', 'plain');
        }
        return sendResponse($rows, 'Data index successfully', 'plain');
    }

    public function store(Request $request)
    {
        //check code
        if (!isset($request->code)) {
            $code = $this->codeGenerate($request);
            $request->request->add(['code' => $code]);
        }
        //check type
        if (!isset($request->type)) {
            $parentRequestArr = ['id' => $request->parent_id];
            $parentRequest = setRequest($parentRequestArr);
            $parent = $this->index($parentRequest);
            $request->request->add(['type' => $parent->data[0]->type]);
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        } else {
            $row = Model::create($data);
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
        //check code
        if (!isset($request->code)) {
            $code = $this->codeGenerate($request);
            $request->request->add(['code' => $code]);
        }
        //check type
        if (!isset($request->type)) {
            $parentRequestArr = ['id' => $request->parent_id];
            $parentRequest = setRequest($parentRequestArr);
            $parent = $this->index($parentRequest);
            $request->request->add(['type' => $parent->data[0]->type]);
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

    public function codeGenerate(Request $request)
    {
        //init
        $code = '';
        //check if has parent
        if ($request->parent_id != null) {
            //get parent code
            $parentRequestArr = ['id' => $request->parent_id];
            $parentRequest = setRequest($parentRequestArr);
            $parent = $this->index($parentRequest);
            if (!$parent->success) {
                return sendError('Kode kosong!', '', '404', 'plain');
            }
            if (!isset($parent->data) || strlen($parent->data[0]->code) != 8) {
                return sendError('Kode kosong!', '', '404', 'plain');
            }
            $codeParent = $parent->data[0]->code;
            //get last sibling code
            $siblingRequestArr = ['parent_id' => $request->parent_id, 'order_by' => 'code', 'order_by_dir' => 'DESC', 'per_page' => 1, 'page' => 1];
            $siblingRequest = setRequest($siblingRequestArr);
            $sibling = $this->index($siblingRequest);
            if (!$sibling->success) {
                $codeSibling = $codeParent;
            } else {
                if (!isset($sibling->data) || strlen($sibling->data[0]->code) != 8) {
                    return sendError('Kode kosong!', '', '404', 'plain');
                }

                $codeSibling = $sibling->data[0]->code;
            }
            $codeParentRtrim = rtrim($codeParent, "0");
            $codeParentRtrimLength = strlen($codeParentRtrim);
            if ($codeParentRtrimLength <= 6) {
                $codeSiblingLast = substr($codeSibling, $codeParentRtrimLength);
                $codeNew = (int) rtrim($codeSiblingLast, "0") + 1;
                $codeNew = str_pad($codeNew, 2, 0, STR_PAD_LEFT);
                $padRight = 8 - $codeParentRtrimLength;
                $code = $codeParentRtrim . str_pad($codeNew, $padRight, 0, STR_PAD_RIGHT);
            } else {
                return sendError('Parent max 3 tier!', '', '404', 'plain');
            }
        } else {
            return sendError('Parent is null!', '', '404', 'plain');
        }
        return $code;
    }
}

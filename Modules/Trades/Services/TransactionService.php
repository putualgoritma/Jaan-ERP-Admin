<?php

namespace Modules\Trades\Services;

use Illuminate\Http\Request;
use Modules\Accounting\Services\AccountModuleService;
use Modules\Accounting\Services\LedgerService;
use Modules\Payreceivable\Services\PayreceivableService;
use Modules\Trades\Entities\Products;
use Modules\Trades\Entities\Testshopifys;
use Modules\Trades\Entities\TransactionProduct;
use Modules\Trades\Entities\Transactions as Model;
use Modules\Trades\Http\Requests\TransactionsCreateRequest;
use Modules\Trades\Http\Requests\TransactionsUpdateRequest;
use Modules\Trades\Services\ProductService;
use Modules\Trades\Services\RefillcontainerService;
use Modules\User\Entities\User;
use Modules\User\Services\UserService;
use Validator;

class TransactionService
{
    private $productService;
    private $createRequest;
    private $updateRequest;
    private $accountModuleService;
    private $ledgerService;
    private $payreceivableService;
    private $userService;
    private $refillcontainerService;

    public function __construct()
    {
        $this->productService = new ProductService();
        $this->createRequest = new TransactionsCreateRequest();
        $this->updateRequest = new TransactionsUpdateRequest();
        $this->accountModuleService = new AccountModuleService();
        $this->ledgerService = new LedgerService();
        $this->payreceivableService = new PayreceivableService();
        $this->userService = new UserService();
        $this->refillcontainerService = new RefillcontainerService();
    }

    public function storeShopify(Request $request)
    {
        $row = Testshopifys::create(['query' => $request]);
        // return sendResponse($row, 'Data store successfully', 'plain');

        //return sendResponse($products, 'Data index successfully', 'plain');

        $register = explode("T", $request->processed_at);
        //store or update user
        if (!($row = User::where('email', $request->email)->exists())) {
            //store contact & user
            $user_data = [
                'register' => $register[0],
                'email' => $request->email,
                'password' => '0612345',
                'c_password' => '0612345',
                'type' => 'member',
                'status' => 'activated',
                'contact_id' => '',
            ];
            $contact_data = [
                'name' => $request->customer['first_name'],
                'card_id' => $request->customer['id'],
                'birthday' => $register[0],
                'sex' => 'M',
                'email' => $request->customer['email'],
                'phone' => $request->customer['default_address']['phone'], //$request->customer['default_address']['phone']
                'description' => '',
            ];
            $storeRequestArr = [
                'user_data' => $user_data,
                'contact_data' => $contact_data,
            ];
            $storeRequest = setRequest($storeRequestArr);
            $storeUser = $this->userService->storeContact($storeRequest);
            if (!$storeUser->success) {
                return sendError($storeUser->message, '', '404', 'plain');
            }
            //return sendResponse($storeUser->data, 'Data index successfully', 'plain');

        } else {
            //update
            //store contact & user
            $row = User::where('email', $request->email)->first();
            $user_data = [
                'id' => $row->id,
                'register' => $register[0],
                'email' => $request->email,
                'password' => '0612345',
                'c_password' => '0612345',
                'type' => 'member',
                'status' => 'activated',
                'contact_id' => $row->contact_id,
            ];
            $contact_data = [
                'id' => $row->contact_id,
                'name' => $request->customer['first_name'],
                'card_id' => $request->customer['id'],
                'birthday' => $register[0],
                'sex' => 'M',
                'email' => $request->customer['email'],
                'phone' => $request->customer['default_address']['phone'], //$request->customer['default_address']['phone']
                'description' => '',
            ];
            $storeRequestArr = [
                'user_data' => $user_data,
            ];
            $storeRequest = setRequest($storeRequestArr);
            $storeUser = $this->userService->storeContact($storeRequest);
            if (!$storeUser->success) {
                return sendError($storeUser->message, '', '404', 'plain');
            }
            //return sendResponse($storeUser->data, 'Data index successfully', 'plain');
        }

        //*
        //set product
        $products = array();
        foreach ($request->line_items as $item) {
            $rowProduct = Products::where('code', 'PRD00007')->first();
            $products[] = [
                'id' => $rowProduct->id,
                'name' => $item['name'],
                'price' => $item['price'],
                'priceLabel' => $item['price'],
                'qty' => $item['current_quantity'],
                'subTotal' => $item['price'] * $item['current_quantity'],
                'type' => 'regular',
                'unit' => 'pcs',
                'cogs' => $item['price'],
            ];
        }
        $register = explode("T", $request->processed_at);
        $storeRequestArr = [
            'register' => $register[0],
            'status' => 'success', //$request->fulfillment_status
            'type' => 'si',
            'user_id' => $storeUser->data->id,
            'warehouse_id' => null,
            'tax' => $request->total_tax,
            'total' => $request->total_price,
            'totalcogs' => $request->total_price,
            'payment' => 'cash',
            'account_pay' => 11,
            'products' => $products,
            'module' => config('trades.nameLower'),
            'code' => 'sale'];
        $storeRequest = setRequest($storeRequestArr);
        $storeShopify = $this->store($storeRequest);
        if (!$storeShopify->success) {
            return sendError($storeShopify->message, '', '404', 'plain');
        }
        return sendResponse($storeShopify->data, 'Data index successfully', 'plain');
        //*/
    }

    public function index(Request $request)
    {
        if (isset($request->page)) {
            $rows = Model::select('*')->with('users')->with('transaction_product')->with('product_inventories')->with('parents')->FilterInput($request)->SetOrderBy($request)
                ->paginate($request->per_page, ['*'], 'page', $request->page);
        } else {
            $rows = Model::select('*')->with('users')->with('transaction_product')->with('product_inventories')->with('parents')->FilterInput($request)->SetOrderBy($request)->get();
        }
        return sendResponse($rows, 'Data index successfully', 'plain');
    }

    public function show($id)
    {
        $rows = Model::select('*')->with('users')->with('transaction_product')->with('product_inventories')->with('parents')->where('id', $id)->first();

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
            $period = substr($request->register, 0, 4);
            $prefix = config('trades.type_prefix')[$request->type];
            $code = $this->codeGenerate($request->type, $prefix, $period);
            $request->request->add(['code' => $code]);
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        }

        //store transaction
        $row = Model::create($request->all());
        $products = [];
        $product_inventories = [];

        //store transaction_product & product_inventories
        if (count($request->products) > 0) {
            if ($request->products) {
                foreach ($request->products as $product) {
                    $product = (object) $product;
                    $refillval = 'N';
                    if ($product->show) {
                        $refillval = 'Y';
                    }
                    $products[] = ['product_id' => $product->id, 'price' => $product->price, 'cogs' => $product->cogs, 'qty' => $product->qty, 'sub_total' => ($product->qty * $product->price), 'out' => $product->out ? $product->out : 0, 'in' => $product->in ? $product->in : 0, 'reject' => $product->reject ? $product->reject : 0, 'refill' => $refillval];

                    //refill container
                    $rowProduct = Products::where('id', $product->id)->first();
                    if ($rowProduct->refill == 'Y' && ($request->type == "sd" || $request->type == "pr")) {
                        if ($request->type == "pr") {
                            //empty in
                            $refillcontainers = ['user_id' => $request->user_id, 'product_id' => $product->id, 'transaction_id' => $row->id, 'amount' => $product->qty, 'model' => 'empty', 'type' => 'D'];
                            $refillcontainerRequest = setRequest($refillcontainers);
                            $storeRefillcontainer = $this->refillcontainerService->store($refillcontainerRequest, true);
                            if (!$storeRefillcontainer->success) {
                                return sendError($storeRefillcontainer->message, '', '404', 'plain');
                            }
                        }
                        if ($request->type == "sd") {
                            //filled out
                            $refillcontainers = ['user_id' => $request->user_id, 'product_id' => $product->id, 'transaction_id' => $row->id, 'amount' => $product->out, 'model' => 'filled', 'type' => 'C'];
                            $refillcontainerRequest = setRequest($refillcontainers);
                            $storeRefillcontainer = $this->refillcontainerService->store($refillcontainerRequest, true);
                            if (!$storeRefillcontainer->success) {
                                return sendError($storeRefillcontainer->message, '', '404', 'plain');
                            }
                            //empty in
                            $refillcontainers = ['user_id' => $request->user_id, 'product_id' => $product->id, 'transaction_id' => $row->id, 'amount' => $product->in, 'model' => 'empty', 'type' => 'D'];
                            $refillcontainerRequest = setRequest($refillcontainers);
                            $storeRefillcontainer = $this->refillcontainerService->store($refillcontainerRequest, true);
                            if (!$storeRefillcontainer->success) {
                                return sendError($storeRefillcontainer->message, '', '404', 'plain');
                            }
                            //reject in
                            $refillcontainers = ['user_id' => $request->user_id, 'product_id' => $product->id, 'transaction_id' => $row->id, 'amount' => $product->reject, 'model' => 'reject', 'type' => 'D'];
                            $refillcontainerRequest = setRequest($refillcontainers);
                            $storeRefillcontainer = $this->refillcontainerService->store($refillcontainerRequest, true);
                            if (!$storeRefillcontainer->success) {
                                return sendError($storeRefillcontainer->message, '', '404', 'plain');
                            }
                        }
                    }

                    //product_inventories
                    if ($request->type == "sd" || $request->type == "pr") {
                        if ($request->type == "sd") {
                            $inventoryType = "C";
                        }
                        if ($request->type == "pr") {
                            $inventoryType = "D";
                            $cogs = $this->cogsAverage($product);
                            //update cogs
                            $requestData = setRequest(['id' => $product->id, "cogs" => (int) $cogs]);
                            $this->productService->patch($requestData);
                        }
                        $product_inventories[] = ['product_id' => $product->id, 'qty' => $product->qty, 'type' => $inventoryType, 'warehouse_id' => $request->warehouse_id];
                    }
                }
            }
            $row->transaction_product()->sync($products);
            $row->product_inventories()->sync($product_inventories);
        }

        if ($request->type == 'si' || $request->type == 'pi') {
            //store ledger
            $storeLedger = $this->transactionLedger($request);
            if (!$storeLedger->success) {
                return sendError($storeLedger->message, '', '404', 'plain');
            }
            if ($request->payment == 'cash') {
                //return sendResponse($storeLedger->data, 'testttt', 'plain');
                $row->ledger_id = $storeLedger->data['ledger_id'];
            }
            if ($request->payment == 'credit') {
                //return sendResponse($storeLedger->data, 'testttt', 'plain');
                $row->ledger_id = $storeLedger->data['ledger_id'];
                $row->payreceivable_id = $storeLedger->data['payreceivable_id'];
            }
            $row->save();
            $row = $row->refresh();
        }

        return sendResponse($row, 'Data store successfully', 'plain');
    }

    public function update(Request $request)
    {
        //check register
        if (!isset($request->register)) {
            $register = date('Y') . '-' . date('m') . '-' . date('d');
            $request->request->add(['register' => $register]);
        }
        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->updateRequest->rules($data['id']), $this->updateRequest->messages());
        if ($validator->fails()) {
            return sendError('Data update error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        }

        //store transaction
        $row = Model::find($request->id);
        $row->fill($data)->save();
        $products = [];
        $product_inventories = [];

        //store transaction_product & product_inventories
        if (count($request->products) > 0) {
            if ($request->products) {
                foreach ($request->products as $product) {
                    $product = (object) $product;
                    $products[] = ['product_id' => $product->id, 'price' => $product->price, 'cogs' => $product->cogs, 'qty' => $product->qty, 'sub_total' => ($product->qty * $product->price)];
                    //product_inventories
                    if ($request->type == "sd" || $request->type == "pr") {
                        if ($request->type == "sd") {
                            $inventoryType = "C";
                        }
                        if ($request->type == "pr") {
                            $inventoryType = "D";
                            $cogs = $this->cogsAverage($product);
                            //update cogs
                            $requestData = setRequest(['id' => $product->id, "cogs" => (int) $cogs]);
                            $this->productService->patch($requestData);
                        }
                        $product_inventories[] = ['product_id' => $product->id, 'qty' => $product->qty, 'type' => $inventoryType, 'warehouse_id' => $request->warehouse_id];
                    }
                }
            }
            $row->transaction_product()->detach();
            $row->product_inventories()->detach();
            $row->transaction_product()->sync($products);
            $row->product_inventories()->sync($product_inventories);
        }

        return sendResponse($data, 'Data update successfully', 'plain');
    }

    public function continue (Request $request)
    {
        //set products
        foreach ($request->data as $product) {
            $products[] = ['product_id' => $product->id, 'price' => $product->pivot->price, 'qty' => $product->pivot->qty, 'sub_total' => ($product->pivot->qty * $product->pivot->price)];
            $i++;
        }
        //set request
        $dataRequest = [
            'parent_id' => $request->data->id,
            'type' => $request->type,
            'status' => 'pending',
            'user_id' => $request->data->user_id,
            'products' => $products,
        ];
        //store
        $requestData = setRequest($dataRequest);
        $row = $this->store($requestData);

        return sendResponse($row->data, 'Data store successfully', 'plain');
    }

    public function codeGenerate($type, $prefix, $period = '')
    {
        if ($period == '') {
            $period = date('Y');
        }
        $ledger = Model::where('type', $type)->where('created_at', 'LIKE', $period . '%')->orderBy('code', 'desc')->first();
        if ($ledger && (strlen($ledger->code) == config('user.code_length'))) {
            $last_code = $ledger->code;
        } else {
            $prefix = $prefix . str_replace("-", "", $period);
            $last_code = acc_codedef_generate($prefix, config('user.code_length'));
        }
        $code = acc_code_generate($last_code, config('user.code_length'), 7);
        return $code;
    }

    public function production(Request $request)
    {
        //check code
        if (!isset($request->code)) {
            $period = substr($request->register, 0, 4);
            $prefix = config('trades.type_prefix')[$request->type];
            $code = $this->codeGenerate($request->type, $prefix, $period);
            $request->request->add(['code' => $code]);
        }

        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        }
        //inits
        $product_inventories = [];
        $i = 0;

        //insert
        $row = Model::create($request->all());

        //store product_materials
        if (count($request->products) > 0) {
            if ($request->products) {
                foreach ($request->products as $product) {
                    $product = (object) $product;
                    //transaction products
                    $products = ['transaction_id' => $row->id, 'product_id' => $product->id, 'price' => $product->price, 'cogs' => $product->cogs, 'qty' => $product->qty, 'sub_total' => ($product->qty * $product->price)];

                    //refill container
                    $rowProduct = Products::where('id', $product->id)->first();
                    if ($rowProduct->refill == 'Y') {
                        //filled in
                        $refillcontainers = ['user_id' => $request->user_id, 'product_id' => $product->id, 'transaction_id' => $row->id, 'amount' => $product->qty, 'model' => 'filled', 'type' => 'D'];
                        $refillcontainerRequest = setRequest($refillcontainers);
                        $storeRefillcontainer = $this->refillcontainerService->store($refillcontainerRequest, true);
                        if (!$storeRefillcontainer->success) {
                            return sendError($storeRefillcontainer->message, '', '404', 'plain');
                        }
                        //empty out
                        $refillcontainers = ['user_id' => $request->user_id, 'product_id' => $product->id, 'transaction_id' => $row->id, 'amount' => $product->qty, 'model' => 'empty', 'type' => 'C'];
                        $refillcontainerRequest = setRequest($refillcontainers);
                        $storeRefillcontainer = $this->refillcontainerService->store($refillcontainerRequest, true);
                        if (!$storeRefillcontainer->success) {
                            return sendError($storeRefillcontainer->message, '', '404', 'plain');
                        }
                    }

                    //product inventories
                    $product_inventories[] = ['product_id' => $product->id, 'qty' => $product->qty, 'type' => "D", 'warehouse_id' => $request->warehouse_id];
                    //get new price for goods
                    $cogs_new = 0;
                    $product_materials = [];
                    foreach ($product->product_materials as $material) {
                        $material = (object) $material;
                        $cogs_new += ($material->qty / $product->qty) * $material->price;
                        $product_materials[] = ['product_id' => $material->id, 'qty' => $material->qty, 'qty_init' => $material->qty_init];
                    }
                    $product->price = $cogs_new;
                    $cogs = $this->cogsAverage($product);
                    //update cogs
                    $requestData = setRequest(['id' => $product->id, "cogs" => (int) $cogs]);
                    $this->productService->patch($requestData);
                    //insert transaction_product
                    $transaction_product = TransactionProduct::create($products);
                    //sync transaction_product_material
                    $transaction_product->materials()->sync($product_materials);
                }
            }
        }

        //store product_inventories
        if (count($request->product_inventories) > 0) {
            if ($request->product_inventories) {
                foreach ($request->product_inventories as $product) {
                    $product = (object) $product;
                    $product_inventories[] = ['product_id' => $product->id, 'qty' => $product->qty, 'type' => "C", 'warehouse_id' => $request->warehouse_id];
                }
            }
        }

        $row->product_inventories()->sync($product_inventories);

        return sendResponse($row, 'Data store successfully', 'plain');
    }

    public function productionUpdate(Request $request)
    {
        //check code
        if (!isset($request->code)) {
            $period = substr($request->register, 0, 4);
            $prefix = config('trades.type_prefix')[$request->type];
            $code = $this->codeGenerate($request->type, $prefix, $period);
            $request->request->add(['code' => $code]);
        }

        //validate input
        $data = array_merge($request->all());
        $validator = Validator::make($data, $this->createRequest->rules(), $this->createRequest->messages());
        if ($validator->fails()) {
            return sendError('Data store error: ' . $validator->errors()->all()[0], '', '404', 'plain');
        }
        //inits
        $product_inventories = [];
        $i = 0;

        //update
        $row = Model::find($request->id);
        $row->fill($data)->save();

        //store product_materials
        if (count($request->products) > 0) {
            if ($request->products) {
                $row->transaction_product()->detach();
                foreach ($request->products as $product) {
                    $product = (object) $product;
                    //transaction products
                    $products = ['transaction_id' => $row->id, 'product_id' => $product->id, 'price' => $product->price, 'cogs' => $product->cogs, 'qty' => $product->qty, 'sub_total' => ($product->qty * $product->price)];
                    //product inventories
                    $product_inventories[] = ['product_id' => $product->id, 'qty' => $product->qty, 'type' => "D", 'warehouse_id' => $request->warehouse_id];
                    //get new price for goods
                    $cogs_new = 0;
                    $product_materials = [];
                    foreach ($product->product_materials as $material) {
                        $material = (object) $material;
                        $cogs_new += ($material->qty / $product->qty) * $material->price;
                        $product_materials[] = ['product_id' => $material->id, 'qty' => $material->qty, 'qty_init' => $material->qty_init];
                    }
                    $product->price = $cogs_new;
                    $cogs = $this->cogsAverage($product);
                    //update cogs
                    $requestData = setRequest(['id' => $product->id, "cogs" => (int) $cogs]);
                    $this->productService->patch($requestData);
                    //insert transaction_product
                    $transaction_product = TransactionProduct::create($products);
                    //sync transaction_product_material
                    $transaction_product->materials()->sync($product_materials);
                }
            }
        }

        $row->product_inventories()->detach();
        //store product_inventories
        if (count($request->product_inventories) > 0) {
            if ($request->product_inventories) {
                foreach ($request->product_inventories as $product) {
                    $product = (object) $product;
                    $product_inventories[] = ['product_id' => $product->id, 'qty' => $product->qty, 'type' => "C", 'warehouse_id' => $request->warehouse_id];
                }
            }
        }

        $row->product_inventories()->sync($product_inventories);

        return sendResponse($row, 'Data store successfully', 'plain');
    }

    public function destroy($id)
    {
        $row = Model::where('id', $id)->first();
        $row->transaction_product()->detach();
        $row->product_inventories()->detach();
        //destroy refill container
        $delArr = [
            'transaction_id' => $row->id,
        ];
        $delRequest = setRequest($delArr);
        $this->refillcontainerService->destroy($delRequest);
        //destroy ledger
        if ($row->ledger_id > 0) {
            $this->ledgerService->destroy($row->ledger_id);
        }
        //destroy trs
        $row->delete();

        return sendResponse($row, 'Data delete successfully', 'plain');
    }

    public function cogsAverage($product)
    {
        $getStock = $this->productService->getStock($product->id);
        $row = $getStock->data;
        $balanceStock = (int) $row->totalD - (int) $row->totalC;
        if ($balanceStock <= 0) {
            return $product->price;
        }
        $priceChange = ($product->price - $row->cogs) * $product->qty;
        $stockNew = $product->qty + $balanceStock;
        $cogs = $row->cogs + ($priceChange / $stockNew);
        return $cogs;
    }

    public function transactionLedger(Request $request, $type = 'store')
    {
        //response arr
        $response_arr = array();
        //get trsType & paymentType
        if ($request->type == 'si') {
            $trsType = 'C';
            $paymentType = 'D';
            $trsMemo = 'Sale invoice';
            $payreceivableType = 'receivable';
            //get account module
            $accountModuleRequest = ['module' => config('trades.nameLower'), 'code' => 'sale'];
            $accountModuleRequest = setRequest($accountModuleRequest);
            $accountModule = $this->accountModuleService->index($accountModuleRequest);
            if (!$accountModule->success) {
                return sendError($accountModule->message, '', '404', 'plain');
            }
        }
        if ($request->type == 'pi') {
            $trsType = 'D';
            $paymentType = 'C';
            $trsMemo = 'Purchase invoice';
            $payreceivableType = 'payable';
            //get account module
            $accountModuleRequest = ['module' => config('trades.nameLower'), 'code' => 'inventory'];
            $accountModuleRequest = setRequest($accountModuleRequest);
            $accountModule = $this->accountModuleService->index($accountModuleRequest);
            if (!$accountModule->success) {
                return sendError($accountModule->message, '', '404', 'plain');
            }
        }
        //set ledger request
        $request->request->add(['title' => $trsMemo]);
        $acc_pay_trs = $accountModule->data[0]->account_id;
        if ($request->payment == 'cash') {
            $accountsArr[] = [
                'account_id' => $accountModule->data[0]->account_id,
                'amount' => $request->total,
                'type' => $trsType,
            ];
            $accountsArr[] = [
                'account_id' => $request->account_pay,
                'amount' => $request->total,
                'type' => $paymentType,
            ];
        }
        if ($request->type == 'si') {
            //get account module
            $accountModuleRequest = ['module' => config('trades.nameLower'), 'code' => 'inventory'];
            $accountModuleRequest = setRequest($accountModuleRequest);
            $accountModule = $this->accountModuleService->index($accountModuleRequest);
            if (!$accountModule->success) {
                return sendError($accountModule->message, '', '404', 'plain');
            }
            $accountsArr[] = [
                'account_id' => $accountModule->data[0]->account_id,
                'amount' => $request->totalcogs,
                'type' => 'C',
            ];
            //get account module
            $accountModuleRequest = ['module' => config('trades.nameLower'), 'code' => 'cogs'];
            $accountModuleRequest = setRequest($accountModuleRequest);
            $accountModule = $this->accountModuleService->index($accountModuleRequest);
            if (!$accountModule->success) {
                return sendError($accountModule->message, '', '404', 'plain');
            }
            $accountsArr[] = [
                'account_id' => $accountModule->data[0]->account_id,
                'amount' => $request->totalcogs,
                'type' => 'D',
            ];
        }
        if ($request->type == 'si' || ($request->type == 'pi' && $request->payment == 'cash')) {
            //store ledger
            $request->request->add(['accounts' => $accountsArr]);
            $request->request->add(['status' => 'close']);
            $request->request->remove('code');
            $request->request->remove('parent_id');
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
            $response_arr['ledger_id'] = $storeLedger->data->id;
        }
        if ($request->payment == 'credit') {
            if ($request->type == 'si') {
                //get account module
                $accountModuleRequest = ['module' => config('trades.nameLower'), 'code' => 'receivable'];
                $accountModuleRequest = setRequest($accountModuleRequest);
                $accountModule = $this->accountModuleService->index($accountModuleRequest);
                if (!$accountModule->success) {
                    return sendError($accountModule->message, '', '404', 'plain');
                }
            } else {
                //get account module
                $accountModuleRequest = ['module' => config('trades.nameLower'), 'code' => 'payable'];
                $accountModuleRequest = setRequest($accountModuleRequest);
                $accountModule = $this->accountModuleService->index($accountModuleRequest);
                if (!$accountModule->success) {
                    return sendError($accountModule->message, '', '404', 'plain');
                }
            }
            //store payreceivables
            $request->request->add(['amount' => $request->total]);
            $request->request->add(['type' => $payreceivableType]);
            $request->request->add(['status' => 'close']);
            $request->request->add(['account_id' => $accountModule->data[0]->account_id]);
            $request->request->add(['account_pay' => $acc_pay_trs]);
            $request->request->add(['title' => $trsMemo]);
            $request->request->add(['memo' => $trsMemo]);
            $request->request->remove('code');
            if ($type == 'store') {
                $storePayreceivable = $this->payreceivableService->store($request, true);
            } else {
                $request->request->remove('id');
                $request->request->add(['id' => $request->ledger_id]);
                $storePayreceivable = $this->payreceivableService->update($request, true);
            }
            if (!$storePayreceivable->success) {
                return sendError($storePayreceivable->message, '', '404', 'plain');
            }
            $response_arr['payreceivable_id'] = $storePayreceivable->data->id;
        }
        return sendResponse($response_arr, 'Data store successfully', 'plain');
    }
}

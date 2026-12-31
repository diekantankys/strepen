<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\TransactionResource;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\NewTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiTransactionsController extends ApiController
{
    // The relations of the transaction resource, with the product transaction counts to prevent N+1 queries
    private function resourceRelations(): array
    {
        return ['user', 'products' => fn ($query) => $query->withCount('transactions'), 'vouchers'];
    }

    // Api transactions index route
    public function index(Request $request)
    {
        $transactions = $this->getItems(Transaction::class, Transaction::select(), $request)
            ->with($this->resourceRelations())
            ->orderBy('created_at', 'DESC')
            ->paginate($this->getLimit($request))->withQueryString();

        return TransactionResource::collection($transactions);
    }

    // Api transactions show route
    public function show(Transaction $transaction)
    {
        $transaction->loadMissing($this->resourceRelations());

        return new TransactionResource($transaction);
    }

    // Api transactions store route
    public function store(Request $request)
    {
        // Validate input
        $rules = [
            'name' => 'required|min:2|max:48',
            'products' => 'array',
            'products.*.product_id' => 'required|integer|exists:products,id,active,1',
            'products.*.amount' => 'required|integer|min:1|max:'.Setting::get('max_stripe_amount'),
        ];
        $isForOtherUser = $request->user()->manager && $request->has('user_id');
        if ($isForOtherUser) {
            $rules['user_id'] = 'required|integer|exists:users,id,deleted_at,NULL';
        }
        $validation = Validator::make($request->all(), $rules);
        if ($validation->fails()) {
            return response(['errors' => $validation->errors()], 400);
        }

        $productsData = $request->input('products', []);
        if (count($productsData) == 0) {
            return response(['errors' => [
                'products' => 'You need to add minimal one product to the transaction',
            ]], 400);
        }

        $user = $isForOtherUser ? User::findOrFail($request->input('user_id')) : $request->user();
        $selectedProducts = collect($productsData)->map(function ($productData) {
            $product = Product::findOrFail($productData['product_id']);

            return ['product' => $product, 'price' => $product->price, 'amount' => $productData['amount']];
        });
        if ($user->minor && $selectedProducts->contains(fn ($selectedProduct) => $selectedProduct['product']->alcoholic)) {
            return response(['errors' => [
                'products' => 'Minors can not buy alcoholic products',
            ]], 400);
        }

        // Create transaction
        $transaction = new Transaction;
        $transaction->user_id = $user->id;
        $transaction->name = $request->input('name');
        $transaction->saveWithProducts($selectedProducts);

        // Notify the user when a manager creates the transaction for them
        if ($user->id != $request->user()->id && $user->id != 1) {
            $user->notifySafely(new NewTransaction($transaction));
        }

        // Return success message
        $transaction->loadMissing($this->resourceRelations());

        return [
            'message' => 'Your transaction is successfully created',
            'transaction' => new TransactionResource($transaction),
        ];
    }
}

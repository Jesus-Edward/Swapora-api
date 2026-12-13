<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveTransactionDisputeRequest;
use App\Http\Requests\StoreTransactionDisputeRequest;
use App\Http\Resources\TransactionResource;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TransactionController extends Controller
{
    public function __construct(
        protected TransactionService $transactionService
    ) {}

    /**
     * Get all transactions involving the authenticated user.
     */
    public function index(Request $request)
    {
        $perPage = min(
            max($request->integer('per_page', 10), 1),
            50
        );

        $transactions = $this->transactionService->getTransactions(
            $request->user(),
            $perPage
        );

        return TransactionResource::collection($transactions)
            ->additional([
                'message' => 'Transactions retrieved successfully.',
            ]);
    }

    /**
     * Get transactions where the user is the buyer.
     */
    public function buying(Request $request)
    {
        $perPage = min(
            max($request->integer('per_page', 10), 1),
            50
        );

        $transactions = $this->transactionService->getBuyingTransactions(
            $request->user(),
            $perPage
        );

        return TransactionResource::collection($transactions)
            ->additional([
                'message' => 'Buying transactions retrieved successfully.',
            ]);
    }

    /**
     * Get transactions where the user is the seller.
     */
    public function selling(Request $request)
    {
        $perPage = min(
            max($request->integer('per_page', 10), 1),
            50
        );

        $transactions = $this->transactionService->getSellingTransactions(
            $request->user(),
            $perPage
        );

        return TransactionResource::collection($transactions)
            ->additional([
                'message' => 'Selling transactions retrieved successfully.',
            ]);
    }

    /**
     * Get a single transaction.
     */
    public function show(
        Request $request,
        int $transactionId
    ): TransactionResource {
        $transaction = $this->transactionService->getTransactionDetails(
            $request->user(),
            $transactionId
        );

        return (new TransactionResource($transaction))
            ->additional([
                'message' => 'Transaction retrieved successfully.',
            ]);
    }

    /**
     * Start a transaction exchange.
     */
    public function start(
        Request $request,
        int $transactionId
    ): TransactionResource {
        $transaction = $this->transactionService->startExchange(
            $request->user(),
            $transactionId
        );

        return (new TransactionResource($transaction))
            ->additional([
                'message' => 'Transaction exchange started successfully.',
            ]);
    }

    /**
     * Confirm receipt of the item.
     */
    public function confirmReceipt(
        Request $request,
        int $transactionId
    ): TransactionResource {
        $transaction = $this->transactionService->confirmReceipt(
            $request->user(),
            $transactionId
        );

        return (new TransactionResource($transaction))
            ->additional([
                'message' => 'Receipt confirmed successfully.',
            ]);
    }

    /**
     * Cancel a transaction.
     */
    public function cancel(
        Request $request,
        int $transactionId
    ): TransactionResource {
        $transaction = $this->transactionService->cancelTransaction(
            $request->user(),
            $transactionId
        );

        return (new TransactionResource($transaction))
            ->additional([
                'message' => 'Transaction cancelled successfully.',
            ]);
    }

    /**
     * Raise a transaction dispute.
     */
    public function dispute(
        StoreTransactionDisputeRequest $request,
        int $transactionId
    ): TransactionResource {
        $transaction = $this->transactionService->raiseDispute(
            $request->user(),
            $transactionId,
            $request->validated()
        );

        return (new TransactionResource($transaction))
            ->additional([
                'message' => 'Transaction dispute raised successfully.',
            ]);
    }


    public function resolveDispute(
        ResolveTransactionDisputeRequest $request,
        int $transactionId
    ): TransactionResource {
        $transaction = $this->transactionService->resolveDispute(
            $request->user(),
            $transactionId,
            $request->validated()
        );

        return (new TransactionResource($transaction))
            ->additional([
                'message' => 'Transaction dispute resolved successfully.',
            ]);
    }
}

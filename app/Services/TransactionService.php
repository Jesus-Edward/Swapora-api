<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Enums\UserRole;
use App\Models\Listing;
use App\Models\Transaction;
use App\Models\TransactionDispute;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    /**
     * Base transaction query with relationships needed by the app.
     */
    private function transactionQuery(): Builder
    {
        return Transaction::query()->with([
            'listing.images',
            'offer.items.images',
            'buyer.profile',
            'seller.profile',
            'dispute.raisedBy',
            'dispute.resolvedBy',
        ]);
    }

    /**
     * Retrieve all transactions involving the authenticated user.
     */
    public function getTransactions(
        User $user,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->transactionQuery()
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->latest()
            ->paginate($perPage);

    }

    /**
     * Retrieve transactions where the authenticated user is the buyer.
     */
    public function getBuyingTransactions(
        User $user,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->transactionQuery()
            ->where('buyer_id', $user->id)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Retrieve transactions where the authenticated user is the seller.
     */
    public function getSellingTransactions(
        User $user,
        int $perPage = 10
    ): LengthAwarePaginator {
        return $this->transactionQuery()
            ->where('seller_id', $user->id)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Retrieve one transaction accessible to the authenticated user.
     */
    public function getTransactionDetails(
        User $user,
        int $transactionId
    ): Transaction {
        return $this->transactionQuery()
            ->whereKey($transactionId)
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->firstOrFail();
    }

    /**
     * Start the exchange for a transaction.
     */
    public function startExchange(
        User $user,
        int $transactionId
    ): Transaction {
        return DB::transaction(function () use ($user, $transactionId) {
            $transaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            // Only the buyer or seller can start the exchange.
            if (
                $transaction->buyer_id !== $user->id &&
                $transaction->seller_id !== $user->id
            ) {
                abort(404);
            }

            // Determine the required status before the exchange can begin.
            $requiredStatus = match ($transaction->type) {
                TransactionType::BARTER => TransactionStatus::PENDING,
                TransactionType::CASH,
                TransactionType::HYBRID => TransactionStatus::PAYMENT_CONFIRMED,
            };

            if ($transaction->status !== $requiredStatus) {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'This transaction is not ready to start the exchange.',
                    ],
                ]);
            }

            $transaction->update([
                'status' => TransactionStatus::IN_PROGRESS,
            ]);

            return $transaction->fresh()->load([
                'listing.images',
                'offer.items.images',
                'buyer.profile',
                'seller.profile',
            ]);
        });
    }

    /**
     * Confirm that the buyer has received the item.
     */
    public function confirmReceipt(
        User $user,
        int $transactionId
    ): Transaction {
        return DB::transaction(function () use ($user, $transactionId) {
            $transaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            // Only the buyer can confirm receipt.
            if ($transaction->buyer_id !== $user->id) {
                abort(404);
            }

            // Make repeated confirmation requests safe.
            if ($transaction->buyer_confirmed_at !== null) {
                return $transaction->load([
                    'listing.images',
                    'offer.items.images',
                    'buyer.profile',
                    'seller.profile',
                ]);
            }

            if ($transaction->status !== TransactionStatus::IN_PROGRESS) {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'Receipt can only be confirmed when the transaction is in progress.',
                    ],
                ]);
            }

            $updates = [
                'buyer_confirmed_at' => now(),
            ];

            // Barter transactions have no escrow payment to release.
            if ($transaction->type === TransactionType::BARTER) {
                $updates['status'] = TransactionStatus::COMPLETED;
                $updates['completed_at'] = now();
            }

            $transaction->update($updates);

            return $transaction->fresh()->load([
                'listing.images',
                'offer.items.images',
                'buyer.profile',
                'seller.profile',
            ]);
        });
    }


    /**
     * Cancel a transaction before the exchange begins.
     */
    public function cancelTransaction(
        User $user,
        int $transactionId
    ): Transaction {
        return DB::transaction(function () use ($user, $transactionId) {
            $transaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            // Only the buyer or seller can cancel.
            if (
                $transaction->buyer_id !== $user->id &&
                $transaction->seller_id !== $user->id
            ) {
                abort(404);
            }

            // Make repeated cancellation requests idempotent.
            if ($transaction->status === TransactionStatus::CANCELLED) {
                return $transaction->load([
                    'listing.images',
                    'offer.items.images',
                    'buyer.profile',
                    'seller.profile',
                ]);
            }

            // Cancellation is only permitted before payment confirmation
            // or the commencement of the exchange.
            if (! in_array($transaction->status, [
                TransactionStatus::PENDING,
                TransactionStatus::AWAITING_PAYMENT,
            ], true)) {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'This transaction can no longer be cancelled.',
                    ],
                ]);
            }

            // Lock the listing to prevent concurrent status changes.
            $listing = Listing::query()
                ->lockForUpdate()
                ->findOrFail($transaction->listing_id);

            $transaction->update([
                'status' => TransactionStatus::CANCELLED,
                'cancelled_at' => now(),
            ]);

            // Only reactivate a listing that is still reserved.
            if ($listing->status === ListingStatus::RESERVED) {
                $listing->update([
                    'status' => ListingStatus::ACTIVE,
                ]);
            }

            return $transaction->fresh()->load([
                'listing.images',
                'offer.items.images',
                'buyer.profile',
                'seller.profile',
            ]);
        });
    }


    /**
     * Raise a dispute against a transaction.
     */
    public function raiseDispute(
        User $user,
        int $transactionId,
        array $data
    ): Transaction {
        return DB::transaction(function () use ($user, $transactionId, $data) {
            $transaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            // Only transaction participants can raise disputes.
            if (
                $transaction->buyer_id !== $user->id &&
                $transaction->seller_id !== $user->id
            ) {
                abort(404);
            }

            // A transaction cannot be disputed more than once.
            if ($transaction->dispute()->exists()) {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'A dispute has already been raised for this transaction.',
                    ],
                ]);
            }

            // Determine when a dispute is allowed.
            $allowedStatuses = match ($transaction->type) {
                TransactionType::BARTER => [
                    TransactionStatus::IN_PROGRESS,
                ],
                TransactionType::CASH,
                TransactionType::HYBRID => [
                    TransactionStatus::PAYMENT_CONFIRMED,
                    TransactionStatus::IN_PROGRESS,
                ],
            };

            if (! in_array($transaction->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'This transaction cannot be disputed at its current stage.',
                    ],
                ]);
            }

            TransactionDispute::create([
                'transaction_id' => $transaction->id,
                'raised_by' => $user->id,
                'reason' => $data['reason'],
                'description' => $data['description'],
            ]);

            $transaction->update([
                'status' => TransactionStatus::DISPUTED,
            ]);

            return $transaction->fresh()->load([
                'listing.images',
                'offer.items.images',
                'buyer.profile',
                'seller.profile',
                'dispute.raisedBy',
            ]);
        });
    }


    public function resolveDispute(
        User $user,
        int $transactionId,
        array $data
    ): Transaction {
        if ($user->role !== UserRole::ADMIN) {
            abort(403);
        }

        return DB::transaction(function () use ($user, $transactionId, $data) {
            $transaction = Transaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if ($transaction->status !== TransactionStatus::DISPUTED) {
                throw ValidationException::withMessages([
                    'transaction' => [
                        'This transaction does not have an active dispute.',
                    ],
                ]);
            }

            $dispute = TransactionDispute::query()
                ->where('transaction_id', $transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($dispute->status, ['open', 'under_review'], true)) {
                throw ValidationException::withMessages([
                    'dispute' => [
                        'This dispute has already been resolved.',
                    ],
                ]);
            }

            $dispute->update([
                'status' => 'resolved',
                'resolved_by' => $user->id,
                'resolution' => $data['resolution'],
                'resolved_at' => now(),
            ]);

            return $transaction->fresh()->load([
                'listing.images',
                'offer.items.images',
                'buyer.profile',
                'seller.profile',
                'dispute.raisedBy',
                'dispute.resolvedBy',
            ]);
        });
    }
}

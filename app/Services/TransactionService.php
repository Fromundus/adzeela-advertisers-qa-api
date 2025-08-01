<?php

namespace App\Services;

use App\Models\TableTransaction;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransactionService
{
    /**
     * Create a new transaction.
     *
     * @param array $data
     * @return TableTransaction
     * @throws Throwable
     */
    public function createTransaction(array $data)
    {
        DB::beginTransaction(); // Wrap in a transaction for data integrity

        try {
            $transaction = TableTransaction::create($data);
            DB::commit();
            return $transaction;
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e; // Re-throw the exception after rolling back
        }
    }

    public function getTransactionsByUser($type){
        try {
            $query = TableTransaction::where('user_id', Auth::id())->where('type', $type);

            $transactions = $query->get();

            return response()->json($transactions, 200);
        } catch (\Exception $e) {
            return response()->json($e->getMessage(), $e->getCode());

        }
    }

    // /**
    //  * Update an existing transaction.
    //  *
    //  * @param TableTransaction $transaction
    //  * @param array $data
    //  * @return TableTransaction|null
    //  * @throws Throwable
    //  */
    // public function updateTransaction(TableTransaction $transaction, array $data)
    // {
    //     DB::beginTransaction();
    //     try {
    //         $transaction->update($data);
    //         DB::commit();
    //         return $transaction;
    //     } catch (Throwable $e) {
    //         DB::rollBack();
    //         throw $e;
    //     }
    // }


    // /**
    //  * Get a transaction by ID.
    //  *
    //  * @param int $id
    //  * @return TableTransaction|null
    //  */
    // public function getTransactionById(int $id)
    // {
    //     return TableTransaction::find($id);
    // }

    // /**
    //  * Get all transactions for a user.
    //  *
    //  * @param int $userId
    //  * @return \Illuminate\Database\Eloquent\Collection
    //  */
    // public function getTransactionsByUser(int $userId)
    // {
    //     return TableTransaction::where('user_id', $userId)->get();
    // }

    // /**
    //  * Get transactions by type.
    //  *
    //  * @param string $type
    //  * @return \Illuminate\Database\Eloquent\Collection
    //  */
    // public function getTransactionsByType(string $type)
    // {
    //     return TableTransaction::where('type', $type)->get();
    // }

    // /**
    //  * Get transactions by status.
    //  *
    //  * @param string $status
    //  * @return \Illuminate\Database\Eloquent\Collection
    //  */
    // public function getTransactionsByStatus(string $status)
    // {
    //     return TableTransaction::where('status', $status)->get();
    // }

    // /**
    //  * Delete a transaction.
    //  *
    //  * @param TableTransaction $transaction
    //  * @return bool|null
    //  * @throws Throwable
    //  */
    // public function deleteTransaction(TableTransaction $transaction): ?bool
    // {
    //     DB::beginTransaction();
    //     try {
    //         $result = $transaction->delete();
    //         DB::commit();
    //         return $result;
    //     } catch (Throwable $e) {
    //         DB::rollBack();
    //         throw $e;
    //     }
    // }


    // /**
    //  * Update transaction status.
    //  *
    //  * @param TableTransaction $transaction
    //  * @param string $status
    //  * @return TableTransaction|null
    //  * @throws Throwable
    //  */
    // public function updateTransactionStatus(TableTransaction $transaction, string $status)
    // {
    //     return $this->updateTransaction($transaction, ['status' => $status]);
    // }

}
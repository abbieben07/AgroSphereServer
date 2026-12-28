<?php

namespace App\Traits;

use App\Enums\Transaction\Type;
use App\Models\Transaction;
use Cknow\Money\Money;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Trait Transactable
 *
 * @property Money $amount
 * @property-read Collection<int, Transaction> $transactions
 * @property-read Collection<int, Transaction> $credits
 * @property-read Collection<int, Transaction> $debits
 * @property-read Collection<int, Transaction> $charges
 * @property-read Collection<int, Transaction> $penalties
 * @property Money $credited
 * @property Money $debited
 * @property Money $charged
 * @property Money $penalized
 * @property Money $balance
 */
trait HasTransactions
{
    public function transactions(): MorphMany
    {
        return $this->morphMany(Transaction::class, "transactable");
    }

    public function credits(): MorphMany
    {
        return $this->transactions()->successful()->whereType(Type::CREDIT);
    }

    public function debits(): MorphMany
    {
        return $this->transactions()->successful()->whereType(Type::DEBIT);
    }

    public function charges(): MorphMany
    {
        return $this->transactions()->successful()->whereType(Type::CHARGE);
    }

    public function penalties(): MorphMany
    {
        return $this->transactions()->successful()->whereType(Type::PENALTY);
    }

    public function credited(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->credits->sumMoney("amount")
        );
    }

    public function debited(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->debits->sumMoney("amount")
        );
    }

    public function charged(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->charges->sumMoney("amount")
        );
    }

    public function penalized(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->penalties->sumMoney("amount")
        );
    }

    // public function service(Transaction $transaction): void
    // {
    // }
}

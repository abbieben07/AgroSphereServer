<?php

namespace App\Custom;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Query\Expression;

/**
 * User IDs are numeric, while addresses store both user IDs and organisation ULIDs as text.
 *
 * @extends MorphOne<Address, User>
 */
class UserAddress extends MorphOne
{
    protected function whereInMethod(Model $model, $key): string
    {
        return "whereIn";
    }

    public function getQualifiedParentKeyName(): Expression
    {
        $column = $this->getQuery()->getQuery()->getGrammar()->wrap(parent::getQualifiedParentKeyName());

        return new Expression("CAST({$column} AS VARCHAR(26))");
    }
}

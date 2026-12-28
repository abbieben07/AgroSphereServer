<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class UniqueEncrypted implements ValidationRule
{

    public function __construct(private string $table, private string $column, private ?string $exceptId = null)
    {
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail) : void
    {
        if (app()->environment([ "local", "development", "staging" ])) return;

        $query = DB::table($this->table);

        // Exclude the record with the specified ID if provided
        if ($this->exceptId) {
            $query->where("id", "<>", $this->exceptId);
        }

        $encryptedValues = $query->pluck($this->column);

        foreach ($encryptedValues as $encryptedValue) {
            if (!is_null($encryptedValue)) {
                if (Crypt::decrypt($encryptedValue, false) === $value) {
                    $fail("The :attribute must be unique.");
                }
            }
        }

    }
}

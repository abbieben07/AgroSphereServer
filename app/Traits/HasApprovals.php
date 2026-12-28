<?php

namespace App\Traits;

use App\Models\Approval;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Summary of HasApprovals
 *
 * @property-read ?Approval $approval
 */
trait HasApprovals
{
    public function casts()
    {
        return [
            "approved_at" => "datetime",
        ];
    }

    // public static $observables = [
    //     "approving",
    //     "approved"
    // ];

    public function approve()
    {
        $this->fireModelEvent("approving");
        $this->touch("approved_at");
        $this->fireModelEvent("approved");
    }

    public function isApproved(): bool
    {
        return $this->approval()->exists();
    }

    public function approval(): MorphOne
    {
        return $this->morphOne(Approval::class, "approvable");
    }
}

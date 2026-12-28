<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * BaseModel
 *
 * @property ?Carbon $deleted_at
 */
trait BaseModel
{
    use SimpleModel;
    use SoftDeletes;


    public function clear(array|string $columns = [ "*" ])
    {
        if (is_array($columns)) {
            foreach ($columns as $column) {
                $this->setAttribute($column, null);
            }
        } else {
            $this->setAttribute($columns, null);
        }
    }
}

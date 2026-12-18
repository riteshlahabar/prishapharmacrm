<?php

namespace App\Modules\Persons\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One of a client's extra mobile numbers; the primary is `persons.mobile`. */
#[Fillable(['mobile'])]
class PersonMobile extends Model
{
    protected $table = 'person_mobiles';

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}

<?php

namespace App\Modules\Persons\Support;

/**
 * The states and union territories, for the client form's `state` suggestion
 * list.
 *
 * A **suggestion**, not a master: `persons.state` stays free text and the
 * requests validate it as a string, because the two Flutter apps have a plain
 * text field and a rep typing "Maharastra" must still be able to save the
 * client. A `Rule::in` here would turn a typo on a phone into a 422 the rep
 * cannot fix, and a rename or a new UT into a deploy.
 *
 * Not a table either: this list changes about once a decade, and a master
 * would need a screen, a seeder and a migration to say what one constant
 * says (docs/modules/persons.md).
 */
final class IndianStates
{
    /** @return array<int, string> Alphabetical: states, then the UTs. */
    public static function all(): array
    {
        return [
            'Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chhattisgarh',
            'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jharkhand',
            'Karnataka', 'Kerala', 'Madhya Pradesh', 'Maharashtra', 'Manipur',
            'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Punjab',
            'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura',
            'Uttar Pradesh', 'Uttarakhand', 'West Bengal',

            'Andaman and Nicobar Islands', 'Chandigarh',
            'Dadra and Nagar Haveli and Daman and Diu', 'Delhi',
            'Jammu and Kashmir', 'Ladakh', 'Lakshadweep', 'Puducherry',
        ];
    }
}

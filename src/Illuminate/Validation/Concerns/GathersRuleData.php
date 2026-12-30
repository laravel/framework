<?php

namespace Illuminate\Validation\Concerns;

use Illuminate\Support\Arr;

trait GathersRuleData
{
    /**
     * Get the data needed to validate the given attribute.
     *
     * @param  string  $attribute
     * @return array
     */
    protected function dataForValidation($attribute)
    {
        // Custom rules may depend on other fields, so they will need all of the data. The
        // built-in rules only need the attribute that is currently being validated.
        if ($this->customRules || ! Arr::has($this->data, $attribute)) {
            return $this->data;
        }

        $data = [];

        Arr::set($data, $attribute, Arr::get($this->data, $attribute));

        return $data;
    }
}

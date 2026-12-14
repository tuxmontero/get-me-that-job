<?php

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

trait HasEnumLabel
{
    public function getLabel(): string
    {
        $key = Str::snake(class_basename(static::class)).'.'.$this->value;

        return (string) __("enums.{$key}");
    }
}

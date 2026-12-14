<?php

namespace App\Services\Ai;

class PrivacyFilter
{
    /** @var array<int, string> */
    protected const PRIVATE_KEYS = [
        'api_key', 'password', 'password_confirmation', 'remember_token', 'email', 'phone',
        'phone_number', 'address', 'date_of_birth', 'national_id', 'ssn', 'tax_id',
        'bank_account', 'iban', 'private_notes', 'private', 'secret',
    ];

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function clean(array $context): array
    {
        foreach ($context as $key => $value) {
            if (in_array(mb_strtolower((string) $key), self::PRIVATE_KEYS, true)) {
                unset($context[$key]);

                continue;
            }

            if (is_array($value)) {
                $context[$key] = $this->clean($value);
            }
        }

        return $context;
    }
}

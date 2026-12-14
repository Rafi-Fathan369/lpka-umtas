<?php

namespace App\DTOs\Integrations;

use App\Models\ExternalIdentity;
use Illuminate\Support\Facades\Validator;

final readonly class GoogleIdentity
{
    public function __construct(
        #[\SensitiveParameter] public string $subject,
        public string $email,
        public string $name,
    ) {
        ExternalIdentity::keyFor('google', $subject);
        Validator::make(['email' => $email, 'name' => $name], [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ])->validate();
    }
}

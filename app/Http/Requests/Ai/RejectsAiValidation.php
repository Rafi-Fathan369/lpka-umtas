<?php

namespace App\Http\Requests\Ai;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

trait RejectsAiValidation
{
    protected function failedValidation(Validator $validator): never
    {
        // No raw prompt/document input is flashed into session history.
        throw new HttpResponseException(response()->json(['message' => 'Periksa isian bantuan AI.', 'errors' => $validator->errors()], 422));
    }
}

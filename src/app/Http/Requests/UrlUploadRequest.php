<?php

namespace AnimalInstinct\LaravelBackpackEditorJs\app\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UrlUploadRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return backpack_auth()->check();
    }

    /**
     * @return array
     */
    public function rules()
    {
        return [
            'url' => 'required|string|max:2048|url|starts_with:http://,https://',
        ];
    }

    /**
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => 0,
            'message' => $validator->errors()->first(),
        ], 422));
    }
}

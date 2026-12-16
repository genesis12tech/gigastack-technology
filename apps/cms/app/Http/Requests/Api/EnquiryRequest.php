<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The contact form body (contract EnquiryRequest). One message per field, the reference's own copy, for
 * every rule on that field. Keys outside the schema are refused.
 */
class EnquiryRequest extends FormRequest
{
    private const FIELD_MESSAGES = [
        'name' => 'Enter your full name',
        'email' => 'Enter your email address',
        'phone' => 'Use digits only, with the country code, e.g. +91 98300 00000',
        'city' => 'Keep the city name under 60 characters',
        'service' => 'Choose a service, or “Not sure yet”',
        'message' => 'Tell us a little about your project',
        'budget' => 'Choose a range',
        'company' => 'Keep the company name under 255 characters',
        'sourcePage' => 'Use a site address that starts with /',
        'idempotencyKey' => 'Keep the Idempotency-Key under 255 characters',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $blank = [];
        foreach (['company', 'phone', 'city', 'budget', 'sourcePage'] as $field) {
            if ($this->input($field) === '') {
                $blank[$field] = null;
            }
        }
        $this->merge($blank);
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        // The header's value is validated; a body field of the same name is never trusted (it is refused as unknown).
        return ['idempotencyKey' => $this->header('Idempotency-Key')] + $this->all();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:1', 'max:255'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'city' => ['nullable', 'string', 'max:60'],
            'budget' => ['nullable', Rule::in(['under-50k', '50k-1.5l', '1.5l-5l', '5l-plus', 'not-sure'])],
            'service' => ['required', Rule::in(['web-design', 'web-development', 'digital-marketing', 'branding', 'mobile-app-development', 'not-sure'])],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'sourcePage' => ['nullable', 'string', 'starts_with:/'],
            'website' => ['nullable', 'string'],
            'idempotencyKey' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [];
        foreach (self::FIELD_MESSAGES as $field => $text) {
            foreach (['required', 'string', 'min', 'max', 'email', 'regex', 'in', 'starts_with'] as $rule) {
                $messages["{$field}.{$rule}"] = $text;
            }
        }
        $messages['message.max'] = 'Keep your message under 2000 characters';

        return $messages;
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (array_diff(array_keys($this->all()), array_diff(array_keys($this->rules()), ['idempotencyKey'])) as $unknown) {
                $validator->errors()->add((string) $unknown, 'This field is not accepted');
            }
        });
    }

    /**
     * The enquiry as RecordLead takes it.
     *
     * @return array{name: string, email: string, company: ?string, phone: ?string, city: ?string, budget: ?string, service: string, message: string, sourcePage: ?string}
     */
    public function enquiry(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'email' => $data['email'],
            'company' => $data['company'] ?? null,
            'phone' => $data['phone'] ?? null,
            'city' => $data['city'] ?? null,
            'budget' => $data['budget'] ?? null,
            'service' => $data['service'],
            'message' => $data['message'],
            'sourcePage' => $data['sourcePage'] ?? null,
        ];
    }
}

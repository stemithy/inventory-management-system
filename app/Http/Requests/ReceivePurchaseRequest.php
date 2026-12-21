<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceivePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'received_date' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'submission_token' => [
                'required',
                'uuid',
            ],

            'quantities' => [
                'required',
                'array',
                'min:1',
            ],

            'quantities.*' => [
                'required',
                'integer',
                'min:0',
            ],

            'packing_slip_number' => [
                'nullable',
                'string',
                'max:255',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'attachments' => [
                'nullable',
                'array',
                'max:10',
            ],

            'attachments.*' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'received_date.required' =>
                'Please enter the receiving date.',

            'received_date.before_or_equal' =>
                'The receiving date cannot be in the future.',

            'quantities.required' =>
                'Please enter the quantities received.',

            'quantities.*.integer' =>
                'Receiving quantities must be whole numbers.',

            'quantities.*.min' =>
                'Receiving quantities cannot be negative.',

            'attachments.max' =>
                'A maximum of 10 packing slip files may be uploaded.',

            'attachments.*.mimes' =>
                'Packing slips must be PDF, JPG, PNG or WebP files.',

            'attachments.*.max' =>
                'Each packing slip file must be 10 MB or smaller.',

            'submission_token.uuid' =>
                'Invalid receiving session. Please reload the form.',
        ];
    }
}

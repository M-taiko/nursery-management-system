<?php

namespace App\Http\Requests;

use App\Models\FeeInvoice;
use App\Rules\InNursery;
use Illuminate\Foundation\Http\FormRequest;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage vouchers');
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:receipt,payment',
            'amount' => 'required|numeric|min:0.01',
            'voucher_date' => 'required|date',
            'party_name' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,bank_transfer,card,online',
            'reference' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:500',
            'fee_invoice_id' => ['nullable', new InNursery(FeeInvoice::class)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['fee_invoice_id' => $this->input('fee_invoice_id') ?: null]);
    }

    public function messages(): array
    {
        return [
            'type.required' => 'نوع السند مطلوب',
            'amount.required' => 'المبلغ مطلوب',
            'party_name.required' => 'اسم الطرف مطلوب',
            'voucher_date.required' => 'تاريخ السند مطلوب',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\MediosBilling;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The reporting period (UTC calendar days, both ends included) and page size.
 * Authentication is VerifyUsageApiSignature's job; it runs before this.
 */
class UsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.config('mediosbilling.usage_api.per_page_max')],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $maxDays = (int) config('mediosbilling.usage_api.max_range_days');

            if ($this->from()->diffInDays($this->to()) >= $maxDays) {
                $validator->errors()->add('to', "The period may cover at most {$maxDays} days.");
            }
        });
    }

    public function from(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('from')->toString(), 'UTC')->startOfDay();
    }

    public function to(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d', $this->string('to')->toString(), 'UTC')->endOfDay();
    }

    public function perPage(): int
    {
        return $this->integer('per_page', (int) config('mediosbilling.usage_api.per_page_default'));
    }
}

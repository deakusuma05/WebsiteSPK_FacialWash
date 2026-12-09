<?php

namespace App\Http\Requests;

use App\Services\AhpService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CalculateAhpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $pairs = $this->input('pairs');
        if (! is_array($pairs)) {
            return;
        }

        $normalized = [];
        foreach ($pairs as $key => $pair) {
            if (! is_array($pair)) {
                $normalized[$key] = $pair;
                continue;
            }

            $side = $pair['selected_side'] ?? null;
            $scale = $pair['scale'] ?? null;

            // When user selects "equal", default scale to 1 if omitted
            if ($side === 'equal' && ($scale === null || $scale === '')) {
                $pair['scale'] = 1;
            }

            $normalized[$key] = $pair;
        }

        $this->merge(['pairs' => $normalized]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'pairs' => ['required', 'array'],
        ];

        $definitions = app(AhpService::class)->getIndividualPairDefinitions();
        foreach ($definitions as $def) {
            $key = $def['key'];
            $rules["pairs.{$key}"] = ['required', 'array'];
            $rules["pairs.{$key}.selected_side"] = ['required', 'in:left,equal,right'];
            $rules["pairs.{$key}.scale"] = ['required', 'integer', 'between:1,9'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'pairs.required' => 'Seluruh 10 pasangan perbandingan kriteria wajib diisi.',
            'pairs.array' => 'Format data perbandingan berpasangan tidak valid.',
        ];

        $definitions = app(AhpService::class)->getIndividualPairDefinitions();
        foreach ($definitions as $def) {
            $key = $def['key'];
            $pairLabel = "{$def['left_code']} ({$def['left_name']}) vs {$def['right_code']} ({$def['right_name']})";

            $messages["pairs.{$key}.required"] = "Perbandingan {$pairLabel} wajib diisi.";
            $messages["pairs.{$key}.selected_side.required"] = "Pilih sisi prioritas untuk {$pairLabel}.";
            $messages["pairs.{$key}.selected_side.in"] = "Pilihan sisi prioritas untuk {$pairLabel} tidak valid.";
            $messages["pairs.{$key}.scale.required"] = "Pilih skala Saaty (1–9) untuk {$pairLabel}.";
            $messages["pairs.{$key}.scale.integer"] = "Skala Saaty untuk {$pairLabel} harus berupa bilangan bulat 1 sampai 9.";
            $messages["pairs.{$key}.scale.between"] = "Skala Saaty untuk {$pairLabel} harus bernilai antara 1 hingga 9.";
        }

        return $messages;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $pairs = $this->input('pairs', []);
            if (! is_array($pairs)) {
                return;
            }

            $definitions = app(AhpService::class)->getIndividualPairDefinitions();
            foreach ($definitions as $def) {
                $key = $def['key'];
                $pair = $pairs[$key] ?? null;
                if (! is_array($pair)) {
                    continue;
                }

                $side = $pair['selected_side'] ?? null;
                $scale = isset($pair['scale']) && is_numeric($pair['scale']) ? (int) $pair['scale'] : null;

                if ($side === 'equal' && $scale !== null && $scale !== 1) {
                    $validator->errors()->add(
                        "pairs.{$key}.scale",
                        "Untuk pilihan Sama Penting pada {$def['left_code']} vs {$def['right_code']}, nilai skala harus 1."
                    );
                }
            }
        });
    }
}

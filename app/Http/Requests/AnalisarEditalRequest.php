<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnalisarEditalRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize()
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'edital_url' => 'nullable|url|max:2000',
            'edital_pdf' => 'nullable|file|mimes:pdf|max:20480',
        ];
    }

    /**
     * @return void
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (! $this->filled('edital_url') && ! $this->hasFile('edital_pdf')) {
                $validator->errors()->add('edital_url', 'Informe o link do edital/aviso ou envie o PDF.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'edital_url.url' => 'Informe um link válido (http/https).',
            'edital_pdf.mimes' => 'O edital precisa ser um PDF.',
            'edital_pdf.max' => 'O PDF do edital pode ter no máximo 20 MB.',
        ];
    }
}

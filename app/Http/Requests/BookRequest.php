<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'genre' => ['required', 'string', 'max:255'],
            'publication_year' => ['required', 'integer', 'between:1,9999'],
            'total_copies' => ['required', 'integer', 'between:0,4294967295'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'title' => 'titolo',
            'author' => 'autore',
            'genre' => 'genere',
            'publication_year' => 'anno di pubblicazione',
            'total_copies' => 'copie totali',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Il campo :attribute è obbligatorio.',
            'string' => 'Il campo :attribute deve contenere testo.',
            'integer' => 'Il campo :attribute deve essere un numero intero.',
            'max.string' => 'Il campo :attribute può contenere al massimo :max caratteri.',
            'between.numeric' => 'Il campo :attribute deve essere compreso tra :min e :max.',
        ];
    }
}

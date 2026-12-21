<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FlightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(['is_international' => false]);
        if (is_string($this->number)) {
            $this->merge(['number' => strtoupper($this->number)]);
        }
    }

    public function rules(): array
    {
        return [
            'airport_id' => ['bail', 'required', 'integer', 'exists:airports,id'],
            'number' => ['bail', 'required', 'string', 'min:2', 'max:154', 'regex:/^[A-Z]{2}[0-9]{1,4}$/',
                Rule::unique('flights', 'number')->ignore($this->route('flight')?->id)],
            'departure_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ticket_price' => ['bail', 'required', 'numeric', 'between:0,99999999.99', 'decimal:0,2'],
            'seats' => ['bail', 'required', 'integer', 'between:1,853'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_international' => ['boolean'],
            'crew' => ['array'],
            'crew.*' => ['bail', 'integer', 'distinct', 'exists:crew_members,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'number' => 'Номер рейса', 'airport_id' => 'Аэропорт', 'seats' => 'Места',
            'ticket_price' => 'Цена', 'description' => 'Описание', 'departure_at' => 'Вылет',
            'is_international' => 'Международный рейс',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Заполните поле «:attribute».',
            'crew.array' => 'Выберите экипаж из списка.',
            'crew.*.distinct' => 'Участник указан повторно.',
            'crew.*.exists' => 'Участник экипажа не найден.',
            'string' => 'Введите текст.',
            'integer' => 'Введите целое число.',
            'numeric' => 'Введите число.',
            'boolean' => 'Неверное значение флажка.',
            'max.string' => 'Допускается не более :max символов.',
            'number.min' => 'Номер должен содержать не менее 2 символов.',
            'number.regex' => 'Введите две латинские буквы и от одной до четырёх цифр.',
            'number.unique' => 'Такой номер рейса уже существует.',
            'airport_id.exists' => 'Аэропорт не найден.',
            'departure_at.date_format' => 'Укажите дату и время вылета.',
            'seats.between' => 'Число мест должно быть от 1 до 853.',
            'ticket_price.between' => 'Цена должна быть от 0 до 99 999 999,99 ₸.',
            'ticket_price.decimal' => 'Допустимо до двух знаков после запятой.',
        ];
    }
}

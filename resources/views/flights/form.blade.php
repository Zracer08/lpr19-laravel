@extends('layouts.app')
@section('title', $flight->exists ? 'Изменить рейс' : 'Новый рейс')
@section('content')
<h1>@yield('title')</h1>
<form method="post" class="panel" novalidate
      action="{{ $flight->exists ? route('flights.update', $flight) : route('flights.store') }}">
    @csrf
    @if($flight->exists)
        @method('PUT')
    @endif
    <label>Номер рейса
        <input name="number" value="{{ old('number', $flight->number) }}" placeholder="KC102">
        @error('number')<span class="error">{{ $message }}</span>@enderror
    </label>
    <label>Аэропорт вылета
        <select name="airport_id">
            <option value="">Выберите аэропорт</option>
            @foreach($airports as $airport)
                <option value="{{ $airport->id }}" @selected(old('airport_id', $flight->airport_id) == $airport->id)>
                    {{ $airport->city }} · {{ $airport->code }}
                </option>
            @endforeach
        </select>
        @error('airport_id')<span class="error">{{ $message }}</span>@enderror
    </label>
    <label>Дата и время вылета
        <input type="datetime-local" name="departure_at" value="{{ old('departure_at', $flight->departure_at?->format('Y-m-d\TH:i')) }}">
        @error('departure_at')<span class="error">{{ $message }}</span>@enderror
    </label>
    <label>Количество мест
        <input type="number" name="seats" value="{{ old('seats', $flight->seats) }}">
        @error('seats')<span class="error">{{ $message }}</span>@enderror
    </label>
    <label>Цена билета, ₸
        <input type="number" step="0.01" name="ticket_price" value="{{ old('ticket_price', $flight->ticket_price) }}">
        @error('ticket_price')<span class="error">{{ $message }}</span>@enderror
    </label>
    <label><input type="checkbox" name="is_international" value="1" @checked(old('is_international', $flight->is_international))> Международный рейс
        @error('is_international')<span class="error">{{ $message }}</span>@enderror
    </label>
    <label class="wide">Описание
        <textarea name="description">{{ old('description', $flight->description) }}</textarea>
        @error('description')<span class="error">{{ $message }}</span>@enderror
    </label>
    <fieldset class="wide">
        <legend>Экипаж</legend>
        @php($selected = session()->hasOldInput() ? (array) old('crew', []) : $flight->crewMembers->modelKeys())
        <div class="actions">
            @foreach($members as $member)
                <label><input type="checkbox" name="crew[]" value="{{ $member->id }}" @checked(in_array($member->id, $selected))> {{ $member->name }}</label>
            @endforeach
        </div>
        @error('crew')<span class="error">{{ $message }}</span>@enderror
        @error('crew.*')<span class="error">{{ $message }}</span>@enderror
    </fieldset>
    <div class="wide actions"><button>Сохранить</button><a href="/flights">Отмена</a></div>
</form>
@endsection

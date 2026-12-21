@extends('layouts.app')
@section('title', 'Рейсы')
@section('content')
<div class="row">
    <h1>Рейсы <small>Найдено рейсов — {{ $flights->total() }}</small></h1>
    <a class="btn" href="{{ route('flights.create') }}">+ Добавить рейс</a>
</div>
<form class="filters" method="get">
    <input name="q" placeholder="Номер рейса" aria-label="Номер рейса" value="{{ request('q') }}">
    <select name="airport_id" aria-label="Аэропорт вылета">
        <option value="">Все аэропорты</option>
        @foreach($airports as $airport)
            <option value="{{ $airport->id }}" @selected(request('airport_id') == $airport->id)>{{ $airport->city }}</option>
        @endforeach
    </select>
    <select name="is_international" aria-label="Тип рейса">
        <option value="">Все рейсы</option>
        <option value="0" @selected(request('is_international') === '0')>Внутренние</option>
        <option value="1" @selected(request('is_international') === '1')>Международные</option>
    </select>
    <button>Найти</button><a href="/flights">Сбросить</a>
</form>
<div class="box">
<table>
    <thead><tr><th>Рейс</th><th>Откуда</th><th>Вылет</th><th>Мест</th><th>Билет</th><th>Действия</th></tr></thead>
    <tbody>
    @forelse($flights as $flight)
        <tr>
            <td><strong>{{ $flight->number }}</strong><small>{{ $flight->is_international ? 'Международный' : 'Внутренний' }}</small></td>
            <td>{{ $flight->airport->city }} · {{ $flight->airport->code }}</td>
            <td>{{ $flight->departure_at->format('d.m.Y H:i') }}<small>В экипаже — {{ $flight->crewMembers->count() }}</small></td>
            <td>{{ $flight->seats }}</td>
            <td>{{ number_format($flight->ticket_price, 2, ',', ' ') }} ₸</td>
            <td><div class="actions">
                <a href="{{ route('flights.edit', $flight) }}">Изменить</a>
                <form method="post" action="{{ route('flights.destroy', $flight) }}" onsubmit="return confirm('Удалить рейс?')">
                    @csrf
                    @method('DELETE')
                    <button class="danger">Удалить</button>
                </form>
            </div></td>
        </tr>
    @empty
        <tr><td colspan="6">Рейсы не найдены</td></tr>
    @endforelse
    </tbody>
</table>
</div>
{{ $flights->links() }}
@endsection

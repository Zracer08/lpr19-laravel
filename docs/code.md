# Листинги

## app/Http/Controllers/AirportController.php

```php
<?php

namespace App\Http\Controllers;

use App\Models\Airport;
use Illuminate\Database\QueryException;

class AirportController extends Controller
{
    public function index()
    {
        return view('airports.index', [
            'airports' => Airport::withCount('flights')->orderBy('city')->get(),
        ]);
    }

    public function destroy(Airport $airport)
    {
        try {
            $airport->delete();
        } catch (QueryException $e) {
            if (!in_array($e->errorInfo[1] ?? null, [1451, 19], true)) {
                throw $e;
            }

            return back()->with('status', 'Сначала перенесите или удалите рейсы этого аэропорта.');
        }

        return to_route('airports.index')->with('status', "Аэропорт {$airport->code} удалён.");
    }
}
```

## app/Http/Controllers/Controller.php

```php
<?php

namespace App\Http\Controllers;

abstract class Controller
{

}
```

## app/Http/Controllers/FlightController.php

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\FlightRequest;
use App\Models\Airport;
use App\Models\CrewMember;
use Illuminate\Support\Facades\DB;
use App\Models\Flight;
use Illuminate\Http\Request;

class FlightController extends Controller
{
    public function index(Request $request)
    {
        $query = Flight::with(['airport', 'crewMembers']);
        if ($request->filled('q')) {
            $query->where('number', 'like', '%'.$request->string('q')->trim().'%');
        }
        foreach (['airport_id', 'is_international'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->integer($field));
            }
        }

        return view('flights.index', [
            'flights' => $query->latest()->orderByDesc('id')->paginate(5)->withQueryString(),
            'airports' => Airport::orderBy('city')->get(),
        ]);
    }

    public function create()
    {
        return $this->form(new Flight());
    }

    public function edit(Flight $flight)
    {
        return $this->form($flight);
    }

    private function form(Flight $flight)
    {
        return view('flights.form', [
            'flight' => $flight,
            'members' => CrewMember::orderBy('name')->get(),
            'airports' => Airport::orderBy('city')->get(),
        ]);
    }

    private function saveFlight(FlightRequest $request, Flight $flight): Flight
    {
        return DB::transaction(function () use ($request, $flight) {
            $flight->fill($request->safe()->except('crew'));
            $flight->save();
            $flight->crewMembers()->sync($request->validated('crew', []));

            return $flight;
        });
    }

    public function store(FlightRequest $request)
    {
        $flight = $this->saveFlight($request, new Flight());

        return to_route('flights.index')->with('status', "Рейс {$flight->number} добавлен.");
    }

    public function update(FlightRequest $request, Flight $flight)
    {
        $this->saveFlight($request, $flight);

        return to_route('flights.index')->with('status', "Рейс {$flight->number} изменён.");
    }

    public function destroy(Flight $flight)
    {
        $flight->delete();

        return to_route('flights.index')->with('status', "Рейс {$flight->number} удалён.");
    }
}
```

## app/Http/Requests/FlightRequest.php

```php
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
```

## app/Models/Airport.php

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Airport extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'city'];

    public function flights(): HasMany
    {
        return $this->hasMany(Flight::class);
    }
}
```

## app/Models/CrewMember.php

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CrewMember extends Model
{
    protected $fillable = ['name'];

    public function flights(): BelongsToMany
    {
        return $this->belongsToMany(Flight::class);
    }
}
```

## app/Models/Flight.php

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Flight extends Model
{
    use HasFactory;

    protected $fillable = [
        'airport_id', 'number', 'description', 'departure_at', 'seats', 'ticket_price', 'is_international',
    ];

    protected function casts(): array
    {
        return [
            'departure_at' => 'datetime',
            'ticket_price' => 'decimal:2',
            'is_international' => 'boolean',
        ];
    }

    public function airport(): BelongsTo
    {
        return $this->belongsTo(Airport::class);
    }

    public function crewMembers(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(CrewMember::class);
    }
}
```

## app/Models/User.php

```php
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{

    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
```

## database/factories/AirportFactory.php

```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AirportFactory extends Factory
{
    public function definition(): array
    {
        $cities = ['ALA' => 'Алматы', 'NQZ' => 'Астана', 'CIT' => 'Шымкент',
            'SCO' => 'Актау', 'GUW' => 'Атырау', 'KGF' => 'Караганда'];
        $code = fake()->unique()->randomElement(array_keys($cities));

        return ['code' => $code, 'city' => $cities[$code]];
    }
}
```

## database/factories/FlightFactory.php

```php
<?php

namespace Database\Factories;

use App\Models\Airport;
use Illuminate\Database\Eloquent\Factories\Factory;

class FlightFactory extends Factory
{
    public function definition(): array
    {
        return [
            'airport_id' => Airport::factory(),
            'number' => fake()->randomElement(['KC', 'FS', 'DV']).fake()->unique()->numberBetween(100, 9999),
            'departure_at' => now()->addMinutes(fake()->numberBetween(60, 43200))->startOfMinute(),
            'seats' => fake()->randomElement([108, 150, 180, 220]),
            'ticket_price' => fake()->randomFloat(2, 15000, 230000),
            'is_international' => fake()->boolean(40),
            'description' => fake()->optional()->randomElement(['Багаж до 23 кг', 'Только ручная кладь', 'Питание включено']),
        ];
    }
}
```

## database/factories/UserFactory.php

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
```

## database/migrations/2026_12_21_000001_create_airports_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airports', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique();
            $table->string('city', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airports');
    }
};
```

## database/migrations/2026_12_21_000002_create_flights_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airport_id')->constrained()->restrictOnDelete();
            $table->string('number', 10)->unique();
            $table->dateTime('departure_at');
            $table->integer('seats');
            $table->decimal('ticket_price', 10, 2);
            $table->boolean('is_international')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flights');
    }
};
```

## database/migrations/2026_12_21_000003_change_flights_table.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flights', function (Blueprint $table) {
            $table->text('description')->nullable()->after('number');
            $table->string('number', 154)->change();
        });
    }

    public function down(): void
    {
        Schema::table('flights', function (Blueprint $table) {
            $table->dropColumn('description');
            $table->string('number', 10)->change();
        });
    }
};
```

## database/migrations/2026_12_21_000004_create_crew_tables.php

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crew_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('crew_member_flight', function (Blueprint $table) {
            $table->foreignId('crew_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flight_id')->constrained()->cascadeOnDelete();
            $table->primary(['crew_member_id', 'flight_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_member_flight');
        Schema::dropIfExists('crew_members');
    }
};
```

## database/seeders/DatabaseSeeder.php

```php
<?php

namespace Database\Seeders;

use App\Models\Airport;
use App\Models\CrewMember;
use App\Models\Flight;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $airports = Airport::factory()->count(3)->create();
        $crew = collect(['Арман Ким', 'Мира Омарова', 'Илья Попов', 'Алия Асанова', 'Дана Ли', 'Павел Орлов'])
            ->map(fn ($name) => CrewMember::create(['name' => $name]));

        foreach ($airports as $airport) {
            $flights = Flight::factory()->for($airport)->count(10)->create();
            foreach ($flights as $flight) {
                $flight->crewMembers()->sync($crew->random(3)->pluck('id'));
            }
        }
    }
}
```

## resources/views/airports/index.blade.php

```php
@extends('layouts.app')
@section('title', 'Аэропорты')
@section('content')
<h1>Аэропорты</h1>
<div class="box">
<table>
    <thead><tr><th>Код</th><th>Город</th><th>Рейсов</th><th>Действия</th></tr></thead>
    <tbody>
    @forelse($airports as $airport)
        <tr>
            <td>{{ $airport->code }}</td>
            <td>{{ $airport->city }}</td>
            <td><a href="{{ route('flights.index', ['airport_id' => $airport->id]) }}">{{ $airport->flights_count }}</a></td>
            <td>
                <form method="post" action="{{ route('airports.destroy', $airport) }}" onsubmit="return confirm('Удалить аэропорт?')">
                    @csrf
                    @method('DELETE')
                    <button class="danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4">Нет аэропортов</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
```

## resources/views/flights/form.blade.php

```php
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
```

## resources/views/flights/index.blade.php

```php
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
```

## resources/views/layouts/app.blade.php

```php
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · temirbek</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header><nav><strong>✈ &nbsp; TEMIRBEK AIR</strong><a href="/flights">Рейсы</a><a href="/airports">Аэропорты</a></nav></header>
<main>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @yield('content')
</main>
<footer>Темирбек Ахат &nbsp; / &nbsp; П-24-68б &nbsp; / &nbsp; ЛПР 19 &nbsp; / &nbsp; {{ config('lab.code') }}</footer>
</body>
</html>
```

## routes/web.php

```php
<?php

use App\Http\Controllers\AirportController;
use App\Http\Controllers\FlightController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/flights');
Route::resource('flights', FlightController::class)->except('show');
Route::resource('airports', AirportController::class)->only(['index', 'destroy']);
```

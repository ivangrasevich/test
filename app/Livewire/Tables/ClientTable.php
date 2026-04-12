<?php

declare(strict_types=1);

namespace App\Livewire\Tables;

use App\Models\Client;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Columns\BooleanColumn;
use Rappasoft\LaravelLivewireTables\Views\Columns\ButtonGroupColumn;

class ClientTable extends BaseTable
{
    /** @var class-string<Client> */
    protected $model = Client::class;
    protected string $module = 'clients';

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')
                ->sortable()->searchable(),

            Column::make('Name', 'name')
                ->sortable()->searchable(),

            Column::make('Slug', 'slug')
                ->sortable()->searchable(),

            BooleanColumn::make('Active', 'is_active')
                ->sortable(),

            Column::make('Providers')
                ->label(fn (Client $row) => collect($row->providerConfigs)->pluck('provider')->implode(', ')),

            Column::make('Created', 'created_at')
                ->sortable()
                ->format(fn ($value) => $value?->format('Y-m-d')),

            ButtonGroupColumn::make('Actions')
                ->buttons($this->getActionButtons()),
        ];
    }

    public function builder(): Builder
    {
        return Client::query()->with('providerConfigs');
    }
}

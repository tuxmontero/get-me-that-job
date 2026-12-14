<?php

namespace App\Filament\Resources\Contacts;

use App\Filament\Resources\Contacts\Pages\CreateContact;
use App\Filament\Resources\Contacts\Pages\EditContact;
use App\Filament\Resources\Contacts\Pages\ListContacts;
use App\Models\Contact;
use App\Models\Target;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 29;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('contacts.fields.name'))->required(),
            TextInput::make('company')->label(__('contacts.fields.company')),
            TextInput::make('position')->label(__('contacts.fields.position')),
            Select::make('target_id')
                ->label(__('contacts.fields.target'))
                ->options(fn (): array => Target::query()->where('user_id', auth()->id())->get()->mapWithKeys(fn (Target $target): array => [$target->id => $target->company_name.' · '.$target->role_title])->all())
                ->searchable(),
            TextInput::make('relationship')->label(__('contacts.fields.relationship')),
            TextInput::make('channel')->label(__('contacts.fields.channel')),
            DatePicker::make('last_interaction_on')->label(__('contacts.fields.last_interaction_on')),
            TextInput::make('next_action')->label(__('contacts.fields.next_action')),
            DatePicker::make('next_action_on')->label(__('contacts.fields.next_action_on')),
            Textarea::make('notes')->label(__('contacts.fields.notes'))->rows(4)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('contacts.fields.name'))->searchable()->sortable(),
            TextColumn::make('company')->label(__('contacts.fields.company'))->searchable(),
            TextColumn::make('position')->label(__('contacts.fields.position'))->toggleable(),
            TextColumn::make('target.company_name')->label(__('contacts.fields.target'))->toggleable(),
            TextColumn::make('relationship')->label(__('contacts.fields.relationship'))->badge(),
            TextColumn::make('next_action_on')->label(__('contacts.fields.next_action_on'))->date()->sortable(),
            TextColumn::make('next_action')->label(__('contacts.fields.next_action'))->limit(40),
        ])->defaultSort('next_action_on');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id())->with('target');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContacts::route('/'),
            'create' => CreateContact::route('/create'),
            'edit' => EditContact::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('contacts.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('contacts.model.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('contacts.model.plural');
    }
}

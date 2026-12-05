<?php

namespace App\Filament\Resources\Listings\Schemas;

use App\Enums\ListingStatus;
use App\Enums\PropertyType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ListingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                Select::make('property_type')
                    ->options(PropertyType::class)
                    ->required(),
                Select::make('status')
                    ->options(ListingStatus::class)
                    ->default('draft')
                    ->required(),
                TextInput::make('rent_amount')
                    ->required()
                    ->numeric(),
                TextInput::make('deposit_amount')
                    ->numeric(),
                TextInput::make('currency')
                    ->required()
                    ->default('ZMW'),
                TextInput::make('bedrooms')
                    ->required()
                    ->numeric(),
                TextInput::make('bathrooms')
                    ->required()
                    ->numeric()
                    ->default(1),
                Toggle::make('is_furnished')
                    ->required(),
                Toggle::make('utilities_included')
                    ->required(),
                TextInput::make('gender_preference'),
                TextInput::make('campus_note'),
                TextInput::make('city')
                    ->required(),
                TextInput::make('neighbourhood')
                    ->required(),
                TextInput::make('address_line'),
                TextInput::make('latitude')
                    ->numeric(),
                TextInput::make('longitude')
                    ->numeric(),
                DatePicker::make('available_from'),
                DateTimePicker::make('published_at'),
                TextInput::make('views_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('verified_until'),
            ]);
    }
}

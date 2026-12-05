<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('listing_id')
                    ->numeric(),
                Select::make('verification_request_id')
                    ->relationship('verificationRequest', 'id'),
                TextInput::make('provider')
                    ->required(),
                TextInput::make('provider_reference')
                    ->required(),
                TextInput::make('receipt_number')
                    ->required(),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                TextInput::make('currency')
                    ->required()
                    ->default('ZMW'),
                TextInput::make('purpose')
                    ->required(),
                Select::make('status')
                    ->options(PaymentStatus::class)
                    ->default('pending')
                    ->required(),
                DateTimePicker::make('paid_at'),
                DateTimePicker::make('refunded_at'),
                Textarea::make('metadata')
                    ->columnSpanFull(),
            ]);
    }
}

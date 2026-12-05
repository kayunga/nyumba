<?php

namespace App\Filament\Resources\Reports\Schemas;

use App\Enums\ReportStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('listing_id')
                    ->relationship('listing', 'title')
                    ->required(),
                Select::make('reporter_id')
                    ->relationship('reporter', 'name'),
                TextInput::make('reason')
                    ->required(),
                Textarea::make('details')
                    ->columnSpanFull(),
                TextInput::make('contact_email')
                    ->email(),
                Select::make('status')
                    ->options(ReportStatus::class)
                    ->default('open')
                    ->required(),
                Textarea::make('moderation_note')
                    ->columnSpanFull(),
                DateTimePicker::make('resolved_at'),
            ]);
    }
}

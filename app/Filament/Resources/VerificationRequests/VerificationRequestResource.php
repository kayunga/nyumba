<?php

namespace App\Filament\Resources\VerificationRequests;

use App\Filament\Resources\VerificationRequests\Pages\EditVerificationRequest;
use App\Filament\Resources\VerificationRequests\Pages\ListVerificationRequests;
use App\Filament\Resources\VerificationRequests\Schemas\VerificationRequestForm;
use App\Filament\Resources\VerificationRequests\Tables\VerificationRequestsTable;
use App\Models\VerificationRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class VerificationRequestResource extends Resource
{
    protected static ?string $navigationLabel = 'Verification queue';

    protected static ?string $modelLabel = 'verification request';

    protected static ?string $pluralModelLabel = 'verification queue';

    protected static ?int $navigationSort = 1;

    protected static ?string $model = VerificationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return VerificationRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VerificationRequestsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canCreate(): bool
    {
        return false; // landlords start requests; staff only review them
    }

    public static function getPages(): array
    {
        return [
            'index' => ListVerificationRequests::route('/'),
            'edit' => EditVerificationRequest::route('/{record}/edit'),
        ];
    }
}

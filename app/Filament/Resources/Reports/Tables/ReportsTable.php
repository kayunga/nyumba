<?php

namespace App\Filament\Resources\Reports\Tables;

use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('listing.title')
                    ->searchable(),
                TextColumn::make('reporter.name')
                    ->searchable(),
                TextColumn::make('reason')
                    ->searchable(),
                TextColumn::make('contact_email')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('resolved_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(), Action::make('resolve')->color('success')->icon('heroicon-o-check')->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->forceFill(['status' => 'resolved', 'resolved_at' => now()])->save();
                        AuditLogger::log('report.resolved', $record);
                    }),
                Action::make('dismiss')->color('gray')->icon('heroicon-o-x-mark')->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->forceFill(['status' => 'dismissed', 'resolved_at' => now()])->save();
                        AuditLogger::log('report.dismissed', $record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

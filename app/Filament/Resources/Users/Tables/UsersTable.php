<?php

namespace App\Filament\Resources\Users\Tables;

use App\Services\AuditLogger;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('email_verified_at')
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
                TextColumn::make('two_factor_confirmed_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('role')
                    ->badge()
                    ->searchable(),
                TextColumn::make('is_verifier')
                    ->label('Verification staff')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Yes' : 'No'),
                TextColumn::make('phone')
                    ->searchable(),
                TextColumn::make('phone_verified_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('avatar')
                    ->searchable(),
                TextColumn::make('consented_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('suspended_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(), Action::make('toggle_suspend')->label(fn ($record) => $record->isSuspended() ? 'Reinstate' : 'Suspend')
                    ->icon(fn ($record) => $record->isSuspended() ? 'heroicon-o-check' : 'heroicon-o-no-symbol')
                    ->color(fn ($record) => $record->isSuspended() ? 'success' : 'danger')
                    ->requiresConfirmation()
                    ->action(function ($record): void {
                        $record->forceFill(['suspended_at' => $record->isSuspended() ? null : now()])->save();
                        AuditLogger::log($record->isSuspended() ? 'user.suspended' : 'user.reinstated', $record);
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}

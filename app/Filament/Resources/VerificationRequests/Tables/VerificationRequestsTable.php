<?php

namespace App\Filament\Resources\VerificationRequests\Tables;

use App\Enums\VerificationStatus;
use App\Enums\Role;
use App\Models\User;
use App\Services\Verification\VerificationWorkflow;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VerificationRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('listing.title')->label('Listing')->searchable()->wrap(),
                TextColumn::make('landlord.name')->label('Landlord')->searchable(),
                TextColumn::make('status')->badge()->sortable()
                    ->formatStateUsing(fn (VerificationStatus $state) => $state->label()),
                TextColumn::make('verifier.name')->label('Verifier')->placeholder('—'),
                TextColumn::make('listing.city')->label('City'),
                TextColumn::make('created_at')->label('Requested')->dateTime()->sortable(),
                TextColumn::make('verified_until')->label('Verified until')->date()->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(collect(VerificationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()),
            ])
            ->recordActions([
                Action::make('assign')
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn ($record) => in_array($record->status, [VerificationStatus::Paid, VerificationStatus::Assigned, VerificationStatus::InReview], true))
                    ->schema([
                        Select::make('verifier_id')->label('Verifier')->required()
                            ->options(fn () => User::query()
                                ->where(fn ($query) => $query->where('is_verifier', true)
                                    ->orWhere('role', Role::Admin->value))
                                ->pluck('name', 'id')),
                    ])
                    ->action(function ($record, array $data, VerificationWorkflow $workflow): void {
                        $workflow->assign($record, User::query()->whereKey($data['verifier_id'])->firstOrFail(), auth()->user());
                        Notification::make()->title('Assigned')->success()->send();
                    }),
                Action::make('approve')
                    ->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn ($record) => in_array($record->status, [VerificationStatus::Paid, VerificationStatus::Assigned, VerificationStatus::InReview], true))
                    ->schema([
                        CheckboxList::make('checklist')->options(VerificationWorkflow::CHECKLIST_ITEMS)->required()->columns(1),
                        Textarea::make('notes')->label('Verifier notes'),
                    ])
                    ->action(function ($record, array $data, VerificationWorkflow $workflow): void {
                        $checked = $data['checklist'] ?? [];
                        $checklist = collect(array_keys(VerificationWorkflow::CHECKLIST_ITEMS))
                            ->mapWithKeys(fn ($key) => [$key => in_array($key, $checked, true)])->all();

                        try {
                            $workflow->approve($record, auth()->user(), $checklist, $data['notes'] ?? null);
                            Notification::make()->title('Approved')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Could not approve')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('reject')
                    ->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn ($record) => in_array($record->status, [VerificationStatus::Paid, VerificationStatus::Assigned, VerificationStatus::InReview], true))
                    ->schema([Textarea::make('rejection_reason')->required()->label('Reason')])
                    ->action(function ($record, array $data, VerificationWorkflow $workflow): void {
                        try {
                            $workflow->reject($record, auth()->user(), $data['rejection_reason']);
                            Notification::make()->title('Rejected')->success()->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title('Could not reject')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->toolbarActions([BulkActionGroup::make([])]);
    }
}

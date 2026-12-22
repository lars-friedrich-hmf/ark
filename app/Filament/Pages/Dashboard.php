<?php

namespace App\Filament\Pages;

use App\Updates\LatestRelease;
use App\Updates\UpdateCheckFailed;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Carbon;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkVersion')
                ->label(__('ark.version.check'))
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading(__('ark.version.check'))
                ->modalDescription(__('ark.version.check_hint'))
                ->modalSubmitActionLabel(__('ark.version.check_confirm'))
                ->action(function (LatestRelease $release): void {
                    try {
                        $latest = $release->fetch();
                    } catch (UpdateCheckFailed) {
                        Notification::make()->danger()
                            ->title(__('ark.version.check_failed'))
                            ->body(__('ark.version.check_failed_hint'))->send();

                        return;
                    }

                    $name = $latest['version'].($latest['build_date'] !== '' ? ' ('.Carbon::parse($latest['build_date'])->format('d.m.Y').')' : '');

                    if (config('ark.version') === '') {
                        Notification::make()->info()->title(__('ark.version.published', ['version' => $name]))->send();
                    } elseif (LatestRelease::isNewer($latest)) {
                        Notification::make()->warning()->persistent()
                            ->title(__('ark.version.newer', ['version' => $name]))
                            ->body(__('ark.version.newer_hint'))->send();
                    } else {
                        Notification::make()->success()->title(__('ark.version.current'))->send();
                    }
                }),
        ];
    }
}

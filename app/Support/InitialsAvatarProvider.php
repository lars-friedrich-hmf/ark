<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Draws the avatar locally. Filament's default would request an image from an external service.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $initial = e(Str::upper(Str::substr(Filament::getNameForDefaultAvatar($record), 0, 1)));

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" fill="#16604D"/>'
            .'<text x="32" y="42" font-family="system-ui,sans-serif" font-size="30" fill="#fff" text-anchor="middle">'.$initial.'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}

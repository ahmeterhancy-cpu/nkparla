<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard;

class Pano extends Dashboard
{
    protected static ?string $title = 'Pano';

    protected static ?string $navigationLabel = 'Pano';

    public function getColumns(): int|array
    {
        return 2;
    }
}

<?php

use App\Http\Responses\PanelPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('posventa')->name('posventa.')
    ->middleware(['web', 'auth', 'verified', 'role:admin,web'])
    ->group(function (): void {
        Route::get('/', function (Request $request) {
            return PanelPage::render($request, 'posventa::index', 'posventa::content');
        })->name('index');

        Route::get('/ordenes-de-servicio', function (Request $request) {
            return PanelPage::render($request, 'posventa::ordenes.index', 'posventa::ordenes.content');
        })->name('ordenes.index');
    });

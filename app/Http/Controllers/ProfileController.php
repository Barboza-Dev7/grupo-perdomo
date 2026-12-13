<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Responses\PanelPage;
use App\Support\GestionCuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Redirect;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return PanelPage::render($request, 'profile.edit', 'profile.content', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, GestionCuenta $cuentas): RedirectResponse
    {
        $cuentas->actualizar($request->user(), $request->validated());

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
}

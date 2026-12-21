<?php

namespace App\Http\Controllers;

use App\Services\RoleSession;

class AboutController extends Controller
{
    public function __invoke()
    {
        $profile = RoleSession::current();

        return view('about', ['dashboard' => $profile ? route($profile->getTable().'.dashboard') : null]);
    }
}

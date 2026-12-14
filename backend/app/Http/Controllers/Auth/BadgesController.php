<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auth\ShowBadgesResource;

class BadgesController extends Controller
{
    public function __invoke(): ShowBadgesResource
    {
        return new ShowBadgesResource(null);
    }
}

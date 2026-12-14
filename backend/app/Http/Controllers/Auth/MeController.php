<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auth\ShowMeResource;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __invoke(Request $request): ShowMeResource
    {
        return new ShowMeResource($request->user());
    }
}

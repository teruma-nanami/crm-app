<?php

namespace App\Http\Controllers\CompanySetting;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanySetting\UpdateCompanySettingRequest;
use App\Http\Resources\CompanySetting\ShowCompanySettingResource;
use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\UseCases\CompanySetting\UpdateCompanySettingAction;

class CompanySettingController extends Controller
{
    public function show(CompanySettingRepositoryInterface $settings): ShowCompanySettingResource
    {
        return new ShowCompanySettingResource($settings->current());
    }

    public function update(UpdateCompanySettingRequest $request, UpdateCompanySettingAction $action): ShowCompanySettingResource
    {
        return new ShowCompanySettingResource($action($request->lockVersion(), $request->attributesToSave()));
    }
}

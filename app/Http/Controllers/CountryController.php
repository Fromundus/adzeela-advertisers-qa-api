<?php

namespace App\Http\Controllers;

use App\Services\CountryService;

class CountryController extends Controller
{
    protected $countryService; 

    public function __construct(CountryService $countryService)
    {
        $this->countryService = $countryService;
    }

    public function getAllCountries()
    {
        return $this->countryService->getAllCountries();
    }

    public function getStatesByCountry($countryId)
    {
        return $this->countryService->getStatesByCountry($countryId);
    }

    public function getCitiesByState($stateId)
    {
        return $this->countryService->getCitiesByState($stateId);
    }
}
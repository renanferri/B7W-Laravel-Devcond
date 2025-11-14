<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->loggedUser = auth()->user();
    }

    public function getLoggedUser()
    {
        $array = ['error' => ''];

        $array['user'] = $this->loggedUser;

        $properties = Unit::select(['id', 'name'])
            ->where('id_owner', $this->loggedUser->id)
        ->get();

        $array['user']['properties'] = $properties;

        return $array;
    }
}

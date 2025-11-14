<?php

namespace App\Http\Controllers;

use App\Models\Billet;
use App\Models\Unit;
use Illuminate\Http\Request;

class BilletController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->loggedUser = auth()->user();
    }

    public function getAll(Request $request)
    {
        $array = ['error' => '', 'list' => ''];

        $property = $request->input('property'); 

        if (!$property) {
            $array['error'] = 'A propriedade é necessária!';
            return $array;
        }

        $unit = Unit::where('id', $property)->where('id_owner', $this->loggedUser->id)->count();

        if (!$unit) {
            $array['error'] = 'Esta unidade não é sua!';
            return $array;
        }

        $billets = Billet::where('id_unit', $property)->get();

        foreach ($billets as $billetKey => $billetValue) {
            $docs[$billetKey]['fileurl'] = asset('storage/' . $billetValue['fileurl']);
        }

        $array['list'] = $billets;

        return $array;
    }
}

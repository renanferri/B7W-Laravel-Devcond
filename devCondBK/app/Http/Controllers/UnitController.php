<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\UnitPeople;
use App\Models\UnitPet;
use App\Models\UnitVehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UnitController extends Controller
{
    public function getInfo($id)
    {
        $array = ['error' => ''];

        $unit = Unit::find($id);

        if (!$unit) {
            $array['error'] = 'Propriedade inexistente';
            return $array;    
        }

        $peoples = UnitPeople::where('id_unit', $id)->get();
        $vehicles = UnitVehicle::where('id_unit', $id)->get();
        $pets = UnitPet::where('id_unit', $id)->get();

        foreach ($peoples as $pKey => $pValue) {
            $peoples[$pKey]['birthdate'] = date('d/m/Y', strtotime($pValue['birthdate']));
        }

        $array['peoples'] = $peoples;
        $array['vehicles'] = $vehicles;
        $array['pets'] = $pets;

        return $array;
    }

    public function addPerson($id, Request $request)
    {
        $array = ['error' => ''];

        $unit = Unit::find($id);

        if (!$unit) {
            $array['error'] = 'Propriedade inexistente';
            return $array;    
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'birthdate' => 'required|date'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $name = $request->input('name');
        $birthdate = $request->input('birthdate');

        $newPearson = new UnitPeople();
        $newPearson->id_unit = $id;
        $newPearson->name = $name;
        $newPearson->birthdate = $birthdate;
        $newPearson->save();

        return $array;
    }

    public function addVehicle($id, Request $request)
    {
        $array = ['error' => ''];

        $unit = Unit::find($id);

        if (!$unit) {
            $array['error'] = 'Propriedade inexistente';
            return $array;    
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'color' => 'required',
            'plate' => 'required'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $title = $request->input('title');
        $color = $request->input('color');
        $plate = $request->input('plate');

        $newVehicle = new UnitVehicle();
        $newVehicle->id_unit = $id;
        $newVehicle->title = $title;
        $newVehicle->color = $color;
        $newVehicle->plate = $plate;
        $newVehicle->save();

        return $array;
    }

    public function addPet($id, Request $request)
    {
        $array = ['error' => ''];

        $unit = Unit::find($id);

        if (!$unit) {
            $array['error'] = 'Propriedade inexistente';
            return $array;    
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'race' => 'required'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $name = $request->input('name');
        $race = $request->input('race');
      
        $newPet = new UnitPet();
        $newPet->id_unit = $id;
        $newPet->name = $name;
        $newPet->race = $race;
        $newPet->save();

        return $array;
    }

    public function removePerson($id, Request $request)
    {
        $array = ['error' => ''];

        $idItem = $request->input('id');

        if (!$idItem || !$id) {
            $array['error'] = 'ID inexistente!';
            return $array;
        }

        UnitPeople::where('id', $idItem)
            ->where('id_unit', $id)
            ->delete();

        return $array;
    }

    public function removeVehicle($id, Request $request)
    {
        $array = ['error' => ''];

        $idItem = $request->input('id');

        if (!$idItem || !$id) {
            $array['error'] = 'ID inexistente!';
            return $array;
        }

        UnitVehicle::where('id', $idItem)
            ->where('id_unit', $id)
            ->delete();

        return $array;
    }

    public function removePet($id, Request $request)
    {
        $array = ['error' => ''];

        $idItem = $request->input('id');

        if (!$idItem || !$id) {
            $array['error'] = 'ID inexistente!';
            return $array;
        }

        UnitPet::where('id', $idItem)
            ->where('id_unit', $id)
            ->delete();

        return $array;
    }
}
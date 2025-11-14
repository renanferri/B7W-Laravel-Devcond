<?php

namespace App\Http\Controllers;

use App\Models\FoundAndLost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;

class FoundAndLostController extends Controller
{
    public function getAll()
    {
        $array = ['error' => ''];

        $lost = FoundAndLost::where('status', 'LOST')
            ->orderBy('datecreated', 'DESC')
            ->orderBy('id', 'DESC')
            ->get();

        foreach ($lost as $lostKey => $lostValue) {
            $lost[$lostKey]['datecreated'] = date('d/m/Y', strtotime($lostValue['datecreated']));
            $lost[$lostKey]['photo'] = asset('storage/' . $lostValue['photo']);
        }

        $recovered = FoundAndLost::where('status', 'RECOVERED')
            ->orderBy('datecreated', 'DESC')
            ->orderBy('id', 'DESC')
            ->get();

        foreach ($recovered as $recKey => $recValue) {
            $recovered[$recKey]['datecreated'] = date('d/m/Y', strtotime($recValue['datecreated']));
            $recovered[$recKey]['photo'] = asset('storage/' . $recValue['photo']);
        }
            
        $array['lost'] = $lost;
        $array['found'] = $recovered;

        return $array;
    }

    public function insert(Request $request)
    {
        $array = ['error' => ''];

        $validator = Validator::make($request->all(), [
            'description' => 'required',
            'where' => 'required',
            'photo' => 'required|file|mimes:jpg,png'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $description = $request->input('description');
        $where = $request->input('where');        
        $file = $request->file('photo')->store('public');
        $photo = explode('public/', $file)[1];
        
        $newLost = new FoundAndLost();
        $newLost->status = 'LOST';
        $newLost->photo = $photo;
        $newLost->description = $description;
        $newLost->where = $where;
        $newLost->datecreated = date('Y-m-d');
        $newLost->save();

        return $array;
    }

    public function update($id, Request $request)
    {
        $array = ['error' => ''];

        $status = $request->input('status');
        
        if ($status && in_array($status, ['LOST', 'RECOVERED'])) {
            
            $item = FoundAndLost::find($id);
            
            if ($item) {
                $item->status = $status;   
                $item->save();
            } else {
                $array['error'] = 'Produto inexistente';
            }
        } else {
            $array['error'] = 'Status não existe';
        }

        return $array;
    }
}

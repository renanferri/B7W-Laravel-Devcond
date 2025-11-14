<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\Warning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class WarningController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->loggedUser = auth()->user();
    }

    public function getMyWarnings(Request $request)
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

        $warnings = Warning::where('id_unit', $property)
            ->orderBy('datecreated', 'DESC')
            ->orderBy('id', 'DESC')
            ->get();

        foreach ($warnings as $warningKey => $warningValue) {
            $warnings[$warningKey]['datecreated'] = date('d/m/Y', strtotime($warningValue['datecreated']));
            
            $photoList = [];
            
            $photos = explode(',', $warningValue['photos']);
            foreach ($photos as $photo) {
                if (!empty($photo)) {
                    $photoList[] = asset('storage/' . $photo);                    
                }   
            }

            $warnings[$warningKey]['photos'] = $photoList;
        }

        $array['list'] = $warnings;

        return $array;
    }

    public function addWarningFile(Request $request)
    {
        $array = ['error' => ''];

        $validator = Validator::make($request->all(), [
            'photo' => 'required|file|mimes:jpg,png'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $file = $request->file('photo')->store('public');

        $array['photo'] = asset(Storage::url($file));

        return $array;
    }

    public function setWarning(Request $request)
    {
        $array = ['error' => ''];

        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'property' => 'required'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $title = $request->input('title');
        $property = $request->input('property');
        $list = $request->input('list');

        $newWarn = new Warning();
        $newWarn->id_unit = $property;
        $newWarn->title = $title;
        $newWarn->status = 'IN_REVIEW';
        $newWarn->datecreated = date('Y-m-d');

        $newWarn->photos = '';
        if ($list && is_array($list)) {
            $photos = [];

            foreach ($list as $listItem) {
                $url = explode('/', $listItem);
                $photos[] = end($url);
            }

            $newWarn->photos = implode(',', $photos);
        }

        $newWarn->save();

        return $array;
    }
}

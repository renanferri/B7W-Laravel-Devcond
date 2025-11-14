<?php

namespace App\Http\Controllers;

use App\Models\Wall;
use App\Models\WallLike;
use Illuminate\Http\Request;

class WallController extends Controller
{
    private $loggedUser;

    public function __construct()
    {
        $this->loggedUser = auth()->user();
    }

    public function getAll()
    {
        $array = ['error' => '', 'list' => []];

        $walls = Wall::all();

        foreach ($walls as $wallKey => $wallValue) {
            $walls[$wallKey]['likes'] = WallLike::where('id_wall', $wallValue['id'])->count();
            $walls[$wallKey]['liked'] = false;

            $meLike = WallLike::where('id_wall', $wallValue['id'])
                ->where('id_user', $this->loggedUser->id)
                ->count();

            $walls[$wallKey]['liked'] = ($meLike > 0) ? true : false;
        }

        $array['list'] = $walls;

        return $array;
    }

    public function like($id)
    {
        $array = ['error' => ''];

        $meLike = WallLike::where('id_wall', $id)
            ->where('id_user', $this->loggedUser->id)
            ->count();

        if ($meLike > 0) {
            // remover o like
            WallLike::where('id_wall', $id)
                ->where('id_user', $this->loggedUser->id)
                ->delete();

            $array['liked'] = false;
        } else {
            // adicionar o like
            $newLike = new WallLike();
            $newLike->id_wall = $id;
            $newLike->id_user = $this->loggedUser->id;
            $newLike->save();

            $array['liked'] = true;
        }

        $array['likes'] = WallLike::where('id_wall', $id)->count();

        return $array;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    
    public function unauthorized()
    {
        return response()->json([
            'error' => 'Não autorizado'
        ]);
    }

    public function register(Request $request)
    {
        $array = ['error' => ''];

        $validator = Validator::make($request->all(), [
            'name' => 'required|min:2',
            'email' => 'required|email|unique:users,email',
            'cpf' => 'required|digits:11|unique:users,cpf',
            'password' => 'required|min:4',
            'password_confirm' => 'required|min:4|same:password'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $name = $request->input('name');        
        $email = $request->input('email');
        $cpf = $request->input('cpf');
        $password = $request->input('password');
        
        $newUser = new User();
        $newUser->name = $name; 
        $newUser->email = $email;
        $newUser->cpf = $cpf;
        $newUser->password = password_hash($password, PASSWORD_DEFAULT);
        $newUser->save();

        $token = auth()->attempt([
            'cpf' => $cpf,
            'password' => $password
        ]);   
        
        if (!$token) {
            $array['error'] = 'Ocorreu um erro!';
            return $array;
        }

        return $this->_credResponse($array, $token);
    }

    public function editRegister($id, Request $request)
    {
        $array = $this->validateToken();

        if ($id !== strval($array['user']->id)) {
            $array['error'] = 'Favor editar apenas usuário logado!';
            $array['user'] = null;
            return $array;
        }

        $validator = Validator::make($request->all(), [
            'name' => 'min:2',
            'email' => ['email', Rule::unique('users')->ignore($id)],
            'cpf' => ['digits:11', Rule::unique('users')->ignore($id)],
            'password' => 'min:4',
            'password_confirm' => 'min:4|same:password'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            $array['user'] = null;
            return $array;
        }

        $name = $request->input('name');        
        $email = $request->input('email');
        $cpf = $request->input('cpf');
        $password = $request->input('password');

        $newUser = User::find($id);
        
        if ($name) $newUser->name = $name; 
        if ($email) $newUser->email = $email;
        if ($cpf) $newUser->cpf = $cpf;                
        if ($password) $newUser->password = password_hash($password, PASSWORD_DEFAULT);

        $newUser->save();

        return $this->_credResponse($array, null, $newUser);
    }

    public function login(Request $request)
    {
        $array = ['error' => ''];

        $validator = Validator::make($request->all(), [
            'cpf' => 'required|digits:11',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            $array['error'] = $validator->errors()->first();
            return $array;
        }

        $cpf = $request->input('cpf');
        $password = $request->input('password');

        $token = auth()->attempt([
            'cpf' => $cpf,
            'password' => $password
        ]);

        if (!$token) {
            $array['error'] = 'CPF e/ou Senha estão errados!';
            return $array;
        }

        return $this->_credResponse($array, $token);
    }

    public function validateToken()
    {
        $array = ['error' => ''];

        return $this->_credResponse($array);
    }

    private function _credResponse($array, $token = null, $userEdit = null)
    {
        if (!is_null($token)) 
            $array['token'] = $token;

        $user = is_null($userEdit) ? auth()->user() : $userEdit;

        $array['user'] = $user;

        $properties = Unit::select(['id', 'name'])
            ->where('id_owner', $user['id'])
        ->get();

        $array['user']['properties'] = $properties;

        return $array;
    }

    public function logout()
    {
        $array = ['error' => ''];

        auth()->logout();

        return $array;
    }
}

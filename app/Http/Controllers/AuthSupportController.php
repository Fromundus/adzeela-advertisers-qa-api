<?php

namespace App\Http\Controllers;

use ErrorException;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthSupportController extends Controller
{
    public function __construct()
    {
    }

    public function login(Request $request){
        try {
            $credentials = $request->only('username', 'password');
            
            if (!Auth::guard('support')->attempt($credentials)) {
                throw new ErrorException("Invalid credentials.");
            }
            
            $user = Auth::guard('support')->user();

            // Create a token
            $token = $user->createToken('support-token')->plainTextToken;

            $response = [
                'name'  => $user->name,
                'email' => $user->email,
                'token' => $token,
                'is_authenticated' => true,
                'status' => true,
                'roles' => $user->getRoleNames(),
                'message' => 'Successfully logged in'
            ];

            return response()->json($response)->withCookie(cookie('authToken', $token, 60));
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 401);
        }
    }
}

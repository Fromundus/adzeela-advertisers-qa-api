<?php

namespace App\Services;

use App\Http\Resources\UserResource;
use App\Models\User;
use Exception;

class UserService
{

    public function getCurrentUser(){
        
        try {
            $user_id = auth()->user()->id;
            $user = User::with('subscriptions')->where('id', $user_id)->first();
    
            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }
    
            return new UserResource($user);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }

    }

    //get all the created user ids of the admin
    public function getUserIdsByCreatedBy($adminId){
        $userIds = User::where('created_by', $adminId)->pluck('id')->toArray();

        return $userIds;

    }

    public function show($id)
    {
        try {
            $user = User::with('subscriptions')->where('id', $id)->first();


            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }

            return new UserResource($user);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }


    public function permissions($email)
    {
        $user = User::where('email', $email)->first();
        $features = $user->subscriptionPlan->features;
        $decode_features = json_decode($features, true);

        return response()->json($decode_features);
    }
}
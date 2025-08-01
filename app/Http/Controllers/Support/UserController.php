<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaginationRequest;
use App\Http\Resources\PlaylistResource;
use App\Http\Resources\SubscriptionResource;
use App\Http\Resources\TvScreenResource;
use App\Http\Resources\UserResource;
use App\Mail\UserReactivateEmail;
use App\Mail\UserSuspendedEmail;
use App\Models\Playlist;
use App\Models\TvScreen;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    public function index(PaginationRequest $request)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'created_at');
        $sortDir = $request->input('sortDir', 'desc');

        // Fetch all users
        $users = User::with('user_types')
            ->when($search && $filter, function ($query) use ($search, $filter) {
                if ($filter === 'name') {
                    return $query->where('name', 'like', "%{$search}%");
                } elseif ($filter === 'email') {
                    return $query->where('email', 'like', "%{$search}%");
                }
            })
            ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                return $query->orderBy($sortBy, $sortDir);
            })
            ->paginate($perPage, ['*'], 'page', $page);

        return UserResource::collection($users);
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
    
    public function subscriptions($userid)
    {
        try {
            $user = User::find($userid);
            $subscriptions = $user->subscriptions()->paginate();

            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }

            return SubscriptionResource::collection($subscriptions);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }

            $user->delete();

            return response()->json([
                'message' => 'User deleted successfully',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function suspend(Request $request, $id)
    {
        $request->validate([
            'suspended' => 'required|boolean',
        ]);

        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        if ($user->suspended_at) {
            Mail::to($user->email)->send(new UserSuspendedEmail($user->name));
        } else {
            Mail::to($user->email)->send(new UserReactivateEmail($user->name));
        }

        if ($request->input('suspended')) {
            $user->suspended_at = Carbon::now();
        } else {
            $user->suspended_at = null;
        }
        
        $user->save();

        return response()->json([
            'message' => 'User suspended status updated successfully',
            'suspended_at' => $user->suspended_at,
        ]);

    }

    public function playlists(PaginationRequest $request, $userid)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'id');
        $sortDir = $request->input('sortDir', 'asc');

        try {
            $data = Playlist::whereNotNull('created_by')
                ->where('created_by', $userid)
                ->when($search && $filter, function ($query) use ($search, $filter) {
                    if ($filter === 'name') {
                        return $query->where('name', 'like', "%{$search}%");
                    } elseif ($filter === 'email') {
                        return $query->where('email', 'like', "%{$search}%");
                    }
                })
                ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                    return $query->orderBy($sortBy, $sortDir);
                })
                ->orderBy('updated_at', 'desc')
                ->paginate($perPage, ['*'], 'page', $page);

            return PlaylistResource::collection($data);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function tvscreens(PaginationRequest $request, $userid)
    {
        $page = $request->input('page', 1);
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'name');
        $search = $request->input('search', null);
        $sortBy = $request->input('sortBy', 'id');
        $sortDir = $request->input('sortDir', 'asc');
        
        try {
            $data = TvScreen::with('playlist')
                ->where('created_by', $userid)
                ->when($search && $filter, function ($query) use ($search, $filter) {
                    if ($filter === 'name') {
                        return $query->where('name', 'like', "%{$search}%");
                    } elseif ($filter === 'address') {
                        return $query->where('address', 'like', "%{$search}%");
                    }
                })
                ->when($sortBy, function ($query) use ($sortBy, $sortDir) {
                    return $query->orderBy($sortBy, $sortDir);
                })
                ->paginate($perPage, ['*'], 'page', $page);
    
            return TvScreenResource::collection($data);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
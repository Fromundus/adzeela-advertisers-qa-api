<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Mail\SendUserInvite;
use App\Models\LoginRecord;
use App\Models\ScheduleSlots;
use App\Models\TvScreen;
use App\Models\User;
use App\Models\InviteUserLogs;
use App\Models\UserType;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{

    public function index(Request $request)
    {

        $userId = Auth::id();

        $search = $request->search;
        $filter = $request->filter;

        // $users = User::where('user_type_id', '!=', 1)
        // ->orWhereNull('user_type_id')

        $users = User::where('created_by', $userId)
            ->when($search, function ($query, $search) {
                return $query->where('name', 'like', '%' . $search . '%'); // Return the query
            })
            // ->when($filter, function ($query, $filter) {
            //     return $query->orderBy($filter, 'asc'); // Return the query
            // })
            ->get();


        $userResource = UserResource::collection($users);

        return response()->json($userResource);
    }

    public function sendInvite(Request $request) {
        $user = User::find(Auth::id());

        $user_type = UserType::find($user->user_type_id);


        if(!$user->invite_code) {
            return response()->json(['message' => 'This user has no invitation code'], 404);
        }


        if($user_type->user_type === 'Promoter' ) {
            $permission = $this->permissions($user->email); 
    
            $count_user_invites = User::where('created_by', $user->id)
                                                ->count();
            if ($permission->original["additional_users"] <= $count_user_invites) {
                return response()->json([
                        'message' => 'Your subscription plan allows only '. $permission->original["additional_users"] .' users',
                ], 403);
            }
        }


        try {
            Mail::to($request->email)->send(new SendUserInvite($request->email, $user->invite_code));
            $this->logInvites($user->id, $request->email, "Sent");
            return response()->json(['message' => 'Temporary password was sent to your email'], 200);
        } catch (\Throwable $th) {
            $this->logInvites($user->id, $request->email, "Failed");
            Log::error("Email was not sent", ['error' => $th->getMessage()]);
            return response()->json(['message' => $th->getMessage()], 500);

        }

    }

    private function logInvites($senderId, $recipient, $status){

        $invite_logs = new InviteUserLogs();
        $invite_logs->sent_by = $senderId;
        $invite_logs->recipient = $recipient; 
        $invite_logs->email_status = $status;
        $invite_logs->save();

        return response()->json(['message' => 'Login record created']);
    }

    public function getUserLogInvites(){
        
        $userId = Auth::id();

        $invite_logs = InviteUserLogs::where('sent_by', $userId)->get();

        return response()->json($invite_logs);

    }

    public function permissions($email)
    {
        $user = User::where('email', $email)->first();
        $features = $user->subscriptionPlan->features;
        $decode_features = json_decode($features, true);

        // $count_tv_screen = TvScreen::where('created_by', $user->id)->count();

        // $count_users = User::where('created_by', $user->id)->count();

        // $count_ads = ScheduleSlots::where('created_by', $user->id)->count();



        // if (isset($decode_features['register_tv_screen'])) {
        //     $decode_features['register_tv_screen'] -= $count_tv_screen;
        // }

        // if (isset($decode_features['additional_users'])) {
        //     $decode_features['additional_users'] -= $count_users;
        // }

        // if (isset($decode_features['create_ads'])) {
        //     $decode_features['create_ads'] -= $count_ads;
        // }

        return response()->json($decode_features);
    }

    public function store(Request $request)
    {

        try {
            $user_type_id = $this->checkUserTypeId($request->usertype);

            $user = new User();

            $user->name = $request->name;
            $user->address      = $request->address;
            $user->phone        = $request->phone;
            $user->username = $request->username;
            $user->email = $request->email;
            $user->password = Hash::make('password@123'); //Hash::make($request->password);
            $user->user_type_id = $user_type_id;
            $user->created_by = Auth::id();

            $user->save();
            $user->assignRole(roles: $request->access);
            // $user->syncRoles([$request->access]);


            $subscriptionIds = array_column($request->subscriptions, 'id');

            $user->subscriptions()->sync($subscriptionIds);

            return response()->json([
                'status' => true,
                'message' => 'User created successfully'
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function destroy($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        $user->delete();

        return response()->json([
            'message' => 'User deleted successfully',
        ], 200);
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

    public function update(Request $request, $id)
    {
        try {
            $user_type_id = $request->usertype ? $this->checkUserTypeId($request->usertype) : null;


            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }

            $user->name         = $request->name;
            $user->address      = $request->address;
            $user->email        = $request->email;
            $user->phone        = $request->phone;
            $user->username     = $request->username;

            if ($user_type_id) {
                $user->user_type_id = $user_type_id;
            }

            $user->syncRoles([$request->access]);
            $subscriptionIds = array_column($request->subscriptions, 'id');

            $user->subscriptions()->sync($subscriptionIds);

            if ($user->update()) {
                return response()->json([
                    'message' => 'User updated successfully',
                    'user' => $user
                ], 200);
            }
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    private function checkUserTypeId(string $user_type)
    {
        $user_type_id = "";

        $user_type = strtolower($user_type);
        // system admin is 1
        switch ($user_type) {
            case 'promoter':
                $user_type_id = 2;
                break;
            case 'advertiser':
                $user_type_id = 3;
                break;
            default:
                $user_type_id = null;
                break;
        }

        return $user_type_id;
    }

    public function changePw(Request $request)
    {

        try {
            $userId = Auth::id();

            $user = User::find($userId);

            $user->password = Hash::make($request->password);

            $user->update();

            return response()->json([
                'message' => 'Change password success',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
        }
    }



    public function getCurrentUserId()
    {
        // Get the authenticated user's ID
        $userId = Auth::id();

        // Return the user ID as a response
        return response()->json(['user_id' => $userId]);
    }

    public function search(Request $request)
    {

        $userId = Auth::id();

        $search = $request->search;
        $filter = $request->filter;

        // $users = User::where('created_by', $userId);
        // $users = User::where('user_type_id', '!=', 1)->orWhereNull('user_type_id');
        $users = User::where('created_by', $userId)
        ->when($search, function ($query, $search) {
            return $query->where('name', 'like', '%' . $search . '%');
        })
        ->when($filter, function ($query, $filter) {
            return $query->orderBy($filter, 'asc');
        });

        // if ($search !== null && $search !== '') {
        //     $users->where('name', 'like', '%' . $search . '%');
        // }

        // if ($filterBy !== null && $filterBy !== '') {
        //     $users->orderBy($filterBy, 'asc');
        // }

        $users = $users->get();

        $userResource = UserResource::collection($users);

        return response()->json($userResource);
    }    

    public function get_analytics()
    {
        $loggedin = LoginRecord::where('user_id', Auth::id())->count();

        return response()->json([
            ['type' => 'groups', 'count' => 0],
            ['type' => 'loggedin', 'count' => $loggedin],
        ]);
    }

    public function get_earnings()
    {
        $auth = Auth::user();
        $now = Carbon::now();
        $monthly = [];
        $lastTwelveMonths = $now->copy()->subMonths(12)->startOfMonth();
        $earnings = $auth->userBalance()
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('SUM(total_revenue) as total_revenue')
            )
            ->where('created_at', '>=', $lastTwelveMonths)
            ->groupByRaw('DATE_FORMAT(created_at, "%Y-%m")')
            ->get()
            ->keyBy('month');;
        $total_earnings = $auth->userBalance()
            ->select(
                DB::raw('SUM(total_revenue) as total')
            )
            ->first();

        for ($i=0; $i < 12; $i++) { 
            $month = $now->copy()->subMonths($i)->format('Y-m');
            $monthly[] = $earnings[$month] ?? [
                'month' => $month,
                'total_revenue' => 0,
            ];
        }

        return response()->json([
            ['type' => 'earnings', 'count' => (float) $total_earnings->total, 'monthly' => $monthly],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Mail\ForgotPassword;
use App\Models\InviteUserLogs;
use App\Models\LoginRecord;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\UserType;
use App\Services\StripeCustomerService;
use App\Services\UserService;
use ErrorException;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{


    protected $stripeCustomerService;
    protected $userService;

    public function __construct(StripeCustomerService $stripeCustomerService, UserService $userService)
    {
        $this->stripeCustomerService = $stripeCustomerService;
        $this->userService = $userService;
    }

    public function googleAuth(Request $request)
    {
        $accessToken = $request->input('access_token');
        $signOption = $request->input('signOption');

        $googleUser = Http::get('https://www.googleapis.com/oauth2/v1/userinfo?access_token=' . $accessToken)->json();

        if (isset($googleUser['id'])) {
            $user = User::with('subscriptions')->where('google_id', $googleUser['id'])->first();

            if(!$user && $signOption == 'login') {
                $response = [
                    'is_authenticated' => false,
                ];
                return response()->json($response);
            }

            if(!$user && $signOption == 'register') { 

                $response = [
                    'name'  => $googleUser['name'],
                    'email' => $googleUser['email'],
                    'token' => $accessToken,
                    'is_authenticated' => true,
                    'status' => true,
                    'message' => 'Sign up',
                    'google_id' => $googleUser['id']
                ];
            return response()->json($response);

            }

            $token = $user->createToken('authToken')->plainTextToken;
            $user_subscriptions = $user->subscriptions;
            $subscriptions = [];
            $subscription_plan = SubscriptionPlan::with('users')->where('id', $user->subscription_plan_id)->first();
            $user_type = UserType::with('users')->where('id', $user->user_type_id)->first();


            foreach ($user_subscriptions as $subscription) {
                $subscriptions[] = $subscription->name;
            }

            $response = [
                'name'  => $user->name,
                'email' => $user->email,
                'token' => $token,
                'is_authenticated' => true,
                'status' => true,
                'message' => 'Successfully logged in',
                'roles' => $user->getRoleNames(),
                'subscriptions' => $subscriptions,
                'user_type' => $user_type ? $user_type->user_type : null,
                'stripe_customer_id' => $user->stripe_customer_id,
                'subscription_plan' => $subscription_plan ? $subscription_plan->name : 'Free Plan'
            ];
            $this->storeLoginRecord($request->getClientIp(), $user->id);
            return response()->json($response)->withCookie(cookie('authToken', $token, 60));
        
        }
        
        return response()->json(['success' => false, 'message' => 'Error in signup'], 401);
    }

    public function login(Request $request){
        Log::info('Request received', ['request' => $request->all()]);
        try {
            $user = User::with('subscriptions')->where('username', $request->username)->first();
            $user_type = UserType::with('users')->where('id', $user->user_type_id)->first();
            $subscription_plan = SubscriptionPlan::with('users')->where('id', $user->subscription_plan_id)->first();

            $credentials = $request->only('username', 'password');
            if (!$user) {
                throw new ErrorException("Account does not exist.");
            }
            if (!Auth::attempt($credentials)) {
                throw new ErrorException("Invalid credentials.");
            }
            

            $token = $user->createToken('authToken')->plainTextToken;
            $user_subscriptions = $user->subscriptions;
            $subscriptions = [];

            foreach ($user_subscriptions as $subscription) {
                $subscriptions[] = $subscription->name;
            }


            $response = [
                'name'  => $user->name,
                'email' => $user->email,
                'token' => $token,
                'is_authenticated' => true,
                'status' => true,
                'message' => 'Successfully logged in',
                'roles' => $user->getRoleNames(),
                'subscriptions' => $subscriptions,
                'user_type' => $user_type ? $user_type->user_type : null,
                'stripe_customer_id' => $user->stripe_customer_id,
                'subscription_plan' => $subscription_plan ? $subscription_plan->name : null
            ];

            Log::info('User logged in', ['user' => $response]);
            $this->storeLoginRecord($request->getClientIp());

            return response()->json($response)->withCookie(cookie('authToken', $token, 60));
        } catch (Exception $e) {
            Log::error('Login failed', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 401);
        }
    }


    public function register(Request $request){
        try{
            $user_type_id = $this->checkUserTypeId($request->usertype);
            DB::beginTransaction(); // Start the database transaction

            $findUserwithCode = User::where('invite_code', $request->invite_code)->whereNotNull('invite_code')->first();

            if($request->invite_code && !$findUserwithCode) {
                return response()->json([
                    'status' => false,
                    'message' => "Invalid invite code"
                ], 404);
            }

            // check if invite code is already used
            if($findUserwithCode) {
                $invite_status = $this->checkInviteCodeStatus($findUserwithCode->id,$request->email);

                if(!$invite_status) {
                    return response()->json([
                        'status' => false,
                        'message' => "This invitation link has already been used or is no longer valid"
                    ], 410);
                }

                if($request->user_type == 'promoter'){

                    $permission = $this->userService->permissions($findUserwithCode->email); 
        
                    $count_user_invites = User::where('created_by', $findUserwithCode->id)
                                                        ->count();
            
            
                    if ($permission->original["additional_users"] <= $count_user_invites) {
                        return response()->json([
                                'message' => 'This admin has exceeded its maximum number of users',
                        ], 403);
                    }    
                }
            }

            $user = new User();
            
            $user->name = $request->name;
            $user->username = $request->username;
            $user->email = $request->email;
            $user->password = Hash::make($request->password);
            $user->user_type_id = $user_type_id;
            $user->google_id = $request->google_id;

            // create uuid if user is role admin
            if(!$request->invite_code) {
                $user->invite_code = Str::uuid();
            }

            // if user, has role -> user
            if($findUserwithCode) {
                $user->created_by = $findUserwithCode->id;
            }

            $user->save();

            if($request->invite_code) {
                $user->assignRole('user');
            } else {
                $user->assignRole('admin');
            }

            $customer = $this->stripeCustomerService->createCustomer($user);
            $user->stripe_customer_id = $customer->id;

            if ($request->usertype == 'promoter') {
                $user->subscription_plan_id = $this->getSubscriptionPlan("Free");
            }
            $user->save();

            if($findUserwithCode) {
                $this->updateInviteCodeStatus($findUserwithCode->id,$request->email); 
            }

            $user_subscriptions = new UserSubscription();
            $user_subscriptions->user_id = $user->id;
            $user_subscriptions->subscription_id = 1;
            $user_subscriptions->save();

            DB::commit(); // Commit the transaction

            return response()->json([
                'status' => true,
                'message' => 'User created successfully'
            ], 201);
        }catch(QueryException $e){
            DB::rollBack();

            if ($e->errorInfo[1] === 1062) {
                $errorMessage = $e->errorInfo[2];
                if (strpos($errorMessage, 'users_email_unique') !== false) {
                    return response()->json(['message' => 'Email address already exists'], 409);
                } elseif (strpos($errorMessage, 'users_username_unique') !== false) {
                    return response()->json(['message' => 'Username already exists'], 409);
                }
            }

            return response()->json([
                'status' => false,
                'message' => "Internal Server Error"
            ], 400);
        
        }
    }

    private function checkInviteCodeStatus($senderId, $recipient) {
        return InviteUserLogs::where('sent_by', $senderId)->where('recipient', $recipient)->where('active', true)->exists();
    }

    private function updateInviteCodeStatus($senderId, $recipient) {
        InviteUserLogs::where('sent_by', $senderId)
        ->where('recipient', $recipient)
        ->where('active', true)
        ->update([
            'active' => false, 
        ]);
    }

    private function getSubscriptionPlan($name) {
        $plan = SubscriptionPlan::where('name', 'like', '%' . $name . '%')->first();
    
        return $plan->id;
    }

    private function checkUserTypeId(string $user_type) {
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
    

    public function user(Request $request){
        $user = $request->user();
        $user->load(array_filter(['subscriptions', 'roles'], function ($relation) use ($user) {
            return method_exists($user, $relation);
        }));

        return $user;
    }


    public function storeLoginRecord($clientIp, $id = null)
    {
        $userId = $id ? $id : auth()->id();

        $loginRecord = new LoginRecord();
        $loginRecord->user_id = $userId;
        $loginRecord->login_date = now(); // Or Carbon::now()
        $loginRecord->ip_address = $clientIp; // Get the client's IP
        $loginRecord->save();

        return response()->json(['message' => 'Login record created']);
    }

    public function forgotPassword(Request $request) {
        $user = User::where('email', $request->email)->first();

        if(!$user) {
            return response()->json([
                'status' => false,
                'message' => 'No email found'
            ], 404);
        }

        $new_pass = $this->generateRandomPassword(5);
        $user->password = Hash::make($new_pass);
        $user->save();

        Mail::to($user->email)->send(new ForgotPassword($user->name,$new_pass));
        return response()->json(['message' => 'Temporary password was sent to your email'], 200);
    }

    private function generateRandomPassword($length = 12)
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+';
        $password = '';
        $max = strlen($characters) - 1;

        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, $max)];
        }

        return $password;
    }
}

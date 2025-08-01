<?php

namespace App\Http\Controllers\Lite;

use App\Http\Controllers\Controller;
use App\Models\LoginRecord;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserLiteDetail;
use App\Models\UserLiteQrCode;
use App\Models\UserSubscription;
use App\Models\UserType;
use App\Services\StripeCustomerService;
use ErrorException;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuthLiteController extends Controller
{
    protected $stripeCustomerService;

    public function __construct(StripeCustomerService $stripeCustomerService)
    {
        $this->stripeCustomerService = $stripeCustomerService;
    }


    public function registerLite(Request $request)
    {
        Log::info('RegisterLite Request Inputs:', $request->except(['license', 'selfieWithLicense', 'gcashQr', 'paypalQr', 'otherWallet']));
        Log::info('RegisterLite Uploaded Files:', [
            'license' => $request->file('license'),
            'selfieWithLicense' => $request->file('selfieWithLicense'),
            'gcashQr' => $request->file('gcashQr'),
            'paypalQr' => $request->file('paypalQr'),
            'otherWallet' => $request->otherWallet ?? null,
        ]);

        try {
            $user_type_id = $this->checkUserTypeId($request->usertype);
            DB::beginTransaction();

            $findUserwithCode = User::where('invite_code', $request->invite_code)
                ->whereNotNull('invite_code')
                ->first();

            if ($request->invite_code && !$findUserwithCode) {
                return response()->json([
                    'status' => false,
                    'message' => "Invalid invite code"
                ], 404);
            }

            if ($findUserwithCode) {
                $invite_status = $this->checkInviteCodeStatus($findUserwithCode->id, $request->email);
                if (!$invite_status) {
                    return response()->json([
                        'status' => false,
                        'message' => "This invitation link has already been used or is no longer valid"
                    ], 410);
                }
            }

            $user = new User();
            $user->name = $request->name;
            $user->username = $request->username;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->password = Hash::make($request->password);
            $user->user_type_id = $user_type_id;
            $user->google_id = $request->google_id;

            if (!$request->invite_code) {
                $user->invite_code = Str::uuid();
            }

            if ($findUserwithCode) {
                $user->created_by = $findUserwithCode->id;
            }

            $user->save();

            $user->assignRole($request->invite_code ? 'user' : 'admin');

            $customer = $this->stripeCustomerService->createCustomer($user);
            $user->stripe_customer_id = $customer->id;
            $user->subscription_plan_id = $this->getSubscriptionPlan("free");
            $user->save();

            if ($findUserwithCode) {
                $this->updateInviteCodeStatus($findUserwithCode->id, $request->email);
            }

            // Save lite details
            $licensePath = $request->file('license')->store('licenses', 'public');
            $selfiePath = $request->file('selfieWithLicense')?->store('selfies', 'public');

            $vehicleType = $request->vehicle_type;

            UserLiteDetail::create([
                'user_id' => $user->id,
                'vehicle_type' => $vehicleType['name'],
                'plate_number' => $request->plate_number,
                'license' => $licensePath,
                'selfie_with_license' => $selfiePath,
            ]);

            // Save wallet QRs
            $wallets = [
                ['label' => 'gcash', 'file' => $request->file('gcashQr')],
                ['label' => 'paypal', 'file' => $request->file('paypalQr')],
            ];

            foreach ($wallets as $wallet) {
                $qrPath = $wallet['file']->store('wallets', 'public');
                UserLiteQrCode::create([
                    'user_id' => $user->id,
                    'label' => $wallet['label'],
                    'path' => $qrPath,
                ]);
            }

            if ($request->has('otherWallet')) {
                foreach ($request->otherWallet as $wallet) {
                    if (isset($wallet['qr'])) {
                        $otherQrPath = $wallet['qr']->store('wallets', 'public');
                        UserLiteQrCode::create([
                            'user_id' => $user->id,
                            'label' => $wallet['label'],
                            'path' => $otherQrPath,
                        ]);
                    }
                }
            }

            $user_subscriptions = new UserSubscription();
            $user_subscriptions->user_id = $user->id;
            $user_subscriptions->subscription_id = 1;
            $user_subscriptions->save();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'User created successfully'
            ], 201);
        } catch (QueryException $e) {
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

    public function loginLite(Request $request){
        Log::info('Request received', ['request' => $request->all()]);
        try {
            $user = User::with('subscriptions')->where('username', $request->username)->first();
            $user_type = UserType::with('users')->where('id', $user->user_type_id)->first();
            $subscription_plan = SubscriptionPlan::with('users')->where('id', $user->subscription_plan_id)->first();

            $credentials = $request->only('username', 'password');
            if (!$user) {
                throw new ErrorException("Account does not exist.");
            }
            if($user_type->id !== 4 && $subscription_plan->id !== 1){
                throw new ErrorException("Tangina.");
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
        } 
        catch (Exception $e) {
            Log::error('Login failed', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 401);
        }
    }

    public function user(Request $request){
        $user = User::with('subscriptions','roles','qrcodes','litedetails')->where('id', Auth::user()->id)->first();
        return $user;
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
            case 'lite':
                $user_type_id = 4;
                break;
            default:
                $user_type_id = null;
                break;
        }
    
        return $user_type_id;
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
}

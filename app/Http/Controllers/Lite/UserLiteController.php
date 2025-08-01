<?php

namespace App\Http\Controllers\Lite;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserLiteDetail;
use App\Models\UserLiteQrCode;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class UserLiteController extends Controller
{
    public function updateLite(Request $request, $id)
    {
        Log::info('UpdateLite Request Inputs:', $request->except(['license', 'selfieWithLicense', 'gcashQr', 'paypalQr', 'otherWallet']));
        Log::info('UpdateLite Uploaded Files:', [
            'license' => $request->file('license'),
            'selfieWithLicense' => $request->file('selfieWithLicense'),
            'gcashQr' => $request->file('gcashQr'),
            'paypalQr' => $request->file('paypalQr'),
            'otherWallet' => $request->otherWallet ?? null,
        ]);

        try {
            $user_type_id = $this->checkUserTypeId($request->usertype);
            $user_type_id = $request->usertype ? $this->checkUserTypeId($request->usertype) : null;

            DB::beginTransaction();

            $user = User::find($id);

            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                ], 404);
            }

            $user->name = $request->name ?? $user->name;
            $user->username = $request->username ?? $user->username;
            $user->email = $request->email ?? $user->email;
            $user->phone = $request->phone ?? $user->phone;
            $user->address = $request->address ?? $user->address;
            $user->user_type_id = $user_type_id;

            $user->save();

            $liteDetail = UserLiteDetail::firstOrNew(['user_id' => $user->id]);
            $liteDetail->vehicle_type = $request->vehicle_type['name'] ?? $liteDetail->vehicle_type;
            $liteDetail->plate_number = $request->plate_number ?? $liteDetail->plate_number;

            if ($request->hasFile('license')) {
                $liteDetail->license = $request->file('license')->store('licenses', 'public');
            }

            if ($request->hasFile('selfieWithLicense')) {
                $liteDetail->selfie_with_license = $request->file('selfieWithLicense')->store('selfies', 'public');
            }

            if($request->removeLicenseWithSelfie === "true"){
                $liteDetail->selfie_with_license = null;
            }
    
            $liteDetail->save();

            // Save wallet QRs
            // UserLiteQrCode::where('user_id', $user->id)->delete();

            $editedQrCodes = collect($request->input('editedQrCodes', []));
            $existingLabels = $editedQrCodes->pluck('label')->toArray(); // or use 'id' if you prefer

            // Step 2: Delete codes that the user removed from the frontend
            UserLiteQrCode::where('user_id', $user->id)
                ->whereNotIn('label', $existingLabels)
                ->delete();

            $wallets = [
                ['label' => 'gcash', 'file' => $request->file('gcashQr')],
                ['label' => 'paypal', 'file' => $request->file('paypalQr')],
            ];
        
            foreach ($wallets as $wallet) {
                if ($wallet['file']) {
                    // Store the new file
                    $qrPath = $wallet['file']->store('wallets', 'public');
        
                    // Update if exists, or create
                    UserLiteQrCode::updateOrCreate(
                        ['user_id' => $user->id, 'label' => $wallet['label']],
                        ['path' => $qrPath]
                    );
                }
            }
        
            // Step 4: Handle any dynamic "otherWallet" entries
            if ($request->has('otherWallet')) {
                foreach ($request->otherWallet as $wallet) {
                    if (isset($wallet['qr'])) {
                        $qrPath = $wallet['qr']->store('wallets', 'public');
        
                        // Update or create other QR code by label
                        UserLiteQrCode::updateOrCreate(
                            ['user_id' => $user->id, 'label' => $wallet['label']],
                            ['path' => $qrPath]
                        );
                    }
                }
            }

            DB::commit();

            $updatedUser = User::with('subscriptions','roles','qrcodes','litedetails')->where('id', $user->id)->first();

            return response()->json([
                'status' => true,
                'message' => 'User updated successfully',
                'data' => $updatedUser,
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

    public function changePw(Request $request)
    {
        try {
            $request->validate([
                'old_password' => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);

            $user = Auth::user();

            if (!Hash::check($request->old_password, $user->password)) {
                return response()->json([
                    'message' => 'The old password is incorrect.',
                ], 400);
            }

            $user->password = Hash::make($request->password);
            $user->save();

            return response()->json([
                'message' => 'Password changed successfully.',
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 500);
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
            case 'lite':
                $user_type_id = 4;
                break;
            default:
                $user_type_id = null;
                break;
        }

        return $user_type_id;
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

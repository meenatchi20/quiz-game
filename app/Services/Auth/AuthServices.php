<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Models\AuthToken;


use Throwable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use App\Support\Constants;

use App\Services\CommonService;

use App\Http\Resources\Auth\RegistrationResource;

class AuthServices
{
    //user registration
    public function register(array $data)
    {
        try {

            DB::beginTransaction();

            $common = new CommonService;
          
            $user_exist = User::findBy('email', $data['email']);

            if (!$user_exist) {
                //Create User record
                $user = User::create([
                    'uuid'            => $common->generateUuid(),
                    'name'            => $data['name'],
                    'email'           => strtolower($data['email']),
                    'mobile'          => $data['mobile'] ?? null,
                    'password'        => Hash::make($data['password']),
                    'is_verified'     => $data['is_verified'] ?? Constants::BOOLEAN_FALSE_VALUE,
                    'last_login_at'   => null,
                    'failed_attempts' => Constants::BOOLEAN_FALSE_VALUE,
                    'recovery_token'  => null,
                    'role'            => 'user',
                    'is_deleted'      => Constants::BOOLEAN_FALSE_VALUE,
                ]);  
            } elseif ($user_exist) {
                return  $common->error(__('auth.user_exist'), Constants::UNPROCESSABLE_ENTITY);
            }

            // Create auth token
            $token = $common->createAuthToken($user->user_id);

            // Build link
            $verificationLink = $common->buildVerificationLink('/verify-email', $token);

            // Send Email
            $common->sendVerificationMail($data, $verificationLink, 'verify');

            DB::commit();

            return [
                'status' => Constants::BOOLEAN_TRUE_VALUE,
                'data'   => $user,
                'code'   => Constants::CREATED,
                'message' => __('auth.signup_success')
            ];

        } catch (Throwable $e) {
            DB::rollback();
            Log::error('Registration failed', ['error_message' => $e->getMessage()]);
            return [
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => __('auth.signup_failed'),
                'code'    => Constants::SERVER_ERROR
            ];
        }
    }


    //email verification
    public function verifyEmail($token)
    {
        try {

            $common = new CommonService();

            $decryptedToken = Crypt::decryptString($token);

            //check token is found
            $authToken = AuthToken::findActiveByToken($decryptedToken);

            if (!$authToken) {
                return $common->error(__('auth.token_invalid'), Constants::BAD_REQUEST);
            }


            // Check if token is expiry
            if (Carbon::now()->greaterThan($authToken->expires_at)) {
                return  $common->error(__('auth.token_expired'), Constants::BAD_REQUEST);
            }

            $user = $authToken->user;

            //update the email verify column
            $user->update([
                'is_verified' => Constants::BOOLEAN_TRUE_VALUE,
                'email_verified_at' => Carbon::now(),
                'is_active'         => Constants::BOOLEAN_TRUE_VALUE
            ]);

  
            $authToken->update(['revoked_at' => Carbon::now()]);

            return $common->successMessage(__('auth.email_verified_success'), Constants::SUCCESS);
        } catch (Throwable $e) {
            Log::error('Error in verify email', ['error_message' => $e->getMessage()]);
            return $common->error($e->getMessage(), Constants::SERVER_ERROR);
        }
    }

    //user login
    public function userLogin($data)
    {
        try {
            $common = new CommonService();

            //get the user details using email
            $user =  User::findBy('email', $data['email']);

            //check if the user exist in user table when login process
            if (!$user) {
                return $common->error(__('auth.user_not_found'), Constants::NOT_FOUND);
            }

            // Check if user is locked
            if ($user->lockout_time && $user->lockout_time > now()) {
                return $common->error(__('auth.login_attempts_error'), Constants::FORBIDDEN);
            }

            //check the password(hash)
            if (!Hash::check($data['password'], $user->password)) {

                //increase the failed attempt each login
                $user->increment('failed_attempts');

                //Lock Login in 5 minutes when the user cross the limit of login count
                if ($user->failed_attempts >= Constants::LOGIN_FAILED_ATTEMPTS) {
                    $user->update([
                        'lockout_time'    => now()->addMinutes(Constants::LOCKOUT_TIME), // lock 5 mins
                        'failed_attempts' => Constants::BOOLEAN_FALSE_VALUE
                    ]);

                    return $common->error(__('auth.login_attempts_error'), Constants::TOO_MANY_REQUESTS);
                }
                return $common->error(__('auth.login_failed'), Constants::UNAUTHORIZED);
            }

            $user->update([
                'last_login_at'   => Carbon::now(),
                'lockout_time'    => null
            ]);

            //create token 
            $tokenResult = $user->createToken('userToken');
            $token = $tokenResult->accessToken;
            $tokenExpiry = $tokenResult->token->expires_at;

            $message = __('auth.login_success');
           

            return [
                'status'     => Constants::BOOLEAN_TRUE_VALUE,
                'message'    => $message,
                'data'       => new RegistrationResource($user),
                'token'      => $token,
                'expires_in' => $tokenExpiry->diffInMinutes(now()),
                'code'       => Constants::SUCCESS
            ];
        } catch (Throwable $e) {
            Log::error('Login Failed', ['error_message' => $e->getMessage()]);
        }
    }


    //logout 
    public function userLogout($request)
    {
        try {
            $common = new CommonService();

            // when logout, token is revoke(1) from the oauth_access_token_table
            $request->user()->token()->revoke();

            return $common->successMessage(__('auth.logout_success'), Constants::SUCCESS);
        } catch (Throwable $e) {
            Log::error('Error: logout failed', ['error_message' => $e->getMessage()]);
        }
    }

    //send forgot password link to mail
    public function ResetPasswordLink($data)
    {
        try {
            $common = new CommonService();

            $user =  User::findBy('email', $data['email']);

            if (!$user) {
                return $common->error(__('please check the email.' . 'auth.record_not_found'), Constants::UNAUTHORIZED);
            }
            if ($user) {

                $token = $common->generateToken(); //create random token

                //insert the token&email into (password_reset_tokens) table
                $test =   $common->updateOrInsert(
                    'password_reset_tokens',
                    ['email' => $data['email']],
                    ['token' => $token, 'created_at' => Carbon::now()]
                );

                // Build link
                $resetPasswordLink  = $common->buildVerificationLink('/reset-password', $token);

                // Send Email
                $common->sendVerificationMail($data, $resetPasswordLink, 'forgot');

                return $common->successMessage(__('auth.password_reset_link_sent') . $data['email'], Constants::SUCCESS);
            }
        } catch (Throwable $e) {
            Log::error('error in submit forgetpassword', ['error_message' => $e->getMessage()]);
        }
    }

    //submit reset password
    public function submitResetPasswordForm($data)
    {
        try {
            $common = new CommonService();

            $token = $data['token'];
            $decryptedToken = Crypt::decryptString($token);

            //check if the email and token exist in the Table
            $record = $common->findRecord('password_reset_tokens', [
                'email' => $data['email'],
                'token' => $decryptedToken
            ]);

            if (!$record) {
                return $common->error('Invalid Token', Constants::FORBIDDEN);
            }

            $user =  User::findBy('email', $data['email']);

            //Update the User Password
            if ($user) {
                $user->update(['password' => Hash::make($data['password'])]);
            }

            //delete the password reset token
            $common->deleteRecord('password_reset_tokens', [
                'email' => $data['email'],
            ]);

            return $common->successMessage(__('auth.password_reset_success'), Constants::SUCCESS);
        } catch (Throwable $e) {
            Log::error('error in reset password', ['error_message' => $e->getMessage()]);
            return $common->error($e->getMessage(), Constants::SERVER_ERROR);
        }
    }

    //Change Password(after Login)
    public function changePassword($data)
    {
        try {

            $currentPassword = $data['current_password'];
            $newPassword = $data['new_password'];

            $user = Auth::user();
            $common = new CommonService();

            //check the current password is same the user password
            if (!Hash::check($currentPassword, $user->password)) {
                return $common->error(__('auth.password_change_incorrect'), Constants::UNAUTHORIZED);
            }

            //update the password
            $user->password = Hash::make($newPassword);
            $user->save();

            return $common->successMessage(__('auth.password_change_success'), Constants::SUCCESS);
        } catch (Throwable $e) {
            Log::error('error in change password', ['error_message' => $e->getMessage()]);
        }
    }


    //get org list
    public function getOrgList()
    {
        try {
            $common = new CommonService();
            $user   = auth()->user();

            $organizations = $user->organizations()
                ->where('organization_users.is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                ->where('organizations.is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                ->get(['uuid', 'org_name', 'display_name']);
            if (!$organizations) {
                return $common->error(__('auth.record_not_found'), Constants::NOT_FOUND);
            }

            return [
                'status'  => Constants::BOOLEAN_TRUE_VALUE,
                'message' => __('auth.module_fetch_success'),
                'data'    => $organizations,
                'code'    => Constants::SUCCESS
            ];
        } catch (Throwable $e) {
            Log::error('Error in get module list', ['error_message' => $e->getMessage()]);
            return [
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
                'code'    => Constants::SERVER_ERROR
            ];
        }
    }

    //create organaization
    public function createOrg($data)
    {
        try {
            $common = new CommonService();
            $user   = auth()->user();
            $check  = $common->uniqueDisplayNameCheck($data['org_name'], Organization::class, null,  null);

            //display name error check
            if ($check) {
                return [
                    'status'  => $check['status'],
                    'message' => 'The organization name ' . "{$data['org_name']} " . __('auth.already_exists_error'),
                    'code'    => $check['code'],
                ];
            }

            $dbName = $common->generateName($data['org_name']);

            //check the db name alredy exists
            $databaseExists = DB::table('INFORMATION_SCHEMA.SCHEMATA')->where('SCHEMA_NAME', $dbName)->exists();

            if ($databaseExists) {
                return $common->error('The organization name ' . $data['org_name'] . ' already exists', Constants::UNPROCESSABLE_ENTITY);
            }

            // Create Organization
            $organization = $common->createOrganization($data);

            // Link user → organization
            $common->linkUserToOrganization($user->user_id, $organization->org_id);

            //create Dynamic DB use user Org Name
            $organization = $user->organizations()->latest()->first();

            if ($organization) {
                $common->activateOrganization($organization); //Create dynamic DB
            }

            return $common->successMessage(__('auth.org_success'), Constants::SUCCESS);
        } catch (Throwable $e) {
            Log::error('Error in create organization', ['error_message' => $e->getMessage()]);
            return [
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
                'code'    => Constants::SERVER_ERROR
            ];
        }
    }

    //validate auth token is valid
    public function validateAuthToken($request)
    {
        try {
            $user = $request->user();
            $commonService = new CommonService();

            if (!$user) {
                return $commonService->error(__('auth.token_invalid'), Constants::UNAUTHORIZED);
            }

            $token = $user->token();

            if (!$token) {
                return $commonService->error(__('auth.token_not_found'), Constants::UNAUTHORIZED);
            }

            // Check if revoked
            if ($token->revoked) {
                return $commonService->error(__('auth.token_revoked'), Constants::UNAUTHORIZED);
            }

            // Check if expired
            if (Carbon::parse($token->expires_at)->isPast()) {
                return $commonService->error(__('auth.token_expired'), Constants::UNAUTHORIZED);
            }

            // Valid token
            return [
                'status'  => Constants::BOOLEAN_TRUE_VALUE,
                'user' => [
                    'uuid' => $user->uuid,
                    'name' => $user->name,
                    'email' => $user->email
                ],
                'message' => __('auth.token_valid'),
                'code'    => Constants::SUCCESS,
            ];


            // $commonService->successMessage(__('auth.token_valid'), Constants::SUCCESS);

        } catch (Throwable $e) {

            Log::error('validateAuthToken error', ['message' => $e->getMessage()]);
            return [
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
                'code'    => Constants::SERVER_ERROR,
            ];
        }
    }


    //resend verify email
    public function resendVerificationEmail($data)
    {
        try {

            $common = new CommonService();

            // Find user
            $user = User::findBy('email', strtolower($data['email']));

            if (!$user) {
                return $common->error(__('auth.user_not_found'), Constants::NOT_FOUND);
            }

            // Already verified
            if ($user->is_verified == Constants::BOOLEAN_TRUE_VALUE) {
                return $common->error(__('auth.already_verified'), Constants::UNPROCESSABLE_ENTITY);
            }

            //update auth token 
            $token = $common->createAuthToken($user->user_id);

            // Build verification link
            $verificationLink = $common->buildVerificationLink('/verify-email', $token);

            // Send verification mail
            $common->sendVerificationMail(
                [
                    'email' => $user->email,
                    'name'  => $user->name,
                ],
                $verificationLink,
                'verify'
            );

            return [
                'status'  => Constants::BOOLEAN_TRUE_VALUE,
                'message' => __('auth.verification_mail_resent'),
                'code'    => Constants::SUCCESS,
            ];

        } catch (Throwable $e) {

            Log::error('Resend verification email failed', ['error' => $e->getMessage()]);

            return [
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => __('auth.verification_mail_failed'),
                'code'    => Constants::SERVER_ERROR,
            ];

        }
    }
}

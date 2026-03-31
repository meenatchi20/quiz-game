<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use Throwable;
use Exception;

use App\Support\Constants;
use App\Services\Auth\AuthServices;

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UserLoginRequest;
use App\Http\Requests\Auth\ForgetPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\ChangePasswordRequest;

use App\Http\Resources\Auth\RegistrationResource;


class AuthController extends Controller
{
    //User Registration
    public function register(RegisterRequest $request, AuthServices $auth_services)
    {
        try {
            //Validate request data
            $validated = $request->validated();

            //Call service layer to handle registration logic
            $response  = $auth_services->register($validated);

            if (!$response['status']) {
                return response([
                    'status'  => $response['status'],
                    'message' => $response['message']
                ], $response['code']);
            }
            // Return success response with resource

            return response([
                'status'  => $response['status'],
                'data'    => new RegistrationResource($response['data']),
                'message' => $response['message'],
            ], $response['code']);
        } catch (Throwable  $e) {

            // Log error details
            Log::error('Registration failed', ['error_message' => $e->getMessage()]);

            // Return error response
            return response([
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => __('auth.signup_failed')
            ], Constants::SERVER_ERROR);
        }
    }

    //Email Verification
    public function verifyEmail(Request $request, AuthServices $auth_services)
    {
        try {
            //Validate that the "token" parameter exists in the request
            $validateToken = $request->validate([
                'token' => 'required'
            ]);

            // Extract token from validated request data
            $token = $validateToken['token'];


            // Call service layer to handle verification logic
            $result = $auth_services->verifyEmail($token);

            if (!$result['status']) {
                return response()->json([
                    'status'  => $result['status'],
                    'message' => $result['message']
                ], $result['code']);
            }

            // Return JSON response based on service result
            return response()->json([
                'status'  => $result['status'],
                'message' => $result['message']
            ], $result['code']);
        } catch (Exception $e) {
            // Catch any unexpected error and return generic error response
            return response()->json([
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'error'   => $e->getMessage()
            ], Constants::SERVER_ERROR);
        }
    }

    // User Login 
    public function userLogin(UserLoginRequest $request, AuthServices $login)
    {
        try {
            $validatedData = $request->validated();
            $data = $login->userLogin($validatedData);

            if (!$data['status']) {
                return response()->json([
                    'status'  => $data['status'],
                    'message' => $data['message']
                ], $data['code']);
            }


            return response()->json([
                'status'  => $data['status'],
                'message' => $data['message'],
                'user'    => $data['data'],
                'token'   => $data['token'],

                'session' => [
                    'expires_in' => $data['expires_in']
                ],
            ], $data['code']);
        } catch (Throwable $e) {
            Log::error('Error In login User: ' . $e->getMessage());

            return response()->json([
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => __('auth.login_failed'),
                'error'   => $e->getMessage()
            ], Constants::SERVER_ERROR);
        }
    }

    // User Logout 
    public function userLogout(Request $request, AuthServices $logout)
    {
        try {
            $userLogout = $logout->userLogout($request);

            if ($userLogout) {
                return response()->json([
                    'status'  => $userLogout['status'],
                    'message' => $userLogout['message']
                ], $userLogout['code']);
            }
        } catch (Throwable $e) {
            Log::error('Error In login User: ' . $e->getMessage());

            return response()->json([
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => __('auth.logout_failed'),
                'error'   => $e->getMessage()
            ], Constants::SERVER_ERROR);
        }
    }


    //forgot password
    public function ResetPasswordLink(ForgetPasswordRequest $request, AuthServices $AuthService)
    {
        try {
            $data = $request->validated();

            $result = $AuthService->ResetPasswordLink($data);

            if ($result) {
                return response()->json([
                    'status' => $result['status'],
                    'message' => $result['message']
                ], $result['code']);
            }
        } catch (Exception $e) {
            return response()->json([
                'success' => Constants::BOOLEAN_FALSE_VALUE,
                'error' => $e->getMessage()
            ]);
        }
    }


    // send reset password link
    public function submitResetPassword(ResetPasswordRequest $request, AuthServices $authService)
    {
        try {
            $data = $request->validated();
            $data['token'] = $request->token;
            $result = $authService->submitResetPasswordForm($data);

            return response()->json([
                'status' => $result['status'],
                'message' => $result['message'],
            ], $result['code']);
        } catch (Exception $e) {
            return response()->json([
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => __('auth.password_change_failed'),
                'error' => $e->getMessage()
            ]);
        }
    }


    //change Password(after login)
    public function changePassword(ChangePasswordRequest $request, AuthServices $userPassword)
    {
        try {
            $changeUserPassword = $request->validated();

            $result = $userPassword->changePassword($changeUserPassword);

            return response()->json([
                'status'  => $result['status'],
                'message' => $result['message']
            ], $result['code']);
        } catch (Exception $e) {
            Log::error('error in change password' . $e->getMessage());
            return response()->json([
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ]);
        }
    }


    public function getOrgList(AuthServices $getOrgList)
    {

        try {
            $result = $getOrgList->getOrgList();

            if (!$result['status']) {
                return response()->json([
                    'status'  => $result['status'],
                    'message' => $result['message'],
                ], $result['code']);
            }
            return response()->json([
                'status'  => $result['status'],
                'data'        => $result['data'],
                'message' => $result['message'],
            ], $result['code']);
        } catch (Throwable $e) {
            Log::error('error in get org List' . $e->getMessage());
            return response()->json([
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ]);
        }
    }


    public function createOrg(AuthServices $orgcreation, Request $request)
    {
        try {
            $validated = $request->validate([
                "org_name" => "required|string"
            ]);

            $result = $orgcreation->createOrg($validated);
            return response()->json([
                'status'  => $result['status'],
                'message' => $result['message'],
            ], $result['code']);
        } catch (Throwable $e) {
            Log::error('error in create organizations' . $e->getMessage());
            return response()->json([
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ]);
        }
    }


    public function validateAuthToken(Request $request, AuthServices $authServices)
    {
        try {
            $response = $authServices->validateAuthToken($request);


            if ($response['status']) {
                return response()->json([
                    'status'  => $response['status'],
                    'message' => $response['message'],
                    'user'   => $response['user']
                ], $response['code']);
            }

            return response()->json([
                'status'  => $response['status'],
                'message' => $response['message'],
            ], $response['code']);
        } catch (Throwable $e) {

            Log::error('Error in validateAuthToken', ['message' => $e->getMessage()]);

            return response()->json([
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
            ], Constants::SERVER_ERROR);

        }
    }


    //resend verify email
    public function resendVerificationEmail(Request $request, AuthServices $authServices)
    {
        try {

            $validatedData = $request->validate([
                'email' => 'required|email',
            ]);

            $response = $authServices->resendVerificationEmail($validatedData);

            return response()->json([
                'status'  => $response['status'],
                'message' => $response['message'],
            ], $response['code']);


        } catch (Throwable $e) {

            Log::error('Error in resend verification email', ['message' => $e->getMessage()]);

            return response()->json([
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
            ], Constants::SERVER_ERROR);

            
        }
    }
}

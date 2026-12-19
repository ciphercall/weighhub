<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Support\ApiErrorResponse;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'max:50'],
        ]);

        if ($validator->fails()) {
            return ApiErrorResponse::make(422, 'Please check the required login fields.', $validator->errors()->toArray());
        }

        $login = $validator->validated()['login'];
        $loginField = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        try {
            $token = JWTAuth::attempt([
                $loginField => $login,
                'password' => $validator->validated()['password'],
            ]);
        } catch (JWTException $exception) {
            return ApiErrorResponse::make(500, 'The server could not create an access token. Please try again.');
        }

        if (! $token) {
            return ApiErrorResponse::make(401, 'The username/email or password is incorrect.');
        }

        $user = JWTAuth::setToken($token)->authenticate();

        if (! $user || (int) $user->status !== 1 || (bool) $user->isBanned) {
            try {
                JWTAuth::setToken($token)->invalidate();
            } catch (JWTException $exception) {
                // The token is never returned for an inactive account.
            }

            return ApiErrorResponse::make(
                403,
                $user && (bool) $user->isBanned
                    ? 'This account is not available.'
                    : 'This account is inactive.'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'access_token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => (int) config('jwt.ttl', 60) * 60,
                'user' => $this->userPayload($user),
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = JWTAuth::parseToken()->authenticate();

        if (! $user) {
            return ApiErrorResponse::make(401, 'The authenticated account could not be found.');
        }

        return response()->json([
            'success' => true,
            'data' => ['user' => $this->userPayload($user)],
        ]);
    }

    public function logout(Request $request)
    {
        try {
            JWTAuth::parseToken()->invalidate();
        } catch (JWTException $exception) {
            return ApiErrorResponse::make(401, 'The access token is missing, invalid, or already expired.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    private function userPayload($user): array
    {
        return [
            'id' => $user->getKey(),
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
        ];
    }
}

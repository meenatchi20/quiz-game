<?php

namespace App\Services;

use Throwable;
use Exception;

use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Crypt;

use App\Models\CommonModel;
use App\Models\AuthToken;
use App\Models\EmailVerify;
use App\Support\Constants;


use App\Jobs\VerifyEmailJob;


class CommonService
{

    //check if the given column name is found
    public function findRecord($table, $conditions)
    {
        return DB::connection('mysql')->table($table)->where($conditions)->first();
    }

    //delete the record after the token used
    public function deleteRecord($table, $conditions)
    {
        return DB::connection('mysql')->table($table)->where($conditions)->delete();
    }

    //update or insert(reset password table)
    public function updateOrInsert($table, $conditions, $values)
    {

        return DB::connection('mysql')->table($table)->updateOrInsert($conditions, $values);
    }

    //update table 
    function updateTable($table, $where, $updateData, $connection = 'mysql')
    {
        return DB::connection($connection)
            ->table($table)
            ->where($where)
            ->update($updateData);
    }

    function getRecord($table, $where, $connection = 'mysql')
    {
        $query = DB::connection($connection)->table($table);

        // Apply all where conditions dynamically
        foreach ($where as $column => $value) {
            $query->where($column, $value);
        }

        return $query->first();
    }


    //send verify mail link
    public function sendVerifyEmail($data, $verificationLink)
    {
        $template = EmailVerify::findBy('key', 'verify_email');

        //replace the value 
        $bodyContent = str_replace(
            ['{{name}}', '{{verification_link}}'],
            [$data['name'], $verificationLink],
            $template->body
        );

        // Send email
        $this->sendCustomEmail($data['email'], $template->subject,  $bodyContent, null, null);
    }

    //send reset password  link email
    public function sendForgotPasswordEmail($data, $resetPasswordLink)
    {
        $template = EmailVerify::findBy('key', 'password_reset');

        $bodyContent = str_replace('{{reset_link}}', $resetPasswordLink, $template->body);

        // Send email
        $this->sendCustomEmail($data['email'], $template->subject,  $bodyContent, null, null);
    }

    // sent invite user email 
    public function sendInviteUserEmail($data, $inviteLink)
    {
        $template = EmailVerify::findBy('key', 'user_invite');

        if (!$template) {
            return false;
        }

        //replace the value 
        $bodyContent = str_replace(
            ['{{invitee_name}}', '{{invite_link}}', '{{org_name}}', '{{inviter_name}}'],
            [$data['name'], $inviteLink, $data['org_name'], $data['inviter_name']],
            $template->body
        );

        $this->sendCustomEmail($data['email'], $template->subject,  $bodyContent, null, null);
    }


    //sendCustomEmail
    public function sendCustomEmail($toEmail,  $subject,  $bodyContent, $cc = null, $bcc = null)
    {
        Mail::send([], [], function ($message) use ($toEmail, $subject, $bodyContent, $cc, $bcc) {
            $message->to($toEmail)
                ->subject($subject)
                ->html($bodyContent);

            if (!empty($cc)) {
                $message->cc($cc);
            }

            if (!empty($bcc)) {
                $message->bcc($bcc);
            }
        });
    }


    //generate name for trim amd str lowercase
    public function generateName($value)
    {
        try {

            $displayName  = strtolower($value);
            $sterilizedDisplayName = preg_replace('/[^a-z0-9]+/', '_', $displayName); //only accept letters and
            $generatedName   = trim($sterilizedDisplayName, '_'); //student address => student_address

            return $generatedName;
        } catch (Throwable $e) {
            Log::error('error in gereate module name', ['generateModuleName' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }




    //generate auto number
    public function generateAutoNumber($moduleName)
    {
        $tableName = $moduleName;

        $common = new CommonModel();
        $common->setTableName($tableName);

        // Get initials
        $initials = '';
        foreach (explode('_', trim($moduleName)) as $word) {
            if (!empty($word)) {
                $initials .= strtoupper(substr($word, Constants::BOOLEAN_FALSE_VALUE, Constants::BOOLEAN_TRUE_VALUE));
            }
        }

        // Get last record
        $lastRecord = $common->orderBy('id', 'desc')->first();

        $number = Constants::AUTONUMBER; // starting point

        if ($lastRecord && preg_match('/(\d+)$/', $lastRecord->auto_number, $matches)) {
            $number = intval($matches[1]) + Constants::BOOLEAN_TRUE_VALUE;
        }

        return $initials . $number;
    }



    //get status value(1 => active, 0 => inactive)
    public function getStatusValue($status)
    {
        try {
            return $status === Constants::TRUE ? 'active' : 'inactive';
        } catch (Throwable $e) {
            Log::error('error in get status value ', ['get status value record' => $e->getMessage(), 'line' => $e->getLine()]);
        }
    }



    //return error message
    public function error($msg, $code)
    {
        return ['status' => Constants::BOOLEAN_FALSE_VALUE, 'message' => $msg, 'code' => $code];
    }

    //return success message
    public function successMessage($msg, $code)
    {
        return ['status' => Constants::BOOLEAN_TRUE_VALUE, 'message' => $msg, 'code' => $code];
    }

    //error json response 
    public function errorResponse($msg,  $code)
    {
        return response()->json([
            'status'  => Constants::BOOLEAN_FALSE_VALUE,
            'message' => $msg,
            // 'code'    => $code,
        ], $code);
    }

    //sucess json response with data
    public function successResponse($status = Constants::BOOLEAN_TRUE_VALUE, $msg = 'Success', $data = [], $code = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $msg,
            'data'    => $data
        ], $code);
    }


    //sucess json response
    public function successResponseMsg($status = Constants::BOOLEAN_TRUE_VALUE, $msg = 'Success', $code = 200)
    {
        return response()->json([
            'status'  => $status,
            'message' => $msg
        ], $code);
    }

    // Generate random token
    public function generateToken()
    {
        return Str::random(Constants::RANDOM_TOKEN);
    }


    //Invite Auth Token
    public function createAuthToken($userId, $expireTime = null,)
    {

        // Revoke previous active tokens    
        $existingToken = AuthToken::where('user_id', $userId)->whereNull('revoked_at')->first();

        $token = $this->generateToken();

        if ($existingToken) {

            $existingToken->update([
                'token'      => $token,
                'expires_at' => Carbon::now()->addDays(Constants::TOKEN_ADD_MINUTES),
                'revoked_at' => null,
            ]);

            return $token;
        }


        AuthToken::create([
            'user_id'    => $userId,
            'token'      => $token,
            'expires_at' => Carbon::now()->addDays(Constants::TOKEN_ADD_MINUTES),
            'revoked_at' => null,
        ]);

        return $token;
    }


    // Generate encrypted link
    public function buildVerificationLink($path, $token)
    {
        $encryptedToken = Crypt::encryptString($token);

        $frontendUrl = rtrim(env('FRONTEND_URL'), '/');
        return $frontendUrl . $path . '?token=' . $encryptedToken;

        // return url("$path?token=" . $encryptedToken);
    }

    // Dispatch email job
    public function sendVerificationMail($data, $link, $type)
    {
        VerifyEmailJob::dispatch($data, $link, $type);
    }

    //generate uuid
    public function generateUuid()
    {
        return Str::uuid()->toString();
    }

    //update status when record is deleted
    public function update($module)
    {
        $module->update([
            'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
            'status'     => Constants::BOOLEAN_FALSE_VALUE
        ]);

        return true;
    }


    //get user details
    public function getUser()
    {
        $user = Auth::user();
        return $user;
    }

    //display name check
    public function uniqueDisplayNameCheck($display_name, $model)
    {
        try {

            $exists = $model::where('display_name', $display_name)->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);

            //check if the display is already exists
            if ($exists->exists()) {
                return $this->error('The Display name ' . "{$display_name} " . __('auth.already_exists_error'), Constants::FORBIDDEN);
            }

            return null;
        } catch (Throwable $e) {
            Log::error('display_name error', ['display_name' => $e->getMessage(), 'line' => $e->getLine()]);
            // throw new Exception("display name error");     
        }
    }
}

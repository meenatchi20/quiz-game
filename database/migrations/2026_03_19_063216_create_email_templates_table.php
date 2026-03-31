<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('key')->unique();
            $table->string('subject');
            $table->longText('body');
            $table->timestamps();
        });


        // Insert default templates
        DB::table('email_templates')->insert([
            [
                'uuid'    => Str::uuid()->toString(),
                'key'     => 'verify_email',
                'subject' => 'Verify Your Email',
                'body'    => "
                    Hi {{name}},<br><br>
                    Please verify your email by clicking the link below:<br>
                    <a href='{{verification_link}}'>Verify Email</a><br><br>
                    This link will expire in 30 minutes.<br><br>
                ",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid'    => Str::uuid()->toString(),
                'key'     => 'password_reset',
                'subject' => 'Reset Your Password',
                'body'    => "
                    You requested to reset your password. Click the link below to reset it:<br>
                    <a href='{{reset_link}}'>Reset Password</a><br><br>
                    If you did not request a password reset, please ignore this email.<br><br>
                    Regards,<br>Your App Team
                ",
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'uuid'    => Str::uuid()->toString(),
                'key'     => 'user_invite',
                'subject' => 'User Invitation',
                'body'    => "
                   You’ve been invited to join {{org_name}}.<br><br>

                    Hello {{invitee_name}},<br>
                    {{inviter_name}} has invited you to join {{org_name}}.<br><br>

                    Click the link below to accept your invitation and set up your account:<br>
                    <a href='{{invite_link}}'>Accept Invitation</a><br><br>

                    This link will expire in 12 hours.<br><br>

                    If you were not expecting this invitation, please ignore this email.<br><br>

                    Regards,<br>{{org_name}} Team

                ",
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};

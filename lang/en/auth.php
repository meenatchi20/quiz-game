<?php

return [

    // Authentication Messages

    'login_success'          => 'Login successful.',
    'login_failed'           => 'Login failed. Invalid credentials provided.',
    'invalid_credentials'    => 'Invalid credentials provided.',
    'login_attempts_error'   => 'Too many failed attempts. Try again after 5 minutes.',
    'logout_success'         => 'Successfully logged out.',
    'logout_failed'          => 'Logout failed.',
    'email_error'            => 'Email not found.',

    //Signup & Invitation Messages
    'signup_success'          => 'User and organization registered successfully. Please check your email and verify it.',
    'signup_failed'           => 'Registration failed. Please try again later.',
    'invite_sent_success'     => 'User invite sent successfully.',
    'invite_sent_failed'      => 'User invite failed. Please try again later.',
    'invite_verified_success' => 'Invitation verified and account created successfully.',
    'email_verified_success'  => 'Email verified successfully and organization database created.',
    'org_user_exist'          => 'Your Invited User is already in organization',
    'portal_user_exist'       => 'Your Invited User is already in portal',
    'user_exist'              => 'You already have an account. Please log in and create an organization.',
    'org_success'             => 'Organization and database created successfully.',
    'user_not_found'          => 'User Not Found',
    

    //Token & Authorization Messages
    'token_required'         => 'Token is required.',
    'token_invalid'          => 'Invalid token.',
    'token_expired'          => 'Token has expired.',
    'org_token_expired'      => 'Org Token has expired.',
    'portal_token_expired'   => 'Portal Token has expired.',
    'token_not_found'        => 'Token not found',
    'token_revoked'          => 'Token revoked',
    'token_valid'            => 'Token valid',
    'token_email_error'      => 'Invalid token or email.',
    'org_token_invalid'      => 'The provided org_token is invalid.',
    'portal_token_invalid'   => 'The provided portal_token is invalid.',
    'unauthorized_error'     => 'Unauthorized.',
    'forbidden_error'        => 'Not authorized to perform this action.',
    'organizations_not_found' => 'Login successful, but no active organizations assigned.',
    'organizations_not_found_error' => 'organizations not found.',

    // Password & Reset Messages
    'password_reset_link_sent'   => 'Password reset link sent to :email.',
    'password_reset_success'     => 'Password updated successfully.',
    'password_change_incorrect'  => 'Current password is incorrect.',
    'password_change_success'    => 'Password changed successfully.',
    'password_change_failed'     => 'Failed to change password.',

    'uuid_invalid_error'         => 'Invalid UUID',
    'record_not_found'           => 'Record Not Found',

    //General Errors
    'server_error'             => 'Server error. Please try again later.',
    'no_data_provided'         => 'No data provided. Please send at least one record.',
    'not_authorized'           => 'You are not authorized to access this record',

    'data_fetch'               => 'Data fetched successfully',

    //documents and comments 
    'create'           =>  ':name created successfully',
    'update'           =>  ':name updated successfully',
    'delete'           =>  ':name deleted successfully',

    //verification email send message
    'verification_mail_resent' => 'Verification email has been sent successfully.',
    'verification_mail_failed' => 'Unable to send verification email. Please try again later.',
    'already_verified'         => 'Your email address is already verified.',
    'invite_resent_success' => 'Invitation email has been resent successfully.',
    'invite_resent_failed'  => 'Unable to resend invitation email.',




    //Quizz
    'quiz_not_found' => 'Quizz not found',
    'already_exists_error' => 'already exist',

];

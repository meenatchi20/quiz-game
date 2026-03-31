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

    // Module Messages
    'module_create_success'      => 'Module created successfully.',
    'module_update_success'      => 'Module updated successfully.',
    'module_delete_success'      => ':name deleted successfully.',
    'module_already_deleted'     => ':name is already deleted.',
    'module_not_found_error'     => 'Module does not exist',
    'module_fetch_success'       => 'Module list fetched successfully.',
    'section_add_success'        => ':name added successfully.',
    'section_not_found_error'    => 'Section does not exist.',
    'column_update_success'      => 'Column updated successfully.',
    'column_not_found_error'     => 'Column not found.',
    'field_delete'               => 'Field Deleted successfully',
    'already_exists_error'       => 'Already exists.',
    'column_unknown_error'       => ':name does not exist.',
    'field_create_success'       => 'Field created successfully.',
    'module_data_create_success' => 'Data created successfully.',
    'module_data_fetch_success'  => 'Module data fetched successfully.',
    'no_update_fields_error'     => 'No fields provided for update.',
    'no_record_updated_error'    => 'No records were updated.',
    'no_record_deleted_error'    => 'No records were deleted.',
    'module_data_update_success' => 'Data updated successfully.',
    'record_soft_delete_success' => 'Record soft deleted successfully.',
    'uuid_invalid_error'         => 'Invalid UUID',
    'invalid_dropDown'           => 'Invalid drop down value',
    'record_not_found'           => 'Record Not Found',
    'module_comment_success'     => 'Comment added, updated, or deleted successfully.',
    'subform_not_found'          => 'No Subform Module under this Module UUID',
    'subform_list_success'       => 'Subform list retrieved successfully.',
    'section_without_fields'     => 'Cannot create section: at least one field is required.',
    'field_fetch'                => 'Fields Fetch Successfully',


    'section_create_success' => 'Section created successfully.',
    'section_update_success' => 'Section updated successfully.',
    'section_delete_success' => 'Section deleted successfully.',
    'field_update_success'   => 'Field updated successfully.',
    'field_delete_success'   => 'Field deleted successfully.',
    'not_lookup_field'       => 'This field is not a lookup or multi-lookup type.',
    'Company_user_list'      => 'Company user list fetched successfully.',
    'parent_record_uuid_error' => 'parent record uuid is required.',

    'dropdown_title_error'     => 'No dropdown title assigned to this field',
    'dropdown_add'             => 'Dropdown values added successfully',
    'dropdown_value_not_found' => 'dropdown List not found',


    //Role & Permission Messages

    'role_permission_fetch_success'  => 'Role permissions fetched successfully.',
    'role_permission_not_found'      => 'Role permissions not found.',
    'role_permission_delete_success' => 'Role permission(s) deleted successfully.',
    'role_permission_update_success' => 'Role permission(s) updated successfully.',
    'role_permission_create_success' => 'Role permission(s) created successfully.',
    'role_permission_no_records'     => 'No matching role permissions found.',
    'role_fetch_success'             => 'Role fetched successfully.',
    'role_not_found'                 => 'Role not found.',
    'role_delete_success'            => 'Role(s) deleted successfully.',
    'role_no_records'                => 'No matching role(s) found.',
    'role_update_success'            => 'Role(s) updated successfully.',
    'role_create_success'            => 'Role(s) created successfully.',
    'record_permission'              => 'You cannot see the record.',
    'trasfer_role_uuid_error'        => 'Transfer role is required when deleting a role',
    'transfer_role_not_found'        => 'Transfer role not found.',
    'super_admin_protection_error'   => 'You cannot modify the Super Admin role.',
    'cannot_update_own_role_permissions'    => 'You are not allowed to modify permissions assigned to your own role.',
    'cannot_update_parent_role_permissions' => 'You cannot modify permissions of the parent role.',
    "restricted_column_for_update"       => ":name cannot be updated for existing records.",
    'one_permission_allowed_error'   => 'Only one permission allowed: read_write, read, or hidden.',

    // field level permission
    'no_field_permission'             => "You don't have permission to access this field.",
    'update_field_permission'         => 'field permission updated  successfully.',
    'update_field_permission_error'   => "You don't have permission to update the field  :name",
    //General Errors

    'server_error'             => 'Server error. Please try again later.',
    'no_data_provided'         => 'No data provided. Please send at least one record.',
    'not_authorized'           => 'You are not authorized to access this record',
    'no_field_permission_error' => 'You do not have permission to view any fields in this module.',
    'field_not_found'          => 'Field Not Found',

    'hide_record'              => 'You cannot see the record',
    'data_fetch'               => 'Data fetched successfully',

    //documents and comments 
    'create'           =>  ':name created successfully',
    'update'           =>  ':name updated successfully',
    'delete'           =>  ':name deleted successfully',

    //validation for insert data
    'invalid_integer'  => 'The :field field must be a valid integer.',
    'invalid_decimal'  => 'The :field field must be a valid decimal number.',
    'invalid_date'     => 'The :field field must be a valid date (YYYY-MM-DD).',
    'invalid_datetime' => 'The :field field must be a valid datetime (YYYY-MM-DD HH:MM:SS).',
    'invalid_email'    => 'The :field field must be a valid email address.',
    'invalid_url'      => 'The :field field must be a valid website',

    'invaild_uuid'             => 'Invalid module UUID',
    'no_activity_log_found'    => 'No activity logs found',
    'activity_log_error'       => 'Error fetching activity logs.',
    'activity_log_success'     => 'Activity logs fetched successfully',
    'failed_to_fetch_logs'     => 'Failed to fetch logs',
    'drop_down_selected_err'   => 'No records found for the selected dropdown values.',

    //mail 
    'mail_success_message'     => 'Mail sent successfully',

    //space
    'space_update'      => 'Module space updated successfully',
    'space_delete'      => 'Module space deleted successfully',
    'space_create'      => 'Module space created successfully',
    'space_not_found'   => 'Space is not found',
    'space_delete_without_moodule' => 'Module space deleted successfully & Module not found under this space',
    'user_delete'  => 'user deleted successfully',

    //automation
    'create_automation'      => 'Automation Created Successfully',
    'automation_found_error' => 'Automation Does Not Exist',
    'automation_data'        => 'Automation Data Fetched Successfully',


    //email template
    'email_template' => 'Email Template fetched Successfully',
    'email_template_update' => 'Email Template updated Successfully',
    'email_template_delete' => 'Email template deleted successfully.',
    'email_template_used_in_automation' => 'This email template is currently used in automation and cannot be deleted.',

    //portal
    'Portal_list_success' => 'portal Data Fetched Successfully',
    'self_deletion'       => 'You cannot delete your own account.',
    'only_super_admin_can_delete' => 'Only Super Admin users are allowed to delete users.',

    //group
    'group_create_success'   => 'Group created successfully',
    'group_update_success'   => 'Group updated successfully',
    'group_delete_success'   => 'Group deleted successfully',
    'group_not_found'        => 'Group not found',


    //record level sharing
    'shared_with_id_required' => 'shared with id is required',
    'not_allowed_to_update_own_sharing' => 'You are not allowed to change your own record sharing permissions.',

    //verification email send message
    'verification_mail_resent' => 'Verification email has been sent successfully.',
    'verification_mail_failed' => 'Unable to send verification email. Please try again later.',
    'already_verified'         => 'Your email address is already verified.',
    'invite_resent_success' => 'Invitation email has been resent successfully.',
    'invite_resent_failed'  => 'Unable to resend invitation email.',


    //layout
    'layout_not_found'   => 'Layout Not Found',

    //category
    'category_not_found' => 'Category Not Found',

];

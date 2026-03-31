<?php

namespace App\Services;

use Throwable;
use Exception;

use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Schema\Blueprint;

use App\Models\User;
use App\Models\CommonModel;
use App\Models\AuthToken;
use App\Models\EmailVerify; 
use App\Models\Auth\Organization;
use App\Models\Module\ModuleModel;
use App\Models\Module\CompanyUser;
use App\Models\RolePermission\Role;
use App\Models\Module\ModuleFields;
use App\Models\Module\DropdownList;
use App\Models\Module\DropdownTitle;
use App\Models\Module\ModuleSection;
use App\Models\Auth\OrganizationUser;
use App\Models\DefaultApp\DefaultApp;
use App\Models\UserRole;


use App\Support\Constants;
use database\seeders\DatabaseSeeder;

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


    //update user id to assigned_by if user delete 
    public function updateRecordAssignedBy($tableName, $deletedUserId, $newUserId)
    {
        try {
            $common = new CommonModel();

            // Check column existence first
            if (!Schema::hasColumn($tableName, 'assigned_to')) {
                return true; // nothing to update and skip
            }

            return $common->setTable($tableName)
                ->where('created_by', $deletedUserId)
                ->update(['assigned_to' => $newUserId]);
        } catch (Throwable $e) {
            Log::error('Update Function Error', ['error' => $e->getMessage(), 'line' => $e->getLine()]);
            return false;
        }
    }




    //create user org DB
    public function userOrgDB($organization, $user)
    {

        $dbName = $organization->db_name ?? Str::snake($organization->org_name);
        $dbUser = $organization->db_user;
        $dbPassword = Crypt::decryptString($organization->db_pswd);

        // Create DB 
        DB::connection('mysql')->statement("CREATE DATABASE IF NOT EXISTS `$dbName`");

        // Create user and grant privileges
        DB::connection('mysql')->statement("CREATE USER IF NOT EXISTS '$dbUser'@'localhost' IDENTIFIED BY '$dbPassword'");
        DB::connection('mysql')->statement("GRANT ALL PRIVILEGES ON `$dbName`.* TO '$dbUser'@'localhost'");
        DB::connection('mysql')->statement("FLUSH PRIVILEGES");

        $this->databaseConfigure($organization);

        DB::purge(Constants::TENANT);
        DB::reconnect(Constants::TENANT);

        config::set('database.connections.tenant', ['seed_user_id' => $user]);

        try {

            // Run migrations
            Artisan::call('migrate', [
                '--database' => Constants::TENANT,
                '--path' => 'core/database/migrations/platform/tenant',
                '--force'    => true,
            ]);

            //run tenent table migration seeder
            Artisan::call('db:seed', [
                '--database' => Constants::TENANT,
                '--class'    => DatabaseSeeder::class,
                '--force'    => true,
            ]);
        } catch (Exception $e) {
            Log::error(Constants::TENANT . "DB creation failed: " . $e->getMessage());
        }
    }

    // Configure tenant database connection
    public function databaseConfigure($organization)
    {

        Config::set('database.connections.tenant', [
            'driver'   => 'mysql',
            'host'     => config('database.connections.mysql.host'),
            'port'     => config('database.connections.mysql.port'),
            'database' => $organization->db_name,
            'username' => $organization->db_user,
            'password' => Crypt::decryptString($organization->db_pswd)
        ]);

        // Clear any previous connection
        DB::purge(Constants::TENANT);

        // Reconnect with the new DB nam
        DB::reconnect(Constants::TENANT);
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


    //add fields
    public function addFields(Blueprint $table, $allFields)
    {
        try {

            foreach ($allFields as $field) {
                $fieldName    = is_array($field) ? $field['field_name'] : $field->field_name;
                $fieldType    = is_array($field) ? $field['data_type'] : $field->data_type;
                $maxLength    = is_array($field) ? $field['max_length'] : $field->max_length;
                $isMandatory  = is_array($field) ? $field['is_mandatory'] : $field->is_mandatory;
                $uiType       = is_array($field) ? ($field['ui_type'] ?? null) : ($field->ui_type ?? null);
                $lookUp       = is_array($field) ? $field['lookup_mb_uuid'] : $field->lookup_mb_uuid;


                if ($uiType === Constants::DROPDOWN) {
                    $table->unsignedBigInteger($fieldName)->nullable(!$isMandatory);
                    $table->foreign($fieldName)->references('id')->on('dropdown_list')->cascadeOnDelete();
                    continue;
                }

                if ($uiType === Constants::FILE) {
                    $table->json($fieldName)->nullable(!$isMandatory); // stored file path
                    continue;
                }

                if ($uiType === Constants::EMAIL) {
                    $table->string($fieldName, $maxLength ?? Constants::MAXLENGTH)->nullable(!$isMandatory)->unique();
                    continue;
                }

                if ($uiType === Constants::USERLOOKUP) {
                    $table->unsignedBigInteger($fieldName)->nullable(!$isMandatory);
                    $table->foreign($fieldName)->references('id')->on('company_users')->cascadeOnDelete();
                    continue;
                }

                if ($uiType === Constants::MULTILOOKUP || $uiType === Constants::MULTI_USER_LOOKUP) {
                    $table->json($fieldName)->nullable(!$isMandatory);
                    continue;
                }

                if ($uiType === Constants::RICHTEXT) {
                    $table->longText($fieldName)->nullable(!$isMandatory);

                    continue;
                }

                //lookup field
                if ($uiType === Constants::LOOKUP) {
                    if (!empty($lookUp)) {

                        $lookUpModule = $this->getModuleNameByUuid($lookUp);  // Get the module details using the UUID

                        if ($lookUpModule) {
                            $moduleName = $lookUpModule->module_name;

                            // Add lookup column
                            $table->unsignedBigInteger($fieldName)->nullable(!$isMandatory);

                            // Add foreign key constraint
                            $table->foreign($fieldName)->references('id')->on($moduleName)->cascadeOnDelete(); // reference the module's main table                   
                        }
                    }
                    continue;
                }

                if ($uiType === Constants::STRINGS  || $uiType === Constants::WEBSITE) {
                    $table->string($fieldName, $maxLength ?? Constants::MAXLENGTH)->nullable(!$isMandatory);

                    continue;
                }

                if (
                    $uiType === Constants::NUMBER || $uiType === Constants::MULTIDROPDOWN ||
                    $uiType === Constants::CHECKBOX
                ) {
                    $table->integer($fieldName)->nullable(!$isMandatory);
                    continue;
                }

                if ($uiType === Constants::DECIMAL) {
                    $table->decimal($fieldName, $maxLength ?? 10, 2)->nullable(!$isMandatory); // total=10, places=2
                    continue;
                }

                if ($uiType === Constants::DATE) {
                    $table->date($fieldName)->nullable(!$isMandatory);
                    continue;
                }

                if ($uiType === Constants::DATETIME) {
                    $table->dateTime($fieldName)->nullable(!$isMandatory);
                    continue;
                }

                if ($uiType === Constants::TEXTAREA) {
                    $table->text($fieldName)->nullable(!$isMandatory);
                    continue;
                }
            }
        } catch (Throwable $e) {
            Log::error('create module table fields', ['fields' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }


    //create base columns
    public function addBaseColumns(Blueprint $table)
    {
        $table->boolean('status')->default(Constants::BOOLEAN_TRUE_VALUE);
        $table->unsignedBigInteger('created_by')->nullable();
        $table->unsignedBigInteger('updated_by')->nullable();
        $table->unsignedBigInteger('portal_user')->nullable();
        $table->timestamps();
        $table->boolean('is_deleted')->default(Constants::BOOLEAN_FALSE_VALUE);
    }

    //create module table
    public function createModuleTable($moduleName, $fields)
    {
        try {

            //create the table
            Schema::connection(Constants::TENANT)->create($moduleName, function (Blueprint $table) use ($fields, $moduleName) {

                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('auto_number')->unique()->nullable();
                $this->addFields($table, $fields);
                $this->addBaseColumns($table);
            });
        } catch (Throwable $e) {
            Log::error('create module table', ['table' => $e->getMessage(), 'line' => $e->getLine()]);

            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }


    public function createMultiDropDownTable($moduleName)
    {
        try {

            //craete table name
            $multiDropDown = "mb_{$moduleName}_multi_dropdown_list";

            if (!Schema::connection(Constants::TENANT)->hasTable($multiDropDown)) {
                Schema::connection(Constants::TENANT)->create($multiDropDown, function (Blueprint $table)
                use ($moduleName) {
                    $table->id();
                    $table->uuid('uuid')->unique();

                    //FK to module
                    $table->unsignedBigInteger("{$moduleName}_id");

                    // FK to dropdown_list
                    $table->unsignedBigInteger('dropdown_id');
                    $this->addBaseColumns($table);

                    $table->foreign("{$moduleName}_id", "{$moduleName}_fk")->references('id')->on($moduleName)->onDelete('cascade');

                    $table->foreign('dropdown_id', "dropdown_fk_{$moduleName}")->references('id')->on('dropdown_list')->onDelete('cascade');
                });
            }
        } catch (Throwable $e) {
            Log::error('create multidropdown table', ['table' => $e->getMessage(), 'line' => $e->getLine()]);

            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //module document table and comments table creation
    public function  moduleCommentsTableCreation($moduleName)
    {
        try {
            //craete table name
            $comments = "{$moduleName}_comments";
            if (!Schema::connection(Constants::TENANT)->hasTable($comments)) {
                Schema::connection(Constants::TENANT)->create($comments, function (Blueprint $table) use ($moduleName) {
                    $table->id();
                    $table->uuid('uuid')->unique();
                    $table->unsignedBigInteger("{$moduleName}_id");
                    $table->longText('comments');
                    $this->addBaseColumns($table);
                    $table->foreign("{$moduleName}_id")->references('id')->on($moduleName)->onDelete('cascade');
                });
            }
        } catch (Throwable $e) {
            Log::error('create comments table', ['table' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //module document table and comments table creation
    public function  moduleDocumentsTableCreation($moduleName)
    {
        try {
            //craete table name
            $documents = "{$moduleName}_documents";
            if (!Schema::connection(Constants::TENANT)->hasTable($documents)) {
                Schema::connection(Constants::TENANT)->create($documents, function (Blueprint $table) use ($moduleName) {
                    $table->id();
                    $table->uuid('uuid')->unique();
                    $table->unsignedBigInteger("{$moduleName}_id");
                    $table->json('documents');
                    $this->addBaseColumns($table);
                    $table->foreign("{$moduleName}_id")->references('id')->on($moduleName)->onDelete('cascade');
                });
            }
        } catch (Throwable $e) {
            Log::error('create document table', ['document table' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //module fields permission table 
    public function  moduleFieldsPermissionTable($moduleName)
    {
        try {
            //craete table name
            $fieldPermission = "{$moduleName}_field_permission";
            if (!Schema::connection(Constants::TENANT)->hasTable($fieldPermission)) {
                Schema::connection(Constants::TENANT)->create($fieldPermission, function (Blueprint $table) {
                    $table->id();
                    $table->uuid('uuid')->unique();
                    $table->unsignedBigInteger('field_id');
                    $table->unsignedBigInteger('role_id');
                    $table->boolean('read_write')->default(Constants::BOOLEAN_FALSE_VALUE);
                    $table->boolean('read')->default(Constants::BOOLEAN_FALSE_VALUE);
                    $table->boolean('hidden')->default(Constants::BOOLEAN_FALSE_VALUE);
                    $table->boolean('public')->default(Constants::BOOLEAN_FALSE_VALUE);
                    $this->addBaseColumns($table);

                    $table->foreign('field_id')->references('id')->on('pf_fields')->onDelete('cascade');
                    $table->foreign('role_id')->references('role_id')->on('roles')->onDelete('cascade');
                });
            }
        } catch (Throwable $e) {
            Log::error('create fieldd permission table', ['table' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    // validate field permission input 
    public function validateExclusivePermission($permission)
    {
        $count = 0;

        if (!empty($permission['read_write'])) $count++;
        if (!empty($permission['read'])) $count++;
        if (!empty($permission['hidden'])) $count++;

        // Only one must be 1
        if ($count !== 1) {
            return $this->error(__('auth.one_permission_allowed_error'), Constants::BOOLEAN_FALSE_VALUE);
        }
    }

    //seed field permission to superAdmin set defult value to true 
    public function seedFieldPermissions($moduleName, $fields, $roleId = null, $parentRoleId = null, $context = null)
    {
        try {

            $tableName = "{$moduleName}_field_permission";
            $common = new CommonModel();

            if (!empty($parentRoleId)) {
                foreach ($fields as $field) {

                    // parent permission
                    $parentFP = $common->setTableName($tableName)
                        ->where('role_id', $parentRoleId)
                        ->where('field_id', $field->id)
                        ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                        ->first();


                    $this->validateExclusivePermission([
                        'read_write' => $parentFP->read_write ?? 0,
                        'read'       => $parentFP->read ?? 0,
                        'hidden'     => $parentFP->hidden ?? 0,
                        'public'     => $parentFP->public ?? 0,
                    ]);

                    if ($parentFP) {
                        $common->setTableName($tableName)->create([
                            'uuid'       => $this->generateUuid(),
                            'field_id'   => $field->id,
                            'role_id'    => $roleId,
                            'read_write' => $parentFP->read_write,
                            'read'       => $parentFP->read,
                            'hidden'     => $parentFP->hidden,
                            'public'     => $parentFP->public,
                            'created_at' => now()
                        ]);
                    }
                }
                return;
            }

            $roles = Role::where(Constants::IS_DELETED, Constants::BOOLEAN_FALSE_VALUE);

            if ($roleId) {
                $roles->where('role_id', $roleId);
            }

            $roles = $roles->get();

            foreach ($fields as $field) {


                foreach ($roles as $role) {

                    $isReadWrite =
                        $role->name === Constants::SUPER_ADMIN
                        || $field->is_important == Constants::BOOLEAN_TRUE_VALUE
                        || $field->is_mandatory == Constants::BOOLEAN_TRUE_VALUE;

                    $common->setTableName($tableName)->create([
                        'uuid'       => Str::uuid(),
                        'field_id'   => $field->id,
                        'role_id'    => $role->role_id,
                        'read_write' => $isReadWrite ? Constants::BOOLEAN_TRUE_VALUE : Constants::BOOLEAN_FALSE_VALUE,
                        'read'       => Constants::BOOLEAN_FALSE_VALUE,
                        'hidden'     => Constants::BOOLEAN_FALSE_VALUE,
                        'public'     => Constants::BOOLEAN_FALSE_VALUE // default hidden false
                    ]);
                }
            }
        } catch (Throwable $e) {
            Log::error('Error in seeding fields data',  ['error_message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
        }
    }


    //gate check for role permission
    public function check($permission, $action, $role = null)
    {
        $user = Auth::guard('portal')->user() ?? Auth::user();
        if ($user) {
            if (Gate::forUser($user)->denies(Constants::GATE_NAME, [$permission, $action, $role])) {
                return $this->error(__('auth.forbidden_error') . " {$action} {$permission}", Constants::FORBIDDEN);
            }
        }

        return null;
    }


    //create module data
    public function createModuleData($spaceId, $table, $displayName, $parentId, $moduleType, $visibility_type, $isDefault = null)
    {
        try {

            $module = ModuleModel::create([
                'uuid'         => $this->generateUuid(),
                'space_id'     => $spaceId ?? null,
                'module_name'  => $table,
                'display_name' => $displayName,
                'mb_parent_id' => $parentId ?? null,
                'is_default'    => $isDefault ?? false,
                'module_type'  => $moduleType,
                'visibility_type' => $visibility_type,
                'created_at'   => now(),
                'created_by'   => $this->getCompanyUserId()
            ]);

            return $module;
        } catch (Throwable $e) {
            Log::error('Error in create section', ['add_fields', $e->getMessage(), 'line' => $e->getLine()]);
        }
    }

    //create section
    public function createSectionWithFields($moduleId, $sectionData, $is_setup = false)
    {
        try {

            $mbFields = null;
            $sectionId = null;

            $section = $this->createSection($moduleId, $sectionData['display_name'], $sectionData['section_type'] ?? null, $sectionData['is_default'] ?? null);
            $sectionId = $section->id;
            $mbFields = $sectionData['fields'];

            //create fields data
            foreach ($mbFields as $field) {

                $dropDownTitleId = null;
                if (in_array($field['ui_type'], [Constants::DROPDOWN, Constants::MULTIDROPDOWN, Constants::CHECKBOX])) {

                    if (!empty($field['dropdown_title_uuid'])) { // If dropdown_title_uuid exists 

                        $dropDownTitleId = $this->getdropdownTitleId($field);
                    } elseif (!empty($field['dropdown_title']) && !empty($field['dropdown_values'])) {  // If title + values exist

                        $dropDownTitleId = $this->checkUiType($field);
                    }
                }

                //check uniquness for display name
                $check = $this->uniqueDisplayNameCheck($field['display_name'], ModuleFields::class, $moduleId);

                //display name error check
                if ($check) {
                    return $this->error($check['message'], $check['code']);
                }

                $fieldName = $field['display_name'];

                //check the field name is already exists
                $newName = $this->checkFieldNameExist($fieldName, $moduleId);

                //module fields create
                $insertFields = $this->createModuleFields($moduleId, $sectionId, $newName, $field, $dropDownTitleId, null, $is_setup);

                //insert the field to the pf_fields table
                ModuleFields::create($insertFields);
            }

            return [
                'status'  => Constants::BOOLEAN_TRUE_VALUE,
                'code'    => Constants::SUCCESS,
            ];
        } catch (Throwable $e) {
            Log::error('Error in create section', ['error_message' => $e->getMessage(), 'file' => $e->getFile(), 'line' => $e->getLine()]);
        }
    }

    //get dropdown title id 
    public function getdropdownTitleId($field)
    {
        try {
            if (in_array($field['ui_type'], [Constants::DROPDOWN, Constants::MULTIDROPDOWN, Constants::CHECKBOX])) {
                $dropdown_title_uuid = $field['dropdown_title_uuid'];

                $dropdown_title = DropdownTitle::findBy('uuid', $dropdown_title_uuid);
                $dropdown_title_Id = $dropdown_title->id;
            }

            return $dropdown_title_Id;
        } catch (Throwable $e) {
            Log::error('Error in get dropdown Title', ['dropdown title', $e->getMessage(), 'line' => $e->getLine()]);
        }
    }


    public function createSection($moduleId, $displayName, $sectionType = null, $isDefault = null)
    {
        try {
            $section = ModuleSection::create([
                'uuid'          => $this->generateUuid(),
                'mb_id'         => $moduleId,
                'display_name'  => $displayName,
                'section_name'  => $this->generateName($displayName),
                'section_type'  => $sectionType ?? 'ORGSECTION',
                'is_default'    => $isDefault ?? false,
                'created_at'    => now(),
                'created_by'    => $this->getCompanyUserId()
            ]);

            return $section;
        } catch (Throwable $e) {
            Log::error('Error in create section', [' create section', $e->getMessage(), 'line' => $e->getLine()]);
        }
    }

    //display name check
    public function uniqueDisplayNameCheck($display_name, $model, $moduleId = null, $uuid = null)
    {
        try {

            $exists = $model::where('display_name', $display_name)->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);

            // Check uniqueness for display name                 
            if (!is_null($moduleId)) {
                $exists->where('mb_id', $moduleId); //check module ,field,section display name
            }

            //update when the same uuid display name
            if (!empty($uuid)) {
                $exists->where('uuid', '!=', $uuid);
            }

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

    //soft delete fields
    public function softDeleteFields($field, $tableName, $moduleId)
    {
        try {

            $common = new CommonModel();

            //check if the field is already deleted
            if ($field->is_deleted) {
                return $this->error(__('auth.module_already_deleted', ['name' => 'Column']), Constants::NOT_FOUND);
            }

            $oldName = $field->field_name; //name

            $fieldId = $field->id;

            $baseName = $oldName . '_deleted'; // name_deleted

            $newName  = $baseName;

            $counter  = Constants::COUNT;

            //check if the deleted field name already  exist
            while (ModuleFields::where('mb_id', $moduleId)->where('field_name', $newName)->exists()) {
                $newName = $baseName . '_' . $counter;
                $counter++;
            }

            //change the column name if the is deleted
            DB::afterCommit(function () use ($tableName, $oldName, $newName) {
                if (Schema::hasColumn($tableName, $oldName)) {
                    Schema::table($tableName, function ($table) use ($oldName, $newName) {
                        $table->renameColumn($oldName, $newName);
                    });
                }
            });

            $field->update([
                'field_name' => $newName,
                'status'     => Constants::BOOLEAN_FALSE_VALUE,
                'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
            ]);

            $fieldPermissionTable = "{$tableName}_field_permission";
            $fieldPermission = $common->setTableName($fieldPermissionTable)->where('field_id',  $fieldId)
                ->update([
                    'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
                    'status'     => Constants::BOOLEAN_FALSE_VALUE
                ]);

            // If field is dropdown or multidropdown, also delete dropdown title & list
            if (in_array($field->ui_type, [Constants::DROPDOWN, Constants::MULTIDROPDOWN, Constants::CHECKBOX])) {
                if ($field->drop_down) {

                    // soft delete dropdown title
                    DropdownTitle::where('id', $field->drop_down)->update(['is_deleted' => Constants::TRUE]);

                    // soft delete dropdown list items
                    DropdownList::where('title_id', $field->drop_down)->update(['is_deleted' => Constants::TRUE]);
                }
            }

            return true;
        } catch (Throwable $e) {
            Log::error('delete field error', ['field delete' => $e->getMessage(), 'line' => $e->getLine()]);
        }
    }

    //get table name or module name in a $model array
    public function getModuleTableName($model)
    {
        return $model->module->module_name ?? $model->module_name;
    }


    //create fields
    public function createModuleFields($moduleId, $sectionId = null, $newName, $field, $dropDownTitleId, $existingField = null, $is_setup = false)
    {
        try {

            $displayName = $field['display_name'] ?? null;

            $text = null;
            $uiType = null;
            $checkBox = null;
            $moduleUuid = null;


            if (isset($field['field_uuid'])) {
                $uiType = $existingField->ui_type;
            } else {
                $uiType = strtolower($field['ui_type']);
            }

            if (in_array($uiType, [Constants::DROPDOWN, Constants::LOOKUP, Constants::MULTIDROPDOWN, Constants::USERLOOKUP, Constants::CHECKBOX])) {
                $text = 'integer';
            }


            if (isset($field['lookup_mb_uuid'])) {
                if ($is_setup) {
                    $Module = ModuleModel::findBy('module_name', $this->generateName($field['lookup_mb_uuid']));
                    $moduleUuid = $Module->uuid;
                } else {
                    $moduleUuid = $field['lookup_mb_uuid'];
                }
            }


            //module fields create
            $insertFields = [
                'uuid'              => $existingField->uuid ?? $this->generateUuid(),
                'mb_id'             => $moduleId,
                'section_id'        => $sectionId,
                'field_name'        => $newName ??  $existingField->field_name,
                'display_name'      => $displayName ?? $existingField->display_name,
                'is_mandatory'      => $field['is_mandatory'] ?? $existingField->is_mandatory ?? false,
                'data_type'         => $text ?? $field['data_type'] ?? $existingField->data_type,
                'max_length'        => $field['max_length'] ?? $existingField->max_length ?? null,
                'sort_order'        => $field['sort_order'] ?? $existingField->sort_order ?? null,
                'default_values'    => $field['default_values'] ?? $existingField->default_values ?? null,
                'tooltip'           => $field['tooltip']  ?? $existingField->tooltip ?? null,
                'is_readonly'       => $field['is_readonly'] ?? $existingField->is_readonly ?? false,
                'show_in_list_view' => $field['show_in_list_view'] ?? $existingField->show_in_list_view ?? false,
                'is_default'        => $field['is_default'] ?? $existingField->is_default ?? false,
                'is_important'      => $field['is_important'] ?? $existingField->is_important ?? false,
                'is_module_owner'   => $field['is_module_owner'] ?? $existingField->is_module_owner ?? false,
                'ui_type'           => $uiType ??  null,
                'drop_down'         => $dropDownTitleId ?? $existingField->drop_down ?? null,
                'lookup_mb_uuid'    => $moduleUuid ?? $existingField->lookup_mb_uuid ?? null,
                'field_type'        => $field['field_type'] ?? $existingField->field_type ?? 'ORGFIELD',
                'created_at'        => now(),
                'created_by'        => $this->getCompanyUserId()
            ];

            return $insertFields;
        } catch (Throwable $e) {
            Log::error('create fields', ['fields' => $e->getMessage(), 'line' => $e->getLine()]);

            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //get moduleName uusing
    public function getModuleNameByUuid($uuid)
    {
        try {

            $module = ModuleModel::findBy('uuid', $uuid);

            return $module;
        } catch (Throwable $e) {

            Log::error('get module name using uuid', ['get module name' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    // get moduleWithsections&field
    public function getModuleWithSectionFieldsByUuid($uuid = null, $role = null)
    {
        try {

            $common = new CommonModel();

            if (!$role) {

                $userId = Auth::user()->user_id;

                $companyUser = CompanyUser::findBy('company_user_id',  $userId);

                $role = $companyUser->roles()->first();
            }
            $fieldIds = [];
            if ($uuid) {

                $moduleDetails = ModuleModel::findBy('uuid', $uuid);

                $tableName = $moduleDetails['module_name']; //module table name

                $permissionTable = "{$tableName}_field_permission"; //module field permission

                $permission = $common->setTableName($permissionTable)
                    ->where('role_id', $role->role_id)->where('read_write', 1)
                    ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                    ->get();

                $fieldIds = $permission->pluck('field_id')->toArray();
            }


            $module = ModuleModel::with([
                'sections' => function ($q) use ($uuid, $fieldIds) {
                    $q->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                        ->where('status', Constants::BOOLEAN_TRUE_VALUE)
                        ->where('section_type', 'ORGSECTION')
                        ->with(['fields' => function ($q2) use ($uuid, $fieldIds) {
                            $q2->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                                ->where('status', Constants::BOOLEAN_TRUE_VALUE);

                            if ($uuid && !empty($fieldIds)) {
                                $q2->whereIn('id', $fieldIds);
                            }
                        }]);
                },
                'fields' => function ($q) use ($uuid, $fieldIds) {
                    $q->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                        ->where('status', Constants::BOOLEAN_TRUE_VALUE);
                    if ($uuid && !empty($fieldIds)) {
                        $q->whereIn('id', $fieldIds);
                    }
                }
            ])
                ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                ->where('mb_status', Constants::BOOLEAN_TRUE_VALUE);

            if ($uuid) {
                $module = $module->where('uuid', $uuid)->first(); //single module data
            } else {
                $module = $module->get(); //get all module list
            }

            return $module;
        } catch (Throwable $e) {
            Log::error('get module with section and fields', ['get module name' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    public function getRecordIdByUuid($tableName, $dataUuid)
    {
        try {
            if (empty($tableName) || empty($dataUuid)) {
                return null;
            }

            $common = new CommonModel();
            $common->setTable($tableName);

            $record = $common->where(function ($query) use ($dataUuid) {
                $query->where('uuid', $dataUuid);
            })->select('id')->first();

            return $record->id ?? null;
        } catch (Throwable $e) {
            Log::error('Error in getRecordIdByUuid using CommonModel', [
                'table' => $tableName,
                'uuid'  => $dataUuid,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    //check UiType
    public function checkUiType($field, $existingFields = null)
    {
        try {

            $dropDownTitleId = null;

            $uiType = $field['ui_type'] ??  null;

            // if ui_type == dropdown create a dropdown title and list table
            if ($uiType === Constants::DROPDOWN || $uiType === Constants::MULTIDROPDOWN || $uiType === Constants::CHECKBOX) {
                $dropDownTitle = DropdownTitle::create([
                    'uuid'           => $this->generateUuid(),
                    'dropdown_title' => strtolower($field['dropdown_title']),
                    'created_by'     => $this->getCompanyUserId(),
                    'created_at'     => now()
                ]);

                foreach ($field['dropdown_values'] as $value) {
                    $this->createDropdownList($value, $dropDownTitle->id);
                }

                $dropDownTitleId = $dropDownTitle->id;
                return $dropDownTitleId;
            }

            return null;
        } catch (Throwable $e) {
            Log::error('error in check ui type ', ['ui_type' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //create dropdown value in dropdownlist
    public function createDropdownList($value, $dropDownTitleID = null)
    {

        $displayNameCheck = DropdownList::where('display_label', $value['label'])->where('title_id', $dropDownTitleID)
            ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);

        if ($displayNameCheck->exists()) {
            throw new Exception('The Display name ' . "{$value['label']} " . __('auth.already_exists_error'), Constants::FORBIDDEN);
        }

        $dropDownKey = $this->generateName($value['label']);

        DropdownList::create([
            'uuid'           => $this->generateUuid(),
            'title_id'       => $dropDownTitleID,
            'key_value'      => $dropDownKey,
            'display_label'  => $value['label'],
            'created_by'     => $this->getCompanyUserId(),
            'created_at'     => now()
        ]);
    }


    //the given extra fields added to the module table(main)
    public function addFieldsToTable($moduleId, $newFields)
    {
        try {

            //find and get the module id and name
            $moduleTable = ModuleModel::findBy('id', $moduleId);
            $tableName = $moduleTable->module_name;

            $logss = (Schema::connection(Constants::TENANT)->hasTable($tableName)) ? 'Yes' : 'No';
            // Log::error('logss', ['logss' => $logss]);

            //the crated field added to the module table
            if (Schema::connection(Constants::TENANT)->hasTable($tableName)) {
                Schema::connection(Constants::TENANT)->table($tableName, function (Blueprint $table) use ($newFields) {

                    $this->addFields($table, $newFields);
                });
            }

            return true;
        } catch (Throwable $e) {
            Log::error('error in add fields to the table ', ['addFieldsToTable' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //get company user id
    public function getCompanyUserId()
    {
        try {

            $companyUserId = null;

            //get company_user_id from tenant
            $userId = Auth::user()->user_id ?? null;

            if ($userId) {
                $companyUser = CompanyUser::findBy('company_user_id',  $userId);
                $companyUserId = $companyUser->id ?? null;
            }

            if (!$userId) {
                $superAdmin = Constants::SUPER_ADMIN;
                $role = Role::findBy('name', $superAdmin);
                if ($role) {
                    $userRole = UserRole::findBy('role_id', $role->role_id);
                    $companyUserId = $userRole->user_id ?? null;
                } else {
                    $companyUserId =  null;
                }
            }

            return $companyUserId;
        } catch (Throwable $e) {
            Log::error('error in get company user id', ['company user id' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //get drop down value
    public function getUiTypeValue($field, $moduleData, $uuid = null)
    {
        try {

            $common = new CommonModel();
            $fieldName = $field->field_name;

            //get drop down value
            if ($field->ui_type === Constants::DROPDOWN) {

                $dropDownValue = DropdownList::find($moduleData->$fieldName);

                if (!empty($dropDownValue)) {
                    $moduleData->$fieldName = [
                        ['uuid'  => $dropDownValue->uuid, 'value' => $dropDownValue->display_label]
                    ];
                }
            } else if ($field->ui_type === Constants::LOOKUP || $field->ui_type === Constants::MULTILOOKUP) {

                //get lookup module name
                $module = $this->getModuleNameByUuid($field->lookup_mb_uuid);
                $lookupTable = $module->module_name;

                //get important fields
                $importantFields = ModuleFields::where('mb_id', $module->id)->where('is_important', Constants::BOOLEAN_TRUE_VALUE)->pluck('field_name');

                $lookupIds = $field->ui_type === Constants::MULTILOOKUP ? json_decode($moduleData->$fieldName) : [$moduleData->$fieldName];

                //get module record using id
                $records = $common->setTableName($lookupTable)->whereIn('id', $lookupIds)->get();

                if (!empty($records)) {
                    $moduleData->$fieldName = $records->map(function ($record) use ($importantFields) {
                        foreach ($importantFields as $fields) {
                            if (isset($record->$fields)) {
                                return [
                                    'uuid' => $record->uuid,
                                    'value' => $record->$fields
                                ];
                            }
                        }
                        return null;
                    })->values()->toArray();
                }
            } else if ($field->ui_type === Constants::MULTIDROPDOWN || $field->ui_type === Constants::CHECKBOX) {

                //get multi dropdown mapping table module name
                $module = $this->getModuleNameByUuid($uuid);

                $moduleName = $module->module_name;
                $dropDownValue = [];

                //mapping table
                $mappingTable = "mb_{$moduleName}_multi_dropdown_list";

                $dropDownValuePair = $common->setTableName($mappingTable)
                    ->join('dropdown_list', "{$mappingTable}.dropdown_id", '=', 'dropdown_list.id')
                    ->where("{$mappingTable}.{$moduleName}_id", $moduleData->id)
                    ->where('dropdown_list.title_id', $field->drop_down)
                    ->select('dropdown_list.uuid', 'dropdown_list.display_label')
                    ->get();

                if (!empty($dropDownValuePair)) {
                    $moduleData->$fieldName = $dropDownValuePair->map(function ($item) {
                        return [
                            'uuid' => $item->uuid,
                            'value' => $item->display_label,
                        ];
                    })->toArray();
                }
            } else if ($field->ui_type === Constants::USERLOOKUP) {

                //get user for user lookup
                $companyUser = CompanyUser::findBy('id', $moduleData->$fieldName);

                if (!empty($companyUser)) {
                    $moduleData->$fieldName = [
                        ['uuid' => $companyUser->uuid, 'value' => $companyUser->name]
                    ];
                }
            } else if ($field->ui_type === Constants::MULTI_USER_LOOKUP) {

                $multiUserLookupValue = json_decode($moduleData->$fieldName);
                $userRecord = CompanyUser::whereIn('id', $multiUserLookupValue)->get(); //get company user data  

                if (!empty($userRecord)) {
                    $moduleData->$fieldName = $userRecord->map(function ($users) {
                        return [
                            'uuid'  => $users->uuid,
                            'value' => $users->name
                        ];
                    });
                }
            }

            return $moduleData;
        } catch (Throwable $e) {
            Log::error('error in getUiTypeValue', ['getUiTypeValue' => $e->getMessage(), 'line' => $e->getLine()]);
            return $moduleData;
        }
    }

    //create or update the module data record
    public function createOrUpdateUiTypeValue($module_uuid, $column, $value, $record = null)
    {
        try {
            $data = [];
            $common = new CommonModel();
            $module = $this->getModuleNameByUuid($module_uuid);
            $moduleTable = $module->module_name;

            //get fields  for create or update dropdown value
            $fieldData = ModuleFields::where('field_name', $column)->where('mb_id', ModuleModel::getIdByUuid($module_uuid))->first();

            //check if ui type  is dropdown
            if ($fieldData->ui_type === Constants::DROPDOWN) {

                $dropDownValue = DropdownList::findBy('uuid', $value); //get drop down value using uuid

                if (!$dropDownValue) {
                    return $this->error(__('auth.invalid_dropDown'), Constants::NOT_FOUND);
                }
                $data[$column] = $dropDownValue->id;
            } else if ($fieldData->ui_type === Constants::LOOKUP) {  //check if ui type  is lookup

                //get lookup  table name
                $module = $this->getModuleNameByUuid($fieldData->lookup_mb_uuid);
                $lookupTable = $module->module_name;

                //get the record from lookup table
                $record = $common->setTableName($lookupTable)->where('uuid', $value)->first();

                $data[$column] = $record->id; //set lookup module fields id
            } else if ($fieldData->ui_type === Constants::MULTILOOKUP) {

                $module = $this->getModuleNameByUuid($fieldData->lookup_mb_uuid);
                $lookupTable = $module->module_name; //get lookup  table name

                //get the record from lookup table
                $record = $common->setTableName($lookupTable)->whereIn('uuid', $value)->pluck('id')->toArray();

                $data[$column] = json_encode($record); //set lookup module fields id

            } else if ($fieldData->ui_type === Constants::FILE) {

                //delete old file if exist when update
                if ($record && !empty($record->$column)) {
                    $oldFilePath = str_replace(url('storage') . '/', '', $record->$column);

                    if (Storage::disk('public')->exists($oldFilePath)) {
                        Storage::disk('public')->delete($oldFilePath);
                    }
                }

                $file = $value ?? null;

                if ($file && $file->isValid()) {

                    $fieldName = $column; //field name
                    $date = date('d_m_Y_H_i_s'); //date with time
                    $filePath = $file->extension(); //extension ex:pdf,jpg,etc
                    $fullFileName = $fieldName . '_' . $date . '.' . $filePath; //full file path

                    //file path store in public path
                    $filePath = $file->storeAs($moduleTable, $fullFileName, 'public');

                    $data[$column] = json_encode([
                        'file_path' => $filePath,
                        'original_name' => $file->getClientOriginalName() //get original file name
                    ]);
                }
            } else if ($fieldData->ui_type === Constants::USERLOOKUP) {

                $userLookup = CompanyUser::findBy('uuid', $value); //get company user
                $userId     = $userLookup->id; //get user id
                $data[$column] = $userId; //set user id

            } else if ($fieldData->ui_type === Constants::MULTI_USER_LOOKUP) {
                $multiUserLookup = CompanyUser::whereIn('uuid', $value)->pluck('id')->toArray();
                $data[$column] = json_encode($multiUserLookup);
            }

            return $data;
        } catch (Throwable $e) {
            Log::error('error in update or create dropDown Value', ['drop down error' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //create multi drop down/checkbox
    public function createMultiDropDownValue($module_uuid, $column, $value, $recordId = null, $softDelete = true)
    {
        try {
            $common = new CommonModel();

            //get fields using uuid
            $fieldData = ModuleFields::where('field_name', $column)->where('mb_id', ModuleModel::getIdByUuid($module_uuid))->first();


            if (in_array($fieldData->ui_type, [Constants::MULTIDROPDOWN, Constants::CHECKBOX])) {

                //get module name for geting mapping table bame
                $module = $this->getModuleNameByUuid($module_uuid);
                $moduleName = $module->module_name;

                //mapping table name
                $mappingTable = "mb_{$moduleName}_multi_dropdown_list";

                // delete old selections when update the value
                $common->setTable($mappingTable)
                    ->join('dropdown_list', "{$mappingTable}.dropdown_id", '=', 'dropdown_list.id')
                    ->where("{$moduleName}_id", $recordId)
                    ->where('dropdown_list.title_id', $fieldData->drop_down)
                    ->delete();

                if (!is_array($value)) {
                    $value = [$value];
                }

                foreach ($value as $v) {
                    $multiDropDownValue = DropdownList::findBy('uuid', $v); //get drop down value using uuid

                    //insert record id and dropdown id to mapping table
                    if ($multiDropDownValue) {
                        $common->setTable($mappingTable)->insert([
                            'uuid'              => Str::uuid()->toString(),
                            "{$moduleName}_id"  => $recordId,
                            "dropdown_id"       => $multiDropDownValue->id,
                            'created_at'        => now(),
                            'created_by'        => $this->getCompanyUserId() ?? null
                        ]);
                    }
                }
            }
        } catch (Throwable $e) {
            Log::error('error in update or create multi dropDown Value', [' drop down error' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //check field name exist
    public function checkFieldNameExist($fieldName, $moduleId)
    {
        try {

            $baseName = $this->generateName($fieldName);

            $newName  = $baseName;
            $counter  = Constants::COUNT;

            while (ModuleFields::where('mb_id', $moduleId)->where('field_name', $newName)->exists()) {
                $newName = $baseName . '_' . $counter;
                $counter++;
            }

            return $newName;
        } catch (Throwable $e) {
            Log::error('error in unique check field name', [' field name error' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ];
        }
    }

    //update the module
    public function updateModule($data, $is_setup = false)
    {
        try {

            DB::beginTransaction();

            //get moduleName, Sections and Fields from request
            $displayName    = $data['display_name'] ??  null;
            $sections       = $data['sections'] ?? [];
            $moduleFields   = $data['fields'] ?? [];
            $message        = [];
            $created_fields = [];


            //update module using uuid
            if ($data['mb_uuid']) {
                if ($is_setup) {
                    $module = ModuleModel::findBy('module_name', $data['mb_uuid']);
                } else {
                    $module = $this->getModuleNameByUuid($data['mb_uuid']);
                }

                $moduleId = $module->id; //get module Id
                $tableName = $module->module_name;

                //throw error for update restriced column
                $restrictedColumn  = [Constants::IS_DEFAULT, Constants::MODULE_NAME];
                $rColumn = $this->restrictedFieldsForUpdate($restrictedColumn, $data);

                //update module display name
                if (isset($data['mb_uuid']) && (!empty($displayName))) {

                    $updateData = [];
                    if (!empty($displayName)) {
                        //check uniquness for display name
                        $displayNameExists = $this->uniqueDisplayNameCheck($displayName, ModuleModel::class, null,  $module->uuid);

                        //check if the display is already exists
                        if ($displayNameExists) {
                            throw new Exception($displayNameExists['message']);
                        }

                        if (!empty($displayName)) {
                            $updateData['display_name'] = $displayName;
                        }
                    }


                    //update the module              
                    if (!empty($updateData)) {
                        $updateData['updated_by'] = $this->getCompanyUserId();
                        $updateData['updated_at'] = now();
                        $module->update($updateData);

                        //update permission display name 
                        $permission_displayname =  Permission::findBy('permission', $tableName);
                        $permission_displayname->update([
                            'display_name' => $displayName,
                            'updated_by' => $this->getCompanyUserId()
                        ]);
                    }
                }
                //section update, create or delete
                if (!empty($sections)) {

                    foreach ($sections as $sectionData) {
                        $deleteStatus = $sectionData['delete_status'] ?? null;
                        if (isset($sectionData['section_uuid'])) {
                            if ($is_setup) {

                                $section  = ModuleSection::findBy('section_name', $sectionData['section_uuid']);

                                $sectionUuid = $section->uuid;
                            } else {
                                $sectionUuid  = $sectionData['section_uuid'] ?? null;
                            }
                        } else {
                            $sectionUuid = null;
                        }

                        $section = null;

                        //create/update/delete
                        if (!empty($sectionUuid) || ($deleteStatus || !empty($sectionData['display_name']))) {
                            Log::info('update section');

                            $manageSection = $this->manageSection($sectionUuid, $deleteStatus,  $moduleId, $sectionData, $tableName, $is_setup);

                            if (isset($manageSection['status']) && $manageSection['status'] === Constants::BOOLEAN_FALSE_VALUE) {
                                throw new Exception($manageSection['message']); //error message in section
                            }

                            if (isset($manageSection['message'])) {
                                $message[] = $manageSection['message'];
                            }

                            $section = $manageSection['section'] ?? null;
                        } elseif (!empty($sectionUuid)) {
                            $section = ModuleSection::findBy('uuid', $sectionUuid);
                        }
                        $fields = $sectionData['fields'] ?? []; //create or update fields

                        if (!empty($fields)) { //update,delete,create
                            $manageFields = $this->manageFields($fields, $moduleId, $section, $tableName, $is_setup);
                            //field message
                            if (is_array($manageFields['message'])) {
                                $message = array_merge($message, $manageFields['message']);
                            }

                            //created module fields
                            if ($manageFields['fields']) {
                                $created_fields = array_merge($created_fields, $manageFields['fields']);
                            }
                        }
                    }
                } else if (!empty($moduleFields)) { //subform fields creation

                    //subform create without section
                    $manageFields = $this->manageFields($moduleFields, $moduleId, null, $tableName, $is_setup);

                    //field message
                    if (is_array($manageFields['message'])) {
                        $message = array_merge($message, $manageFields['message']);
                    }

                    if ($manageFields['fields']) {
                        $created_fields = array_merge($created_fields, $manageFields['fields']);
                    }
                }
            }

            DB::commit();

            $message = array_filter($message);

            //insert fields to module table
            if ($created_fields) {
                $this->addCreatedFields($created_fields, $moduleId, $tableName);
            }

            return $this->successMessage(!empty($message) ? $message : __('auth.module_update_success'), Constants::SUCCESS);
        } catch (Throwable $e) {

            DB::rollBack();
            Log::error('error in update or create module', ['update or create' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }

    //insert fields to module table
    public function addCreatedFields($created_fields, $moduleId, $tableName)
    {
        try {

            foreach ($created_fields as $field) {
                $this->addFieldsToTable($moduleId, [$field]); //add fields to field table
                $this->seedFieldPermissions($tableName, [$field], null, null, 'Not_Portal'); //added field permission 

                //ui type is multidropdown or checkbox is create a multidropdown table
                if (in_array($field->ui_type, [Constants::MULTIDROPDOWN, Constants::CHECKBOX])) {
                    $module = ModuleModel::findBy('id', $field->mb_id);
                    if ($module && !empty($module->module_name)) {
                        $this->createMultiDropDownTable($module->module_name);
                    } else {
                        Log::warning('Module not found for field', ['field' => $field->field_name]);
                    }
                }
            }
        } catch (Throwable $e) {
            Log::error('error in addCreatedFields', ['addCreatedFields' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }

    //update or delete section
    public function manageSection($uuid, $deleteStatus, $moduleId, $sectionData, $tableName)
    {
        try {
            $displayName = $sectionData['display_name'] ?? null;

            //check uniquness for display name
            if (isset($displayName)) {

                $exists = $this->uniqueDisplayNameCheck($displayName, ModuleSection::class, $moduleId, $uuid ?? null);
                if ($exists) {
                    return ['message' => $exists['message'], 'status' => Constants::BOOLEAN_FALSE_VALUE];
                }

                //section name duplication error
                $sectionNameExist = ModuleSection::getsByData('section_name', $this->generateName($displayName), 'mb_id', $moduleId);
                if ($sectionNameExist) {
                    return $this->error('The section name ' . "{$displayName} " . __('auth.already_exists_error'), Constants::FORBIDDEN);
                }
            }

            //create section if uuid is does not pass
            if (empty($uuid)) {
                if (isset($sectionData['fields']) && collect($sectionData['fields'])->isNotEmpty()) {
                    $section = $this->createSection($moduleId, $displayName, $sectionData['section_type'] ?? null, $sectionData['is_default'] ?? null);
                    return [
                        'status'  => Constants::BOOLEAN_TRUE_VALUE,
                        'message' => __('auth.section_create_success'),
                        'section' => $section,
                        'code'    => Constants::SUCCESS
                    ];
                }

                return $this->error(__('auth.section_without_fields'), Constants::FORBIDDEN);
            }

            //delete section
            if (!empty($uuid)) {
                $section = ModuleSection::findBy('uuid', $uuid);

                //soft  delete in section
                if (!empty($deleteStatus) && $deleteStatus == Constants::BOOLEAN_TRUE_VALUE) {

                    if ($section->is_default == true) {
                        return $this->error('You can’t delete the default section.', Constants::FORBIDDEN);
                    }

                    if ($response = $this->check(Constants::MODULE_ACCESS, Constants::DELETE_PERMISSION)) {
                        return $response;
                    }

                    //update the section when delete
                    if ($section) {
                        $section->update([
                            'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
                            'status'     => Constants::BOOLEAN_FALSE_VALUE
                        ]);

                        // Also soft delete all fields of that section
                        $fields = ModuleFields::getBy('section_id', $section->id);
                        foreach ($fields as $f) {
                            $this->softDeleteFields($f, $tableName, $moduleId);
                        }

                        return $this->successMessage(__('auth.section_delete_success'), Constants::SUCCESS);
                    }
                }

                //Otherwise, update existing section
                $updateData = [];

                //throw error for update restriced column
                $restrictedColumn  = [Constants::IS_DEFAULT, Constants::SECTION_NAME];
                $this->restrictedFieldsForUpdate($restrictedColumn, $sectionData);

                if (!empty($displayName)) {
                    $updateData['display_name'] = $displayName;
                }

                if (!empty($updateData)) {
                    $updateData['updated_by'] = $this->getCompanyUserId();
                    $updateData['updated_at'] = now();
                    $section->update($updateData);
                    return [
                        'message' => __('auth.section_update_success'),
                        'section' => $section,
                    ];
                }

                return [
                    'section' => $section,
                    'code'    => Constants::SUCCESS
                ];
            }
        } catch (Throwable $e) {
            Log::error('Error in manageSection', ['error' => $e->getMessage(), 'Line' => $e->getLine()]);
            return [
                'status'  => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
                'code'    => Constants::SERVER_ERROR
            ];
        }
    }


    //create /update/ delete fields
    public function manageFields($fields, $moduleId, $section = null, $tableName, $is_setup)
    {
        try {
            $created_fields = [];
            $update_fields = false;
            $messages = [];


            foreach ($fields as $field) {

                $existingFields = null;

                //get exixt fields using field uuid
                if (!empty($field['field_uuid'])) {
                    if ($is_setup) {
                        $existingFields = ModuleFields::findBy('field_name', $field['field_uuid']);
                    } else {
                        $existingFields = ModuleFields::findBy('uuid', $field['field_uuid']);
                    }
                }

                //add dropdown value
                if ($existingFields && isset($field['dropdown_values'])) {

                    $dropDownId = $existingFields->drop_down;
                    if (!$dropDownId) {
                        $messages[] = __('auth.dropdown_title_error');
                        continue;
                    }
                    $messages[] = $this->manageDropDown($dropDownId, $field['dropdown_values']);
                }

                //delete fields if delete status is set
                if (!empty($field['delete_status']) && $field['delete_status'] == Constants::BOOLEAN_TRUE_VALUE) {

                    if ($existingFields->is_default == true) {
                        throw new Exception('You can’t delete the default fields.', Constants::FORBIDDEN);
                    }

                    if ($existingFields->is_important == true || $existingFields->is_mandatory == true) {
                        throw new Exception('Deletion is not allowed for fields marked as important or mandatory.', Constants::FORBIDDEN);
                    }


                    if ($existingFields) {
                        $deleteField = $this->deleteFields($existingFields, $tableName, $moduleId);
                        $messages[] = $deleteField['message'];
                    } else {
                        $messages[] = __('auth.module_already_deleted', ['name' => 'Column']);
                    }
                    continue;
                }

                $dropDownTitleId = null;

                //check Ui type is drop dowm
                if (!$existingFields && isset($field['ui_type']) && in_array($field['ui_type'], [Constants::DROPDOWN, Constants::MULTIDROPDOWN, Constants::CHECKBOX])) {
                    $dropDownTitleId = $this->checkUiType($field);
                }

                //check uniquness for display name
                if (isset($field['display_name'])) {

                    $check = $this->uniqueDisplayNameCheck($field['display_name'], ModuleFields::class, $moduleId ?? null, $existingFields->uuid ?? null);

                    if ($check) {
                        throw new Exception($check['message']);
                    }
                }

                //check field name exist + count
                $newName = $existingFields->field_name ?? $this->checkFieldNameExist($field['display_name'], $moduleId);


                //create fields
                $fieldData = $this->createModuleFields($moduleId, $section->id ?? null, $newName, $field, $dropDownTitleId, $existingFields);

                if (isset($fieldData['error'])) {
                    throw new Exception($fieldData['error']['message']);
                }
                //update the fields  
                if ($existingFields) {

                    // fields that must NOT be updated
                    $restrictedFields = [Constants::UITYPE, Constants::DATA_TYPE, Constants::TOOLTIP, Constants::DEFAULT_VALUES, Constants::FIELD_NAME, Constants::IS_IMPORTANT, Constants::IS_DEFAULT];

                    foreach ($restrictedFields as $restricted) {
                        if (array_key_exists($restricted, $field)) {
                            throw new Exception(__('auth.restricted_column_for_update', ['name' => $restricted]));
                        }
                    }

                    $updateExistData = array_intersect_key($fieldData, $field); //get key

                    if (!empty($updateExistData)) {
                        $updateExistData['updated_by'] = $this->getCompanyUserId();
                        $existingFields->update($updateExistData); //update the field
                        $update_fields = true;
                    }
                } else {
                    //create fields
                    $created_fields[] = ModuleFields::create($fieldData);
                }
            }

            if ($created_fields) {
                $messages[] = __('auth.field_create_success');
            } elseif ($update_fields) {
                $messages[] = __('auth.field_update_success');
            }

            return [
                'message' => $messages,
                'fields'  => $created_fields ? $created_fields : null
            ];
        } catch (Throwable $e) {
            Log::error('error in update or create fields', ['update or create' => $e->getMessage(), 'Line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }


    //update/delete dropdown Value
    public function manageDropDown($dropDownId, $dropdownValues)
    {
        try {

            $DropdownTitle  = DropdownTitle::findBy('id', $dropDownId);

            foreach ($dropdownValues as $value) {
                //delete dropdown value
                if (isset($value['uuid']) && !empty($value['delete_status']) && $value['delete_status'] == Constants::BOOLEAN_TRUE_VALUE) {

                    $dropDown = DropdownList::findBy('uuid', $value['uuid']);
                    if (!$dropDown) {
                        return __('auth.dropdown_value_not_found');
                    }

                    $dropDown->update([
                        'is_deleted' => Constants::BOOLEAN_TRUE_VALUE
                    ]);
                    continue;
                } else if (isset($value['uuid']) && !empty($value['label'])) {  //update
                    $dropDown = DropdownList::findBy('uuid', $value['uuid']);
                    $duplicate = DropdownList::where('display_label', $value['label'])
                        ->where('title_id', $DropdownTitle->id)
                        ->where('uuid', '!=', $value['uuid'])
                        ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                        ->exists();
                    if ($duplicate) {
                        return "The Display name {$value['label']} already exists.";
                    }

                    $dropDown->update([
                        'display_label' => $value['label'],
                        'updated_by'    => $this->getCompanyUserId()
                    ]);
                    continue;
                } else { //create
                    try {
                        $this->createDropdownList($value, $DropdownTitle->id);
                        continue;
                    } catch (Throwable $e) {
                        return $e->getMessage();
                    }
                }
            }

            return __('auth.update', ['name' => 'DropDown']);
        } catch (Throwable $e) {
            Log::error('error in manage dropdown', ['dropdown' => $e->getMessage(), 'Line' => $e->getLine()]);
        }
    }

    //delete fields
    public function deleteFields($existingFields, $tableName, $moduleId)
    {
        try {

            if ($response = $this->check(Constants::MODULE_ACCESS, Constants::DELETE_PERMISSION)) {
                return $response;
            }

            if ($existingFields) {
                $fieldDelete = $this->softDeleteFields($existingFields, $tableName, $moduleId);
            }
            return $this->successMessage($fieldDelete['message'] ?? __('auth.field_delete'), Constants::SUCCESS);
        } catch (Throwable $e) {
            Log::error('error in delete fields', ['delete fields' => $e->getMessage()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
                'code'    => Constants::SERVER_ERROR
            ];
        }
    }

    //show file full url and file original name
    public function showFileUrl($field, $row)
    {
        try {

            $fieldName = $field->field_name;
            $fileData = [];

            if (!empty($row->$fieldName)) {

                $fileRelativePath = json_decode($row->$fieldName, true);

                if (!empty($fileRelativePath['file_path'])) {

                    $fileUrl = url('storage/' . $fileRelativePath['file_path']); //file url path

                    // Show original uploaded filename                             
                    $originalName = $fileRelativePath['original_name'];

                    $fileData[] = [
                        'filePath' => $fileUrl,
                        'originalName' => $originalName
                    ];

                    //assign url and original name to column for show list
                    $row->$fieldName = $fileData;
                }
            }

            return $row;
        } catch (Throwable $e) {
            Log::error('error in show file url and original name', ['update or create' => $e->getMessage(), 'line' => $e->getLine()]);
            return [
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage(),
                'code'    => Constants::SERVER_ERROR
            ];
        }
    }

    //get show_in_list fields for show record list
    public function getShowInListFields($allowedFieldIds, $uuidOrId, $context = null)
    {

        $moduleId = is_numeric($uuidOrId) ? $uuidOrId : ModuleModel::getIdByUuid($uuidOrId);

        $fields = ModuleFields::whereIn('id', $allowedFieldIds)
            ->where('mb_id', $moduleId)
            ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
            ->where('status', Constants::BOOLEAN_TRUE_VALUE);

        if ($context === 'list') {
            $fields->where('show_in_list_view', Constants::BOOLEAN_TRUE_VALUE);
        }

        return $fields->get();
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

    //get module data list using data uuid
    public function getModuledataUsingUUid($uuid, $tableName)
    {
        try {
            $common = new CommonModel();
            $moduleData = $common->setTableName($tableName)
                ->where('uuid', $uuid)->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
                ->where('status', Constants::BOOLEAN_TRUE_VALUE)
                ->first();

            return $moduleData;
        } catch (Throwable $e) {
            Log::error('error in get module data list using data uuid', ['module data record' =>
            $e->getMessage()]);
        }
    }

    //create document for module record
    public function createModuleDocument($file, $autoNumber, $documentTable)
    {
        try {

            $fileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME); //file name
            $fileName = str_replace(' ', '_', $fileName);
            $date     = date('d_m_Y_H_i_s'); //date with time
            $filePath = $file->extension(); //extension ex:pdf,jpg,etc

            $fullFileName = $fileName . '_' . $autoNumber . '_' . $date . '.' . $filePath; //full pathfile             
            //file path store in public path
            $filePath = $file->storeAs($documentTable, $fullFileName, 'public');

            $filePath = json_encode([
                'file_path' => $filePath,
                'original_name' => $file->getClientOriginalName() //get original file name
            ]);

            return $filePath;
        } catch (Throwable $e) {
            Log::error('error in get module data list using data uuid', ['module data record' => $e->getMessage(), 'line' => $e->getLine()]);
        }
    }

    //get comment or document data
    public function getCommentOrDocumentData($moduleName, $dataUuid = null, $tableName, $column, $userId, $portalUser)
    {
        try {
            $common = new CommonModel;

            //get module comments and documents table
            $moduleData = $common->setTableName($tableName)
                ->join($moduleName, "{$moduleName}.id", '=', "{$tableName}.{$moduleName}_id")
                ->where("{$tableName}.is_deleted", Constants::BOOLEAN_FALSE_VALUE)
                ->orderBy("{$tableName}.id", 'DESC')
                ->select([
                    "{$tableName}.uuid as {$column}_uuid",
                    "{$moduleName}.uuid as {$moduleName}_uuid",
                    "{$tableName}.{$column}",
                    "{$tableName}.status"
                ]);

            if ($userId) {
                $moduleData = $moduleData->whereIn("{$tableName}.created_by", $userId);
            } else if ($portalUser) {
                $moduleData = $moduleData->where("{$tableName}.portal_user", $portalUser);
            }

            //get single record
            if (!empty($dataUuid)) {
                $dataId = $common->setTableName($moduleName)->where('uuid', $dataUuid)
                    ->where(Constants::IS_DELETED, Constants::BOOLEAN_FALSE_VALUE)->first();

                if (empty($dataId)) {
                    return null;
                }

                $moduleData->where("{$tableName}.{$moduleName}_id", $dataId->id);
            }

            return $moduleData;
        } catch (Throwable $e) {
            Log::error('error in get comment or document data', ['comment,document data record' => $e->getMessage(), 'line' => $e->getLine()]);
            return null;
        }
    }


    //update comments or documents during delete
    public function deleteCommentsOrDocuments($tableName, $recordId, $moduleName)
    {
        try {
            $common = new CommonModel;
            $common->setTableName("{$tableName}")->where("{$moduleName}_id", $recordId)
                ->update([
                    'is_deleted'  => Constants::BOOLEAN_TRUE_VALUE,
                    'status'      => Constants::BOOLEAN_FALSE_VALUE
                ]);
        } catch (Throwable $e) {
            Log::error('error in delete comments or documents table', ['comment,document delete record' =>
            $e->getMessage()]);
        }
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


    //validation for email,date,datetime recor insert
    public function validateFieldValue($fieldName, $value, $dataType, $uiType)
    {
        try {

            // Skip null or empty
            if ($value === null || $value === '') {
                return null;
            }

            // List of UI types that use UUIDs instead of integer IDs
            $uuidBasedUiTypes = [Constants::DROPDOWN, Constants::LOOKUP, Constants::MULTIDROPDOWN, Constants::MULTILOOKUP, Constants::USERLOOKUP, Constants::MULTI_USER_LOOKUP, Constants::FILE, Constants::CHECKBOX];

            //Skip integer validation if it's a UUID-based UI type
            if ($dataType === 'integer' && in_array($uiType, $uuidBasedUiTypes, true)) {
                return null;
            }

            switch ($dataType) {
                case 'integer':
                    if (!filter_var($value, FILTER_VALIDATE_INT)) {
                        return __("auth.invalid_integer", ['field' => $fieldName]);
                    }
                    break;

                case Constants::DECIMAL:
                    if (!is_numeric($value)) {
                        return  __("auth.invalid_decimal", ['field' => $fieldName]);
                    }
                    break;

                case Constants::DATE:
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
                        return __("auth.invalid_date", ['field' => $fieldName]);
                    }
                    break;

                case Constants::DATETIME:
                    if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
                        return __("auth.invalid_datetime", ['field' => $fieldName]);
                    }
                    break;
            }

            // You can also check email
            if ($uiType === Constants::EMAIL && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return __("auth.invalid_email", ['field' => $fieldName]);
            } else if ($uiType === Constants::WEBSITE && !filter_var($value, FILTER_VALIDATE_URL)) {
                return __("auth.invalid_url", ['field' => $fieldName]);
            }

            return null;
        } catch (Throwable $e) {
            Log::error('error in validation ', ['get value validation' => $e->getMessage(), 'line' => $e->getLine()]);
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


    //get allowed field permission fields
    public function getAllowedFieldsForRole($common, $roleId, $moduleName, $PublicField)
    {
        $AllowedFields = $common->setTableName("{$moduleName}_field_permission")
            ->where('role_id', $roleId)
            ->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE)
            ->where('hidden', Constants::BOOLEAN_FALSE_VALUE)
            ->where(function ($q) {
                $q->where('read', Constants::BOOLEAN_TRUE_VALUE)
                    ->orWhere('read_write', Constants::BOOLEAN_TRUE_VALUE);
            });

        if ($PublicField == true) {
            $AllowedFields =  $AllowedFields->where('public', true);
        }

        $AllowedFields =  $AllowedFields->pluck('field_id')->toArray();

        return $AllowedFields;
    }


    //get user id and role id for get hierchy
    public function getRoleHierchyUserId($mainUser)
    {
        try {

            //for role hierarchy
            $authUser   = CompanyUser::findBy('company_user_id', $mainUser);
            $role       = $authUser->roles()->first();

            if (!$role) {
                throw new Exception(__('auth.not_authorized'), Constants::FORBIDDEN);
            }

            //Get role hierarchy
            $roleIds = $role->getAllChildRoleIds();

            $userIds = CompanyUser::whereHas('roles', function ($query) use ($roleIds) {
                $query->whereIn('roles.role_id', $roleIds);
            })->pluck('id');

            if (empty($userIds)) {
                throw new Exception(__('auth.hide_record'), Constants::FORBIDDEN);
            }

            return [
                'user_id' => $userIds,
                'role'  => $role
            ];
        } catch (Throwable $e) {
            Log::error('error in get role hierchy user id', ['error_message' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }


    //get show in list view fields and fieldpermission allowed fields
    public function getVisibleFieldsForRole($common, $roleId, $moduleName, $moduleUuidOrId, $context, $PublicField = false)
    {
        try {

            $common = new CommonModel;
            $allowedFieldIds = $this->getAllowedFieldsForRole($common, $roleId, $moduleName, $PublicField);

            // Check if user has no field permission
            if (empty($allowedFieldIds)) {
                return $this->error(__('auth.no_field_permission_error') . 'please check field permission', Constants::FORBIDDEN);
            }

            $fields   = $this->getShowInListFields($allowedFieldIds, $moduleUuidOrId, $context);

            if ($fields->isEmpty()) { //Check if user has no visible fields

                return $this->error(__('auth.no_field_permission_error') . 'please check show in list view', Constants::FORBIDDEN);
            }

            return [
                'fields' => $fields,
                'allowedFields' => $allowedFieldIds
            ];
        } catch (Throwable $e) {
            Log::error('get visible fields for role', ['fields' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }

    // Generate random token
    public function generateToken()
    {
        return Str::random(Constants::RANDOM_TOKEN);
    }

    // Create Organization record
    public function createOrganization($data)
    {
        $common = new CommonService();
        $org_name = $common->generateName($data['org_name']);
        return Organization::create([
            'uuid'       => $this->generateUuid(),
            'org_name'   => $org_name,
            'db_name'    => $org_name,
            'display_name' => $data['org_name'],
            'db_user'    => $org_name . '_user',
            'db_pswd'    => Crypt::encryptString($org_name),
            'token'      => $this->generateToken(),
            'status'     => $data['status'] ?? Constants::BOOLEAN_FALSE_VALUE,
            'is_deleted' => Constants::BOOLEAN_FALSE_VALUE,
        ]);
    }


    // Create pivot row
    public function linkUserToOrganization($userId, $orgId)
    {
        return OrganizationUser::firstOrCreate(
            [
                'org_id'  => $orgId,
                'user_id' => $userId,
            ],
            [
                'status'     => Constants::BOOLEAN_TRUE_VALUE,
                'is_deleted' => Constants::BOOLEAN_FALSE_VALUE,
            ]
        );
    }

    //Invite Auth Token
    public function createAuthToken($userId,$expireTime = null,)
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

    //get record ui type values 
    public function getRecordsUitypeValue($fields, $row, $uuid, $context = null)
    {
        try {

            foreach ($fields as $field) {

                //get file url and original name
                if ($field->ui_type === Constants::FILE) {
                    if ($context === 'Automation') {
                        unset($row->{$field->field_name});
                    } else {
                        $this->showFileUrl($field, $row);
                    }
                    continue;
                }

                //get dropdown,multidropdown,lookup value
                if (in_array($field->ui_type, [Constants::DROPDOWN, Constants::LOOKUP, Constants::MULTIDROPDOWN, Constants::USERLOOKUP, Constants::CHECKBOX, Constants::MULTILOOKUP, Constants::MULTI_USER_LOOKUP])) {

                    $this->getUiTypeValue($field, $row, $uuid);
                }
            }
        } catch (Throwable $e) {
            Log::error('get records ui type value', ['record value' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }


    //generate uuid
    public function generateUuid()
    {
        return Str::uuid()->toString();
    }

    //create company user 
    public function createCompanyUser($userId, $orgId, $userName)
    {
        try {

            $autoNumber = $this->generateAutoNumber('company_users');
            $companyUser = CompanyUser::Create([
                'uuid'            => $this->generateUuid(),
                'auto_number'     => $autoNumber,
                'company_user_id' => $userId,
                'org_id'          => $orgId,
                'name'            => $userName,
            ]);

            return $companyUser;
        } catch (Throwable $e) {
            Log::error('create company user', ['create company user' => $e->getMessage()]);
            throw new Exception($e->getMessage());
        }
    }

    //get organization details
    public function getOrganization($request)
    {
        try {

            $orgToken = $request->header('org_token');
            $decryptedToken = Crypt::decryptString($orgToken);
            $token = json_decode($decryptedToken, true);
            $organization = Organization::findBy('token', $token['token']);
            return $organization;
        } catch (Throwable $e) {
            Log::error('get organization detail for automation', ['get org details' => $e->getMessage(), 'line' => $e->getLine()]);
            throw new Exception($e->getMessage());
        }
    }

    //change modulename when the module is deleted
    public function changeDeletedTableName($tableName)
    {
        try {

            $deletedTableName = $tableName . '_deleted';
            $newName = $deletedTableName;
            $counter = Constants::COUNT;

            while (Schema::hasTable($newName)) {
                $newName = $deletedTableName . '_' . $counter;
                $counter++;
            }

            //change the module table name when delete the table name
            Schema::rename($tableName, $newName);

            return $newName;
        } catch (Throwable $e) {
            Log::error('error in change table when delete the module', ['delete module' => $e->getMessage(), 'line' => $e->getLine()]);
        }
    }


    //drop foreign key when delete the module
    public function dropForeignKey($tableName, array $columnNames, $type = 'column')
    {
        try {

            foreach ($columnNames as $columnName) {

                if ($type === Constants::CONSTRAINT) {

                    DB::statement("ALTER TABLE {$tableName} DROP FOREIGN KEY {$columnName}");
                } else {
                    $constraint  = "{$tableName}_{$columnName}_foreign";
                    DB::statement("ALTER TABLE {$tableName} DROP FOREIGN KEY {$constraint}");
                }
            }
        } catch (Throwable $e) {
            Log::error('error in drop foreign key when delete the module', ['drop foreign key' => $e->getMessage(), 'line' => $e->getLine()]);
        }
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


    //set field permission to module fields
    public function setFieldPermissionToModule($moduleNames, $newRole, $parent = null)
    {
        $moduleList = ModuleModel::where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);

        if (!empty($moduleNames)) {
            $moduleList =  $moduleList->whereIn('module_name', $moduleNames);
        }

        $moduleList = $moduleList->get();

        foreach ($moduleList as $moduleData) {
            $moduleFields = ModuleFields::getBy('mb_id', $moduleData->id);
            $this->seedFieldPermissions($moduleData->module_name, $moduleFields, $newRole->role_id, $parent?->role_id, null);
        }
    }


    //restricted fields for update
    public function restrictedFieldsForUpdate($restrictedFields, $input)
    {
        foreach ($restrictedFields as $restricted) {
            if (array_key_exists($restricted, $input)) {
                throw new Exception(__('auth.restricted_column_for_update', ['name' => $restricted]));
            }
        }
    }

    //get user details
    public function getUser()
    {
        $user = Auth::user();
        return $user;
    }


    //get portal role fropm the request
    public function getPortalRole()
    {

        $request = request();
        $portalName  = $request->attributes->get('portal_name');
        $roleName = "{$portalName}_portal"; //roleName
        $role = Role::findBy('name',  $roleName); //get portal role data
        return $role;
    }



    // public function json1()
    // {
    //     return [

    //         "mb_uuid"       => 'company_users',
    //         "sections"      => [
    //             [
    //                 "section_uuid" => 'company users details',
    //                 "fields"       => [

    //                     [
    //                         "is_mandatory"     => true,
    //                         "data_type"        => "string",
    //                         "display_name"     => "Contact",
    //                         "max_length"       => 250,
    //                         "sort_order"       => 1,
    //                         "is_readonly"      => true,
    //                         "show_in_list_view" => false,
    //                         "is_default"       => true,
    //                         "is_important"     => true,
    //                         "is_module_owner"  => false,
    //                         "ui_type"          => "string",
    //                         'public'           => false
    //                     ]
    //                 ]
    //             ]
    //         ]
    //     ];
    // }


    // public function json2()
    // {
    //     return [
    //         "mb_uuid"       => 'company_users',
    //         "sections"      => [
    //             [
    //                 "display_name" => 'company users contact details',
    //                 "fields"       => [

    //                     [
    //                         "is_mandatory"     => true,
    //                         "data_type"        => "string",
    //                         "display_name"     => "Address",
    //                         "max_length"       => 250,
    //                         "sort_order"       => 1,
    //                         "is_readonly"      => true,
    //                         "show_in_list_view" => false,
    //                         "is_default"       => true,
    //                         "is_important"     => true,
    //                         "is_module_owner"  => false,
    //                         "ui_type"          => "string",
    //                         'public'           => false
    //                     ]
    //                 ]
    //             ]
    //         ]
    //     ];
    // }

    // public function json3()
    // {

    //     return [
    //         "mb_uuid"       => 'company_users',
    //         "sections"      => [
    //             [
    //                 "section_uuid" => 'company users details',
    //                 "fields"       => [

    //                     [
    //                         "field_uuid" => 'contact',
    //                         "is_mandatory"     => true,
    //                         "display_name"     => "Contacts",
    //                         "max_length"       => 150,
    //                         "sort_order"       => 0,
    //                         "is_readonly"      => false,
    //                         "show_in_list_view" => false,
    //                         "is_important"     => false,
    //                         "is_module_owner"  => false,
    //                     ]
    //                 ]
    //             ]
    //         ]
    //     ];
    // }

    // public function json()
    // {

    //     return [
    //         "mb_space_uuid" => 'help_desk_management',
    //         "display_name"  => "employee",
    //         "sections"      => [
    //             [
    //                 "display_name" => "employee details",
    //                 "fields"       => [
    //                     [
    //                         "is_mandatory"     => true,
    //                         "data_type"        => "string",
    //                         "display_name"     => "name",
    //                         "max_length"       => 250,
    //                         "sort_order"       => 1,
    //                         "default_values"   => "name",
    //                         "tooltip"          => "enter name",
    //                         "is_readonly"      => true,
    //                         "show_in_list_view" => true,
    //                         "is_default"       => true,
    //                         "is_important"     => true,
    //                         "is_module_owner"  => false,
    //                         "ui_type"          => "string"
    //                     ],
    //                     [
    //                         "is_mandatory"     => true,
    //                         "data_type"        => "integer",
    //                         "display_name"     => "age",
    //                         "max_length"       => 250,
    //                         "sort_order"       => 1,
    //                         "default_values"   => "age",
    //                         "tooltip"          => "age",
    //                         "is_readonly"      => true,
    //                         "show_in_list_view" => true,
    //                         "is_default"       => true,
    //                         "is_important"     => true,
    //                         "is_module_owner"  => false,
    //                         "ui_type"          => "number"
    //                     ]

    //                 ]
    //             ]
    //         ]
    //     ];
    // }


    // public function insertData(){

    //     $jsons = [$this->json1(), $this->json2(), $this->json3()];


    //     foreach($jsons  as  $json){
    //         $encodedJson = json_encode($json);
    //         CustomModule::insert([
    //             'uuid' => $this->generateUuid(),
    //             'table_name' => 'company_users',
    //             'action' => 'update',
    //             'module_json' => $encodedJson
    //         ]);
    //     }  
    // }


    // public function insertData1()
    // {
    //         $json = $this->json();

    //         $encodedJson = json_encode($json);
    //         CustomModule::insert([
    //             'uuid' => $this->generateUuid(),
    //             'table_name' => 'employee',
    //             'action' => 'create',
    //             'module_json' => $encodedJson
    //         ]);
    // }
    // }



    //sample  insert for create custom default module tavle data
    // public function insertData()
    // {

    //     $json = $this->json();
    //     $encodedJson = json_encode($json);


    //     CustomModule::insert([
    //         'uuid' => $this->generateUuid(),
    //         'table_name' => 'company_users',
    //         'action' => 'update',
    //         'module_json' => $encodedJson
    //     ]);
    // }

}

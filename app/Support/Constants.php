<?php

namespace App\Support;

class Constants
{
    public const SUCCESS                = 200;

    public const CREATED                = 201;

    public const BAD_REQUEST            = 400;

    public const UNAUTHORIZED           = 401;

    public const FORBIDDEN              = 403;

    public const NOT_FOUND              = 404;

    public const SERVER_ERROR           = 500;

    public const TOO_MANY_REQUESTS      = 429;

    public const UNPROCESSABLE_ENTITY   = 422;

    public const RANDOM_TOKEN           = 64;

    public const TOKEN_ADD_MINUTES      = 10;

    public const INVITE_TOKEN_EXPIRE_TIME = 720;

    public const LOCKOUT_TIME           = 5;

    public const LOGIN_FAILED_ATTEMPTS  = 5;

    public const BOOLEAN_FALSE_VALUE    = False;

    public const BOOLEAN_TRUE_VALUE     = True;

    public const COUNT                  = 1;

    public const TRUE                   = 1;

    public const FALSE                   = 0;

    public const MAXLENGTH              = 255;

    public const AUTONUMBER             = 10001;

    //FOR ROLE PERMISSION
    public const GATE_NAME              = "permission";

    public const CREATE_PERMISSION      = "create";

    public const UPDATE_PERMISSION      = "update";

    public const VIEW_PERMISSION        = "view";

    public const DELETE_PERMISSION      = "delete";

    public const MODULE_ACCESS          = "Module_Access";

    public const PERMISSION_ACCESS      = "Permission_Access";

    public const USER_INVITE            = 'User_Invite_Access';

    public const ROLE_ACCESS            = 'Role_Access';

    public const USER_DELETE_ACCESS     = 'User_Delete_Access';

    public const AUTOMATION_ACCESS      = 'Automation_Access';

    public const PORTAL_ACCESS          = 'Portal_Access';

    public const GROUP_ACCESS          = 'Group_Access';

    public const RECORD_SHARING_ACCESS = 'Record_Sharing_Access';

    public const DEFAULT_APP_ACCESS    = 'Default_App_Access';

    public const LAYOUT_ACCESS         = 'Layout_Access';

    public const TENANT                 = 'tenant';

    // Soft delete
    public  const SOFT_DELETED          = 'Soft_deleted';

    public const DELETED                = 'deleted';

    public  const DELETE_FAILED         = 'Delete_failed';

    public const IS_DELETED             = 'is_deleted';

    // Update
    const UPDATED                       = 'Updated';

    const UPDATE_FAILED                 = 'Update_failed';

    // Create
    const CREATED_SUCCESS               = 'Created';

    const CREATE_FAILED                 = 'Create_failed';

    public const DROPDOWN               = 'dropdown';

    public const MULTIDROPDOWN          = 'multidropdown';

    public const LOOKUP                 = 'lookup';

    public const FILE                   = 'file';

    public const USERLOOKUP             = 'user lookup';

    public const EMAIL                  = 'email';

    public const CHECKBOX               = 'checkbox';

    public const RICHTEXT               = 'rich text';

    public const SUPER_ADMIN            = 'super_admin';

    public const SUPER_ADMIN_DISPLAY    = 'Super Admin';

    public const DOCUMENTS              = 'documents';

    public const COMMENTS               = 'comments';

    public const BASIC                  = 'basic';

    public const MULTILOOKUP            = 'multilookup';

    public const MULTI_USER_LOOKUP      = 'multi user lookup';

    public const CREATE                 = 'create';

    public const UPDATE                 = 'update';

    public const DELETE                 = 'delete';

    public const STRINGS                = 'string';

    public const WEBSITE                = 'website';

    public const MODULEUUID             = 'module_uuid';

    public const EMAILUUID              = 'email_uuid';

    public const UITYPE                 = 'ui_type';

    public const DATA_TYPE              = 'data_type';

    public const TOOLTIP                = 'tooltip';

    public const DEFAULT_VALUES         = 'default_values';

    public const IS_IMPORTANT           = 'is_important';

    public const IS_DEFAULT             = 'is_default';

    public const MODULE_NAME            = 'module_name';

    public const FIELD_NAME             = 'field_name';

    public const SECTION_NAME           = 'section_name';

    public const MODULE_LIST            = 'ModuleList';

    public const APPMODULE              = 'APPMODULE';

    public const CHILDMODULE            = 'CHILDMODULE';

    public const ORGMODULE              = 'ORGMODULE';

    public const SHARE                  = 'SHARE';

    public const DATA_TYPE_STRING       = 'string';

    public const DATE                   = 'date';

    public const DATETIME               = 'datetime';

    public const TEXTAREA               = 'textarea';

    public const DECIMAL                = 'decimal';

    public const SHARED                 = 'SHARED';

    public const NUMBER                 = 'number';

    public const EDIT                   = 'EDIT';

    public const VIEW                   = 'VIEW';

    public const AUTHTOKEN              = 'AuthToken';

    public const CONSTRAINT             = 'constraint';

    public const SINGLE_CHOICE          = 'single_choice';

    public const MULTIPLE_CHOICE        = 'multiple_choice';

    public const TRUE_FALSE             = 'true_false';

    public const MATCH                  = 'match';

    public const FILL_IN_THE_BLANK      = 'fill_in_the_blank';
    
}

<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Quiz\QuestionController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('api');

Route::controller(AuthController::class)
    ->group(function () {
    Route::post('/register', 'register');
    Route::post('/login', 'userLogin');
    Route::post('/verify-email', 'verifyEmail');
    Route::post('/reset-password', 'ResetPasswordLink');

    Route::post('/reset-password/confirm', 'submitResetPassword');
    Route::post('resend-verify-email', 'resendVerificationEmail');
    });

Route::prefix('auth')->controller(AuthController::class)->middleware(['auth:api'])
    ->group(function () {
        Route::post('/logout','userLogout');
        Route::post('/change-password','changePassword');
        Route::get('get-OrgList','getOrgList');
        Route::post('org-creation','createOrg');
        
    });

Route::controller(QuestionController::class)->middleware('auth:api')
    ->group(
        function () {
            Route::POST('manage-question', 'manageQuestion'); //create default app installation api
            Route::GET('get-questionlist', 'getQuestionList');
            Route::POST('view-questiondata', 'QuestionView');
            Route::post('create-quiz', 'manageQuizzes');
            Route::GET('get-categorylist', 'getCategoryList');
            Route::POST('view-category', 'categoryView');

            Route::post('submit-answer', 'submitAnswer');
            Route::POST('get-questions', 'getQuestionsForTest');

            Route::post('import-questions', 'importQuestionData');
        }
    );

Route::get('/test', function () {
    return 'test';
});

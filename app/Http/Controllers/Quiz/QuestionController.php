<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Controllers\Controller;

use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use App\Support\Constants;

use App\Services\CommonService;
use App\Services\Quiz\QuestionService;

use App\Http\Requests\Quiz\QuestionRequest;
use App\Http\Requests\Quiz\CategoryRequest;
use App\Http\Requests\Quiz\QuizzesRequest;
use App\Http\Requests\Quiz\SubmitAnswerRequest;
use App\Http\Requests\Quiz\QuestionsImportRequest;

class QuestionController extends Controller
{


    //craete caategory details(crud)
    public function manageQuizzes(QuizzesRequest $request, QuestionService $QuestionService)
    {
        try {
            $commonService = new CommonService();

            $validatedData = $request->validated();
            $category   =  $QuestionService->manageQuizzes($validatedData);

            if ($category) {
                return response()->json([
                    'status'  => $category['status'],
                    'message' => $category['message'],
                ], $category['code']);
            }
        } catch (Throwable $e) {
            Log::error('error in create category', ['category' => $e->getMessage()]);
            return response()->json([
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ]);
        }
    }

    //craete caategory details(crud)
    public function manageCategory(CategoryRequest $request, QuestionService $QuestionService)
    {
        try {
            $commonService = new CommonService();
           
            $validatedData = $request->validated();
            $category   =  $QuestionService->manageCategory($validatedData);

            if ($category) {
                return response()->json([
                    'status'  => $category['status'],
                    'message' => $category['message'],
                ], $category['code']);
            }
        } catch (Throwable $e) {
            Log::error('error in create category', ['category' => $e->getMessage()]);
            return response()->json([
                'status' => Constants::BOOLEAN_FALSE_VALUE,
                'message' => $e->getMessage()
            ]);
        }
    }


    //manage group
    public function manageQuestion(QuestionRequest $request, QuestionService $QuestionService)
    {
        $commnService = new CommonService();
        try {

            $validateData = $request->validated();
            $response = $QuestionService->manageQuestion($validateData);

            return $response;
        } catch (Throwable $e) {
            Log::error('error in manage question', ['error_message' => $e->getMessage()]);
            return $commnService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }
    

    // question list 
    public function getQuestionList(Request $request, QuestionService $QuestionService)
    {
        $commonService = new CommonService();
        try {

            $validateData = $request->validate([
                "category_uuid" => "string|exists:category,uuid",
                'paginate' => 'numeric'
            ]);

            $questions = $QuestionService->getQuestionsList(null, $validateData);

            return $commonService->successResponse($questions['status'], $questions['message'], 
                        isset($questions['data']) ? $questions['data'] : [], $questions['code']);
        } catch (Throwable $e) {
            Log::error('error in get list of questions', ['error_message' => $e->getMessage()]);
            return $commonService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }


    // Question view
    public function QuestionView(Request $request, QuestionService $QuestionService)
    {
        $commnService = new CommonService();
        try {
            
            $validateData = $request->validate([
                "uuid" => "required|string|exists:questions,uuid"
            ]);

            $groups = $QuestionService->getQuestionsList($validateData['uuid'], null);

            return $commnService->successResponse($groups['status'], $groups['message'], isset($groups['data']) ? $groups['data'] : [], $groups['code']);
        } catch (Throwable $e) {
            Log::error('error in get list of groups', ['error_message' => $e->getMessage()]);
            return $commnService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }


    // category list 
    public function getCategoryList(Request $request, QuestionService $QuestionService)
    {
        $commonService = new CommonService();
        try {

            $validateData = $request->validate([
                "paginate" => "numeric"
            ]);

            $questions = $QuestionService->getCategory(null, $validateData['paginate'] ?? null);

            return $commonService->successResponse($questions['status'], $questions['message'], 
                        isset($questions['data']) ? $questions['data'] : [], $questions['code']);
        } catch (Throwable $e) {
            Log::error('error in get list of category', ['error_message' => $e->getMessage()]);
            return $commonService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }


    //detail view of category
    public function categoryView(Request $request, QuestionService $QuestionService)
    {
        $commnService = new CommonService();
        try {
            
            $validateData = $request->validate([
                "uuid" => "required|string|exists:category,uuid"
            ]);

            $groups = $QuestionService->getCategory($validateData['uuid'], null);

            return $commnService->successResponse($groups['status'], $groups['message'], isset($groups['data']) ? $groups['data'] : [], $groups['code']);
        } catch (Throwable $e) {
            Log::error('error in get list of groups', ['error_message' => $e->getMessage()]);
            return $commnService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }


    //submit answer
    public function submitAnswer(SubmitAnswerRequest $request, QuestionService $QuestionService)
    {
        try{

            $commonService = new CommonService();

            $validateData = $request->validated();
            $result = $QuestionService->submitAnswer($validateData);  

            if($result){
                return $commonService->successResponse($result['status'], $result['message'], 
                        isset($result['data']) ? $result['data'] : [],$result['code']);
            }

        }catch(Throwable $e){
            Log::error('error in submit answer', ['error' => $e->getMessage()]);
            return $commonService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);  
        }
    }


    // question list 
    public function getQuestionsForTest(Request $request, QuestionService $QuestionService)
    {
        $commonService = new CommonService();
        try {

            $validateData = $request->validate([
                "category_uuid" => "string|exists:category,uuid",
                'limit' => 'numeric'
            ]);

            $result = $QuestionService->getQuestionsForTest($validateData);

            $responseData = [
                'quiz_session_uuid' => $result['Quiz_session_uuid'] ?? null,
                'questions'         => $result['data'] ?? [],
            ];

            return $commonService->successResponse(
                $result['status'],
                $result['message'],
                $responseData,
                $result['code']        // int goes here
            );

        } catch (Throwable $e) {
            Log::error('error in get list of questions with session', ['error_message' => $e->getMessage()]);
            return $commonService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }

    //import question using excel
    public function importQuestionData(QuestionsImportRequest $request, QuestionService $QuestionService)
    {
        try{

            $validateFile = $request->validated();
            $result = $QuestionService->importQuestionData($validateFile);

            if($result){
                return $commonService->successResponse($result['status'], $result['message'], 
                        isset($result['data']) ? $result['data'] : [],$result['code']);
            }

        }catch(Throwable $e){
            Log::error('import question data', ['error in Controllers' => $e->getMessage()]);
            return $commonService->errorResponse($e->getMessage(), Constants::SERVER_ERROR);
        }
    }


}

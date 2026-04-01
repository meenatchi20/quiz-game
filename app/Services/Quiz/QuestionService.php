<?php

namespace App\Services\Quiz;

use Throwable;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Support\Constants;

use App\Models\Questions;
use App\Models\Options;
use App\Models\Answers;
use App\Models\Category;
use App\Models\QuizResults;
use App\Models\QuizSession;
use App\Models\Quiz;

use App\Services\CommonService;

use App\Http\Resources\Quiz\QuizResource;
use App\Http\Resources\Quiz\CategoryResource;
use App\Models\QuizCategory;

class QuestionService
{

	//craete/delete/update the category
	public function manageQuizzes($data)
	{
		try {

			$commonService = new CommonService();

			$displayName = $data['display_name'] ?? null;
			$description = $data['description'] ?? null;

			if (!empty($data['category'])) {

				$categoryIds = [];

				foreach ($data['category'] as $catUuid) {

					$category = Category::where('uuid', $catUuid)->first();

					if ($category) {
						$categoryIds[] = $category->id;
					}
				}
		}

			//delete the category 
			if (!empty($data['uuid']) && !empty($data['delete_status']) &&  $data['delete_status'] == Constants::BOOLEAN_TRUE_VALUE) {

				//get category using uuid for delete
				$quiz = Quiz::findBy('uuid', $data['uuid']); //get quiz data

				if (!$quiz) {
					return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);
				}

				$quiz->update([
					'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
					'status'     => Constants::BOOLEAN_FALSE_VALUE
				]);


				QuizCategory::where('quiz_id', $quiz->id)->update([
					'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
				]);



				return $commonService->successMessage(__('auth.delete', ['name' => 'quiz']), Constants::SUCCESS);
			} else if (!empty($data['uuid'])) { //update category name

				$quiz =  Quiz::findBy('uuid', $data['uuid']); //get category data
				if (!$quiz) {
					return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);
				}

				//unique display name check
				$check = $commonService->uniqueDisplayNameCheck($displayName, Quiz::class, null, $data['uuid']);
				if ($check) {
					return $commonService->error($check['message'], $check['code']);
				}

				$quiz->update([
					'display_name' => $displayName,
					'description'   => $description,
					'updated_by'   => Auth::id() ?? null
				]);


				QuizCategory::where('quiz_id', $quiz->id)->delete();

			
				foreach ($categoryIds as $catId) {

					QuizCategory::create([
						'quiz_id'     => $quiz->id,
						'category_id' => $catId
					]);
				}



				return $commonService->successMessage(__('auth.update', ['name' => 'quiz']), Constants::SUCCESS);
			} else {
				//create category

				$check = $commonService->uniqueDisplayNameCheck($displayName, Quiz::class, null, null);
				if ($check) {
					return $commonService->error($check['message'], $check['code']);
				}

				$quiz = Quiz::create([
					'uuid'          => $commonService->generateUuid(),
					'quiz_name'     => $commonService->generateName($displayName),
					'display_name'  => $displayName,
					'description'   => $description,
					'created_by'    => Auth::id() ?? null
				]);


				foreach($categoryIds as $catId) {

					QuizCategory::create([
						'quiz_id'     => $quiz->id,
						'category_id' => $catId
					]);
				}
				return $commonService->successMessage('quiz Created Successfully', Constants::SUCCESS);
			}
		} catch (Throwable $e) {
			Log::error('error in create quiz details', ['quiz error' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
			// throw new Exception($e->getMessage());
		}
	}

	//craete/delete/update the category
    public function manageCategory($data)
    {
        try {

            $commonService = new CommonService();

			foreach($data['category'] as $item){
				$displayName = $item['display_name'] ?? null;

				//delete the category 
				if (!empty($item['uuid']) && !empty($item['delete_status']) &&  $item['delete_status'] == Constants::BOOLEAN_TRUE_VALUE) {

					//get category using uuid for delete
					$category = Category::findBy('uuid', $item['uuid']); //get category data

					if (!$category) {
						return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);
					}

					$category->update([
						'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
						'status'     => Constants::BOOLEAN_FALSE_VALUE
					]);

					// return $commonService->successMessage(__('auth.delete', ['name' => 'Category']), Constants::SUCCESS);
				} else if (!empty($item['uuid'])) { //update category name

					$category =  Category::findBy('uuid', $item['uuid']); //get category data
					if (!$category) {
						return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);
					}

					//unique display name check
					$check = $commonService->uniqueDisplayNameCheck($displayName, Category::class, null, $item['uuid']);
					if ($check) {
						return $commonService->error($check['message'], $check['code']);
					}

					$category->update([
						'display_name' => $displayName,
						'updated_by'   => Auth::id() ?? null
					]);

					// return $commonService->successMessage(__('auth.update', ['name' => 'Category']), Constants::SUCCESS);
				} else {
					//create category

					//unique display name check
					$check = $commonService->uniqueDisplayNameCheck($displayName, Category::class, null, null);
					if ($check) {
						return $commonService->error($check['message'], $check['code']);
					}

					Category::create([
						'uuid'          => $commonService->generateUuid(),
						'category_name' => $commonService->generateName($displayName),
						'display_name'  => $displayName,
						'created_by'    => Auth::id() ?? null
					]);
					// return $commonService->successMessage('Category Created Successfully', Constants::SUCCESS);
				}
			}

			return $commonService->successMessage('Category processed successfully', Constants::SUCCESS);
		} catch (Throwable $e) {
            Log::error('error in create category details', ['module space' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
            // throw new Exception($e->getMessage());
        }
    }


	//crud for Questions
	public function manageQuestion($data)
	{
		try {

			DB::beginTransaction();

			$commonService = new CommonService();

			$category = Category::where('uuid', $data['category_uuid'])->first();
			if(!$category) return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);

			if($data['questions']){
				foreach($data['questions'] as $questionData){
					
					//save question
					$question = Questions::create([
						'uuid'     => $commonService->generateUuid(),
						'category_id' => $category->id,
						'question' => $questionData['question'],
						'type' 	   => $questionData['type'],
						'created_by' => Auth::id() ?? null
					]);

					//save option
					if (!empty($questionData['options'])) {
				        foreach ($questionData['options'] as $opt) {
				            Options::create([
				            	'uuid'     => $commonService->generateUuid(),
				                'question_id' => $question->id,
				                'option_text' => $opt['value'] ?? null,  // MCQ, True/False
				                'left_item'   => $opt['left_item']   ?? null,  // Match Answer
				                'right_item'  => $opt['right_item']  ?? null,  // Match Answer
				                'created_by' => Auth::id() ?? null
				            ]);
				        }
				    }

				    //save answer data
				    $answerData = ['question_id' => $question->id, 'created_by' => Auth::id() ?? null];

				    if (in_array($questionData['type'], ['Fill in the blank', 'Single Line', 'Multi Line'])) {
			        	// Store the answer text directly
			        	$answerData['uuid']     = $commonService->generateUuid();
			        	$answerData['correct_option'] = $questionData['answer']['correct_option'] ?? null;

			    	} else {

				        // MCQ and True/False — store matching option_text
				        $answerData['uuid']     = $commonService->generateUuid();
				        $answerData['correct_option'] = $questionData['answer']['correct_option'] ?? null;
			    	}

			    	Answers::create($answerData);
				}
			}

	    	DB::commit();

			return [
				'status' => true,
				'message' => 'Questions are created successfully'
			];

		}catch(Throwable $e){
			DB::rollBack();
			Log::error('error in manage questions', ['error' => $e->getMessage()]);
			return [
		        'status'  => Constants::BOOLEAN_FALSE_VALUE,
		        'message' => $e->getMessage(),
		        'code'    => Constants::SERVER_ERROR
		    ];
		}
	}

	
	public function getQuestionsList($uuid=null, $data = null)
	{
		try {

			$commonService = new CommonService();
			$categoryUuid = $data['category_uuid'] ?? null;
			$paginate = $data['paginate'] ?? null;

			$query = Questions::with([
					'options' => function($opt) {
						$opt->where('status', Constants::BOOLEAN_TRUE_VALUE)
							->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);
					 },
					  'answer' =>function($ans) {
						$ans->where('status', Constants::BOOLEAN_TRUE_VALUE)
							->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);
					 }
					])->where('status', Constants::BOOLEAN_TRUE_VALUE)->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);
			

			//get single question details
			if($uuid){
				$questions = $query->where('uuid', $uuid)->first();
				if(!$questions) return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);
				$result = new QuizResource($questions);

			}else if($categoryUuid){

				//get questions under given category with or without paginate
				$category = Category::where('uuid', $categoryUuid)->first();
				if(!$category) return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);

				$query = $query->where('category_id', $category->id);
				$questions = $paginate ? $query->inRandomOrder()->paginate($paginate) : $query->inRandomOrder()->get();
			
				if($questions->isEmpty()) return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);
				$result =  QuizResource::collection($questions);


			}else {  //get all question details	

				$questions = $paginate ? $query->inRandomOrder()->paginate($paginate) : $query->inRandomOrder()->get();
				
				if($questions->isEmpty())  return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);
				$result = QuizResource::collection($questions);
			}

			return [
				'status' 	=>  Constants::BOOLEAN_TRUE_VALUE,
				'message' 	=>  'Data fetched successfully',
				'data'		=>  $result,
				'code'      =>  Constants::SUCCESS
			];

		} catch(Throwable $e){
			Log::error('error in get question list', ['error' => $e->getMessage()]);
			return [
		        'status'  => Constants::BOOLEAN_FALSE_VALUE,
		        'message' => $e->getMessage(),
		        'code'    => Constants::SERVER_ERROR
		    ];
		}
	}


	//get category details
	public function getCategory($uuid = null, $paginate = null)
	{
		try {

			$commonService = new CommonService();

			$query = Category::where('status', Constants::BOOLEAN_TRUE_VALUE)
						->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);

			if($uuid){
				
				$category = $query->where('uuid', $uuid)->first();
				if (!$category) return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);
				$data =  new CategoryResource($category);
			} else {
				$category = $paginate ? $query->paginate($paginate) :  $query->get();
				if ($category->isEmpty()) return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);
				$data =  CategoryResource::collection($category);
			}

			return [
				'status'  =>  Constants::BOOLEAN_TRUE_VALUE,
				'message' =>  'Category Data fetched Successsfully',
				'data'	  =>  $data,
				'code'    =>  Constants::SUCCESS
			];


		} catch(Throwable $e){
			Log::error('error in get category details list', ['error' => $e->getMessage()]);
			return [
		        'status'  => Constants::BOOLEAN_FALSE_VALUE,
		        'message' => $e->getMessage(),
		        'code'    => Constants::SERVER_ERROR
		    ];	
		}
	}


	//get questions under category 
	public function getQuestionsForTest($data)
	{
		try{

			$commonService = new CommonService();
			$categoryUuid = $data['category_uuid'] ?? null;
			$limit = $data['limit'] ?? null;

			$query = Questions::with([
					'options' => function($opt) {
						$opt->where('status', Constants::BOOLEAN_TRUE_VALUE)
							->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);
					}
				])->where('status', Constants::BOOLEAN_TRUE_VALUE)->where('is_deleted', Constants::BOOLEAN_FALSE_VALUE);


			//get questions under given category with or without paginate
			$category = Category::where('uuid', $categoryUuid)->first();
			if(!$category) return $commonService->error(__('auth.category_not_found'), Constants::NOT_FOUND);

			//get question details under given category id
			$query = $query->where('category_id', $category->id);
			$questions = $limit ? $query->inRandomOrder()->limit($limit)->get() : $query->inRandomOrder()->get();
			if($questions->isEmpty()) return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);

			$QuizSession = QuizSession::create([
				'uuid'  => $commonService->generateUuid(),
				'user_id' => Auth::id(),
				'category_id' => $category->id,
				'total_questions' => $questions->count(),
				'session_status'  => 'in_progress',  // in_progress, completed
				'started_at' => now(),
        		'created_by'  => Auth::id()
			]);
			
			return [
				'status' 	=>  Constants::BOOLEAN_TRUE_VALUE,
				'message' 	=>  'Questions fetched successfully',
				'Quiz_session_uuid' => $QuizSession,
				'data'		=>  QuizResource::collection($questions),
				'code'      =>  Constants::SUCCESS
			];

		}catch(Throwable $e){
			Log::error('error in get question for test', ['error' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
			return [
				'status' => Constants::BOOLEAN_FALSE_VALUE,
				'message' => $e->getMessage(),
				'code'   => Constants::SERVER_ERROR
			];
		}
	}


	//user send the question and option then validate the answer
	public function submitAnswer($record)
	{
		try{

			$commonService = new CommonService();
			$user = Auth::id();

			$quizSession = QuizSession::where('uuid', $record['quiz_session_uuid'])->first();
			if(!$quizSession) return $commonService->error(__('auth.record_not_found'), Constants::NOT_FOUND);

			//check the logined user submit its owned session
			if($quizSession->user_id !== $user){
				return $commonService->error('You are not authorized to submit this session', Constants::FORBIDDEN);
			}


			//check this session is already completed
			if($quizSession->session_status === 'completed'){
				return $commonService->error('You have already complete this session question', Constants::FORBIDDEN);
			}

			foreach($record['answer'] as $data){

				//get the question details
				$question = Questions::findBy('uuid', $data['question_uuid']);

				$alreadyAttemptedQuestion = QuizResults::where('question_id', $question->id)
											->where('user_id', $user)->where('quiz_session_id', $quizSession->id)
											->where('is_correct', true)->exists();

				if($alreadyAttemptedQuestion){
					return $commonService->error('You already attempt to this question', Constants::FORBIDDEN);
				}

				$selectedOptions = null;
				$typedAnswer 	 = null;
				$isCorrect 		 = null;
				$score 			 = 0;
				$submittedAt     = now();
				$timeTakenSeconds = $submittedAt->diffInSeconds($quizSession->started_at);

				//get the option details under the questions
				if(in_array($question->type, ['MCQ', 'True/False'])){

					$selectedOptions = Options::getBy('question_id', $question->id, 'uuid', $data['option_uuid']);
					$correctAnswer 	 = $question->answer()->first();
					$isCorrect 		 = ($selectedOptions->option_text === $correctAnswer->correct_option);
					$score 			 = $isCorrect ? 10 : 0;
				} 

				//check the answer for single, multi line, fill in the blank
				if(in_array($question->type, ['Fill in the blank', 'Single Line', 'Multi Line'])){

					$typedAnswer 	= $data['typed_answer'] ?? null;
					$correctAnswer  = $question->answer()->first();

					if($question->type === 'Fill in the blank'){
						$isCorrect = (strtolower(trim($typedAnswer)) === strtolower(trim($correctAnswer->correct_option)));
						$score 	   = $isCorrect ? 10 : 0;

					}else if(in_array($question->type, ['Single Line', 'Multi Line'])){
						$typedAnswer = $data['typed_answer'] ?? null;
						$isCorrect 	 = null;
						$score 		 = null;
					}
				}
				
				//create QuizResult
				QuizResults::create([
					'uuid' 			=> $commonService->generateUuid(),
					'user_id' 		=> $user,
					'quiz_session_id'	=> $quizSession->id,
					'question_id' 	=> $question->id,
					'option_id' 	=> $selectedOptions->id ?? null,
					'answer_text'	=> $typedAnswer,
					'is_correct' 	=> $isCorrect,
					'score' 		=> $score,
					'created_by'	=> $user,
					'submitted_at'  => $submittedAt,
					'time_taken_seconds'  => $timeTakenSeconds
				]);
			}

			//update the quiz session after submit the answer
			$quizSession->update([
				'session_status' 	  => 'completed', 
				'submitted_at' 		  => $submittedAt,
				'time_taken_seconds'  => $timeTakenSeconds
			]);

			//get the result of this question session result
			$result = QuizResults::where('quiz_session_id', $quizSession->id)->get();

			$resultData = [
				'totalQuestions' => $result->count(),
				'correct'		 => $result->where('is_correct', true)->count(),
				'wrong'			 => $result->where('is_correct', false)->count(),
				'totalScore'	 => $result->sum('score'),
				'maxScore'		 => $result->count() * 10,
				'started_at'	 => $quizSession->started_at,
				'submitted_at'	 => $submittedAt,
				'time_taken_seconds'	=> $timeTakenSeconds
			];


			//get the submited questions and other details
			$details = $result->map(function($questionDetail){
				$questionData = Questions::find($questionDetail->question_id);

				return [
					'Question' => $questionData->question,
					'Type'	   => $questionData->type,
					'your_answer' => $questionDetail->answer_text ?? Options::find($questionDetail->option_id)->option_text,
					'is_correct'  => $questionDetail->is_correct,
					'score'		  => $questionDetail->score,
				];
			});

			return [
				'status'  => Constants::BOOLEAN_TRUE_VALUE,
				'message' => 'Your answer has been submited',
				'data'	  => [
					'Summary' => $resultData,
					'details' => $details
				],
				'code'    => Constants::SUCCESS
			];

		}catch(Throwable $e){
			Log::error('error in submit answer in service', ['error' => $e->getMessage()]);
			return [
		        'status'  => Constants::BOOLEAN_FALSE_VALUE,
		        'message' => $e->getMessage(),
		        'code'    => Constants::SERVER_ERROR
		    ];
		}
	}

}

<?php

namespace App\Services\Quiz;

use Throwable;
use Exception;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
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

use App\Imports\QuestionsImport;

class QuestionService
{

	//create/delete/update the category
	public function manageQuizzes($data)
	{
		try {

			$commonService = new CommonService();

			$displayName = $data['display_name'] ?? null;
			$description = $data['description'] ?? null;
			$category = $data['category'] ?? null;

		
			//delete the category 
			if (!empty($data['uuid']) && !empty($data['delete_status']) &&  $data['delete_status'] == Constants::BOOLEAN_TRUE_VALUE) {

				//get quizz using uuid for delete
				$quiz = Quiz::findBy('uuid', $data['uuid']); //get quiz data

				if (!$quiz) {
					return $commonService->error(__('auth.quiz_not_found'), Constants::NOT_FOUND);
				}

				$quiz->update([
					'is_deleted' => Constants::BOOLEAN_TRUE_VALUE,
					'status'     => Constants::BOOLEAN_FALSE_VALUE
				]);

				return $commonService->successMessage(__('auth.delete', ['name' => 'quiz']), Constants::SUCCESS);

			} else if (!empty($data['uuid'])) { //update quizz name

				$quiz =  Quiz::findBy('uuid', $data['uuid']); //get quizz data
				if (!$quiz) {
					return $commonService->error(__('auth.quiz_not_found'), Constants::NOT_FOUND);
				}

				//unique display name check
				$check = $commonService->uniqueDisplayNameCheck($displayName, Quiz::class, null, $data['uuid']);
				if ($check) {
					return $commonService->error($check['message'], $check['code']);
				}

				$quiz->update([
					'display_name'  => $displayName,
					'description'   => $description,
					'updated_by'    => Auth::id() ?? null
				]);

				return $commonService->successMessage(__('auth.update', ['name' => 'quiz']), Constants::SUCCESS);

			} else {

				// create quizz
				$check = $commonService->uniqueDisplayNameCheck($displayName, Quiz::class, null, null);
				if ($check) {
					return $commonService->error($check['message'], $check['code']);
				}

				$quiz = Quiz::create([
					'uuid'          => $commonService->generateUuid(),
					'quiz_name'     => $commonService->generateName($displayName),
					'category'      => $category,
					'display_name'  => $displayName,
					'description'   => $description,
					'created_by'    => Auth::id() ?? null
				]);

				return $commonService->successMessage(__('auth.create', ['name' => 'Quiz']), Constants::SUCCESS);
			}
		} catch (Throwable $e) {
			Log::error('error in create quiz details', ['quiz error' => $e->getMessage(), 'line' => $e->getLine(), 'file' => $e->getFile()]);
			throw new Exception($e->getMessage());
		}
	}


	//crud for Questions
	public function manageQuestion($data)
	{
		try {

			DB::beginTransaction();

			$commonService = new CommonService();

			if($data['questions']){
				foreach($data['questions'] as $questionData){

					//update question details 
					if(!empty($questionData['question_uuid'])){

						$question = Questions::findBy('uuid', $questionData['question_uuid']);
						if (!$question) continue;

						//update question data
						if(array_intersect_key($questionData, array_flip(['type', 'difficulty', 'points', 'question', 'explanation']))){

							if(isset($questionData['question'])){
								$uniqueDisplayName = Questions::where('question', $questionData['question'])->exists();
							    if($uniqueDisplayName){
							    	return $commonService->error('The question ' . "{$questionData['question']} " . __('auth.already_exists_error'), Constants::FORBIDDEN);
							    }
							}

							$questions = $this->createQuestion($questionData, $question, null);
							$updateExistData = array_intersect_key($questions, $questionData);

							if(!empty($updateExistData)){
								$updateExistData['updated_by'] = Auth::id();
								$question->update($updateExistData);
							}
						}

						//update option or delete option
						if(!empty($questionData['options'])){
							//deleet the option
							foreach($questionData['options'] as $opt){
								if(isset($opt['option_uuid']) && (isset($opt['delete_status']) && $opt['delete_status'] == true)){
									$existOption = Options::findBy('uuid', $opt['option_uuid']);
									$existOption->update([
										'status' => Constants::BOOLEAN_FALSE_VALUE,
										'is_deleted' => Constants::BOOLEAN_TRUE_VALUE
									]);
								}else if(isset($opt['option_uuid']) && ($opt['value'] || $opt['is_correct'])){

									//update option
									$existOption = Options::findBy('uuid', $opt['option_uuid']);
									$existOption->update([
										'option_text' => $opt['value'] ?? $existOption->option_text,
										'is_correct'  => $opt['is_correct'] ?? $existOption->is_correct
									]);

								}else { //add option 
									$this->createOption($question, $opt);
								}
							}
						}

						//get list of created question
						$questionList = $this->getQuestionsList($questionData['question_uuid'], null);
					}

					//create questions details
					else {

						$quiz = Quiz::where('uuid', $data['quiz_uuid'])->first();
					    if(!$quiz) return $commonService->error(__('auth.quiz_not_found'), Constants::NOT_FOUND);

					    $uniqueDisplayName = Questions::where('question', $questionData['question'])->exists();
					    if($uniqueDisplayName){
					    	return $commonService->error('The Question' . "{$questionData['question']} " . __('auth.already_exists_error'), Constants::FORBIDDEN);
					    }

						//create question
					    $createQuestion = $this->createQuestion($questionData, null, $quiz); 
					    if(!empty($createQuestion)){
					    	$question = Questions::create([...$createQuestion, 'created_by' => Auth::id()]);
					    }
					    	

						//save option
						if (!empty($questionData['options'])) {
					        foreach ($questionData['options'] as $opt) {
					            $this->createOption($question, $opt);
					        }
					    }

					    //save answer data
					    $answerData = ['question_id' => $question->id, 'created_by' => Auth::id() ?? null];

					    if (in_array($questionData['type'], ['fill_in_the_blank'])) {

				        	// Store the answer text directly
				        	$answerData['uuid']  = $commonService->generateUuid();
				        	$answerData['correct_answer'] = $questionData['answer'] ?? null;

				        	Answers::create($answerData);
				    	}

				    	//get list of created question
						$questionList = $this->getQuestionsList(null, $data['quiz_uuid']);
				    }
				}
			}

			

	    	DB::commit();

			return [
				'status'  => true,
				'message' => __('auth.create', ['name' => 'Questions']),
				'data' 	  => $questionList['data']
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


	//create questionData
	public function createQuestion($questionData = null, $question = null, $quiz=null)
	{

			$commonService = new CommonService();

			$data = [
				'uuid'     => $question->uuid ?? $commonService->generateUuid(),
				'quiz_id'  => $quiz->id  ?? $question->quiz_id ?? null,
				'question' => $questionData['question'] ?? $question->question ?? null,
				'type' 	   => $questionData['type'] ?? $question->type ?? null,
				'points'   => $questionData['points'] ?? $question->points ?? null,
				'difficulty'   => $questionData['difficulty'] ?? $question->difficulty ?? null,
				'explanation'  => $questionData['explanation'] ?? $question->explanation ?? null
			];
			return $data;
	}

	//create Option
	public function createOption($question, $opt)
	{
		$commonService = new CommonService();

		Options::create([
			'uuid'     => $commonService->generateUuid(),
			'question_id' => $question->id,
			'option_text' => $opt['value'] ?? null,  // MCQ, True/False
			'is_correct'  => $opt['is_correct'] ?? false,
			'created_by'  => Auth::id() ?? null
		]);
	}


	//detail view or get question list
	public function getQuestionsList($uuid=null, $data = null)
	{
		try {

			$commonService = new CommonService();
			$quizUuid = $data['quiz_uuid'] ?? null;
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

			}else if($quizUuid){

				//get questions under given category with or without paginate
				$quiz = Quiz::where('uuid', $quizUuid)->first();
				if(!$quiz) return $commonService->error(__('auth.quiz_not_found'), Constants::NOT_FOUND);

				$query = $query->where('quiz_id', $quiz->id);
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


	//import question data
	public function importQuestionData($data)
	{
		try{

			Excel::import(new QuestionsImport, $data->file('question_file'), $data['quiz_uuid']);
			return [
				'status'  => Constants::BOOLEAN_TRUE_VALUE,
				'message' => 'Import Successsfully',
				'code' => Constants::SUCCESS
			];

		}catch(Throwable $e){
			Log::error('error in import question using excel', ['erron in sericefile' => $e->getMessage()]);
		}
	}

}

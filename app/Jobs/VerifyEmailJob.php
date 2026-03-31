<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Services\CommonService;



class VerifyEmailJob implements ShouldQueue
{
    use Queueable;

    protected $data;
    protected ?string $verificationLink;
    protected $type;

    public $tries = 3;
    public $backoff = 0;

    public function __construct(array $data, ?string $verificationLink, string $type)
    {
        $this->data = $data;
        $this->verificationLink = $verificationLink;
        $this->type = $type;
    }

    /**
     * Execute the job.
     */

    public function handle(CommonService $CommonService): void
    {

        switch ($this->type) {

            case 'verify':
                $CommonService->sendVerifyEmail($this->data, $this->verificationLink);
                break;

            case 'forgot':
                $CommonService->sendForgotPasswordEmail($this->data, $this->verificationLink);
                break;
        }
    }
}

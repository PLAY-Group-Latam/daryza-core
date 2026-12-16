<?php

namespace App\Http\Web\Services\JobsPortal;

use App\Http\Web\DTO\JobsPortal\ApplicationData;
use App\Models\JobsPortal\Application;
use App\Models\JobsPortal\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Mail\Job\JobApplicationReceived;
use App\Jobs\SendEmailJob;
use App\Mail\Job\JobsRequest as JobsRequestMail;
use App\Models\Settings\DestinationEmail;
use App\Services\Mail\DestinationEmailResolver;


class ApplicationService
{
    public function __construct(
        private readonly ApplicationCvStorageService $cvStorageService,
        private readonly DestinationEmailResolver $destinationEmailResolver,
    ) {}

    public function paginate(array $filters, int $perPage = 10)
{
    $query = Application::query()->with('job');

    if (!empty($filters['email'])) {
        $search = "%" . trim($filters['email']) . "%";
        
        $query->where(function ($q) use ($search) {
            $q->where('email', 'ilike', $search)
              ->orWhere('phone', 'ilike', $search)
             
              ->orWhereRaw("CONCAT(first_name, ' ', last_name) ilike ?", [$search])
              
              ->orWhere('first_name', 'ilike', $search)
              ->orWhere('last_name', 'ilike', $search);
        });
    }

    if (!empty($filters['job_id'])) {
        $query->where('job_id', $filters['job_id']);
    }

    return $query->latest()->paginate($perPage)->withQueryString();
}

    public function create(ApplicationData $data): Application
    {
        return DB::transaction(function () use ($data) {
            Job::query()->findOrFail($data->jobId);

            $cvPath = $this->cvStorageService->store($data->cv, $data->jobId);

            $application = Application::create([
                'first_name' => $data->firstName,
                'last_name'  => $data->lastName,
                'email'      => $data->email,
                'phone'      => $data->phone,
                'cv_path'    => $cvPath,
                'job_id'     => $data->jobId,
            ])->load('job.area', 'job.place');

            $adminEmail = $this->destinationEmailResolver->resolve(DestinationEmail::PAGE_WORK_WITH_US);

            // Aviso al equipo (Admin → Correos de destino → "Trabajos")
            SendEmailJob::dispatch(
                new JobsRequestMail($application->toArray()),
                $adminEmail
            );

            // Confirmación al candidato
            SendEmailJob::dispatch(
                new JobApplicationReceived($application->toArray()),
                $application->email
            );

            return $application;
        });
    }

    public function delete(Application $application): void
    {
        $application->delete();
    }
}

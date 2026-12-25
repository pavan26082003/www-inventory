<?php
namespace Api\V1\HRMS\RecruitmentV2;

class RecruitmentHiringApiController extends RecruitmentV2BaseApiController
{
    public function vacancies()
    {
        if ($e = $this->guard('workforce.view')) { return $e; }
        return $this->ok(function () {
            return array('vacancies' => $this->model->vacancyCatalog($this->getHrmsBrandId()));
        }, 'Employee Master vacancies loaded.');
    }

    public function jobs()
    {
        if ($e = $this->guard('jobs.view')) { return $e; }
        return $this->ok(function () {
            return array('jobs' => $this->model->jobs($this->getHrmsBrandId(), array(
                'status' => (string)($this->request->getGet('status') ?? ''),
                'limit' => (int)($this->request->getGet('limit') ?? 100),
            )));
        }, 'Job cards loaded.');
    }

    public function jobDetail()
    {
        if ($e = $this->guard('jobs.view')) { return $e; }
        $id = max(0, (int)$this->request->getGet('id'));
        return $this->ok(function () use ($id) {
            $job = $this->model->jobDetail($this->getHrmsBrandId(), $id);
            if (empty($job)) { throw new \InvalidArgumentException('Job card was not found.'); }
            return $job;
        }, 'Job card loaded.');
    }

    public function createJob()
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        if ($e = $this->guard('jobs.manage')) { return $e; }
        $data = $this->input();
        return $this->ok(function () use ($data) {
            return $this->model->createJobFromVacancy($this->getHrmsBrandId(), $this->getHrmsUserId(), $data);
        }, 'Job card created from approved Employee Master vacancy.');
    }

    public function updateJob()
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        if ($e = $this->guard('jobs.manage')) { return $e; }
        $data = $this->input();
        $id = $this->id($data, 'job_id');
        return $this->ok(function () use ($id, $data) {
            return $this->model->updateJob($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $data);
        }, 'Job card updated.');
    }

    public function jobAction($action = '')
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        if ($e = $this->guard('jobs.manage')) { return $e; }
        $data = $this->input();
        $id = $this->id($data, 'job_id');
        return $this->ok(function () use ($id, $action) {
            return $this->model->jobAction($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), (string)$action);
        }, 'Job status updated.');
    }
}

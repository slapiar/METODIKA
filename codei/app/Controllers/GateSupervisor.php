<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\IniSessionModel;
use App\Models\IniStepModel;
use App\Models\IniEvidenceModel;
use App\Models\GateStateModel;

class GateSupervisor extends BaseController
{
    public function createSession()
    {
        $data = $this->request->getJSON(true);

        $sessionModel = new IniSessionModel();
        $id = $sessionModel->insert([
            'project_name' => $data['project_name'] ?? 'UNKNOWN',
            'agent_name'   => $data['agent_name'] ?? 'AI',
            'gate_state'   => 'locked',
        ]);

        return $this->response->setJSON(['session_id' => $id]);
    }

    public function getSession($id)
    {
        $sessionModel = new IniSessionModel();
        $session = $sessionModel->find($id);

        return $this->response->setJSON($session);
    }

    public function updateStep($sessionId)
    {
        $data = $this->request->getJSON(true);

        $stepModel = new IniStepModel();
        $stepModel->save([
            'session_id'   => $sessionId,
            'step_number'  => $data['step_number'],
            'name'         => $data['name'],
            'status'       => $data['status'],
            'validated_at' => $data['status'] === 'valid' ? date('Y-m-d H:i:s') : null,
        ]);

        return $this->response->setJSON(['status' => 'step updated']);
    }

    public function getSteps($sessionId)
    {
        $stepModel = new IniStepModel();
        $steps = $stepModel->where('session_id', $sessionId)->orderBy('step_number')->findAll();

        return $this->response->setJSON($steps);
    }

    public function addEvidence($stepId)
    {
        $data = $this->request->getJSON(true);

        $evidenceModel = new IniEvidenceModel();
        $evidenceModel->insert([
            'step_id'    => $stepId,
            'type'       => $data['type'],
            'content'    => $data['content'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['status' => 'evidence added']);
    }

    public function getEvidence($stepId)
    {
        $evidenceModel = new IniEvidenceModel();
        $evidence = $evidenceModel->where('step_id', $stepId)->findAll();

        return $this->response->setJSON($evidence);
    }

    public function getGateState($sessionId)
    {
        $stepModel = new IniStepModel();
        $steps = $stepModel->where('session_id', $sessionId)->findAll();

        $valid = 0;
        $invalid = false;

        foreach ($steps as $step) {
            if ($step['status'] === 'invalid') {
                $invalid = true;
                break;
            }
            if ($step['status'] === 'valid') {
                $valid++;
            }
        }

        if ($invalid) {
            $state = 'locked';
        } elseif ($valid < 15) {
            $state = 'verifying';
        } else {
            $state = 'open';
        }

        $gateStateModel = new GateStateModel();
        $gateStateModel->insert([
            'session_id' => $sessionId,
            'state'      => $state,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['state' => $state]);
    }

    public function purgeCache($sessionId)
    {
        // Tvoj projekt môže mať vlastnú logiku, zatiaľ placeholder:
        return $this->response->setJSON(['status' => 'cache purged']);
    }

    public function submitStep()
    {
        // Placeholder pre tvoju diagnostickú logiku
        return $this->response->setJSON(['status' => 'step submitted']);
    }
    public function getAllSessions()
{
    $sessionModel = new IniSessionModel();
    return $this->response->setJSON(
        $sessionModel->orderBy('id', 'DESC')->findAll()
    );
}
}
    public function evaluatePermissionGate(): ResponseInterface
    {
        try {
            $data = $this->jsonObject();
            if ($data === null) {
                return $this->validationError();
            }

            $gateCheckReference = $this->validatedText($data['gate_check_reference'] ?? null, 1, 191);
            $actorReference = $this->validatedText($data['actor_reference'] ?? null, 1, 191);
            $roleReference = $this->validatedText($data['role_reference'] ?? null, 1, 191);
            $artCode = is_string($data['required_liberal_art_code'] ?? null)
                ? strtoupper(trim($data['required_liberal_art_code']))
                : '';

            $personalAuthority = $this->boundedInteger($data['personal_authority_active'] ?? null, 0, 1);
            $otherCompetencies = $this->boundedInteger($data['other_competencies_passed'] ?? null, 0, 1);
            $hasRunId = array_key_exists('run_id', $data) && $data['run_id'] !== null && $data['run_id'] !== '';
            $runId = $hasRunId ? $this->positiveId($data['run_id']) : null;
            if ($hasRunId && $runId === null) {
            return $this->validationError();
            }


            $requiredArt = LiberalArt::tryFrom($artCode);

            if (
                $gateCheckReference === null
                || $actorReference === null
                || $roleReference === null
                || $requiredArt === null
                || $personalAuthority === null
                || $otherCompetencies === null
            ) {
                return $this->validationError();
            }

            $service = RolePermissionGateServiceFactory::fromDefaultConnection();
            $decision = $service->evaluateForRole(
                gateCheckReference: $gateCheckReference,
                actorReference: $actorReference,
                roleReference: $roleReference,
                requiredLiberalArt: $requiredArt,
                personalAuthorityActive: $personalAuthority,
                otherCompetenciesPassed: $otherCompetencies,
                checkedAt: new DateTimeImmutable('now'),
                runId: $runId,
            );

            return $this->json([
                'ok' => true,
                'granted' => $decision->isGranted(),
                'permission_validated' => $decision->permissionValidated,
                'gate_outcome' => $decision->gateOutcome,
                'evaluation_id' => $decision->evaluationId,
                'competence_gate_passed' => $decision->competenceGatePassed,
                'csrfHash' => csrf_hash(),
            ], $decision->isGranted() ? 200 : 403);
        } catch (Throwable $exception) {
            return $this->caught($exception, 'ROLE_PERMISSION_GATE_FAILED');
        }
    }

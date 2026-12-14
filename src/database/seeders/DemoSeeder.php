<?php

namespace Database\Seeders;

use App\Enums\AnswerOrigin;
use App\Enums\ApplicationStatus;
use App\Enums\Confidence;
use App\Enums\CriterionEvidenceType;
use App\Enums\CriterionResult;
use App\Enums\CriterionType;
use App\Enums\Difficulty;
use App\Enums\ExamMode;
use App\Enums\FindingVerdict;
use App\Enums\MaterialType;
use App\Enums\PlanStatus;
use App\Enums\PortfolioProjectStatus;
use App\Enums\PrepTaskStatus;
use App\Enums\PrepTaskType;
use App\Enums\QuestionCategory;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Enums\RequirementOrigin;
use App\Enums\RequirementStatus;
use App\Enums\ResearchKind;
use App\Enums\ResearchReportStatus;
use App\Enums\RoleFamily;
use App\Enums\Seniority;
use App\Enums\SkillCategory;
use App\Enums\TargetStatus;
use App\Enums\WorkMode;
use App\Models\AiRun;
use App\Models\Application;
use App\Models\ApplicationMaterial;
use App\Models\BankQuestion;
use App\Models\CandidateProfile;
use App\Models\DailyCommitment;
use App\Models\DailyLog;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\ExamTopic;
use App\Models\InterviewQuestion;
use App\Models\PeriodVerdict;
use App\Models\PlanVersion;
use App\Models\PortfolioProject;
use App\Models\PrepPhase;
use App\Models\PrepPlan;
use App\Models\PrepTask;
use App\Models\Requirement;
use App\Models\ResearchFinding;
use App\Models\ResearchReport;
use App\Models\Skill;
use App\Models\Story;
use App\Models\Target;
use App\Models\User;
use App\Models\UserSkill;
use App\Models\WeeklyObjective;
use App\Models\WeeklyReview;
use App\Services\Domain\GapCalculator;
use App\Services\Domain\ReadinessIndex;
use App\Services\Exams\MasteryCalculator;
use App\Services\Verdicts\EvaluationContext;
use App\Services\Verdicts\VerdictEngine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = $this->demoUser();

        $profile = CandidateProfile::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'headline' => 'Linux systems engineer moving into SRE',
                'summary' => 'Seis años manteniendo Linux, backups y redes en producción. Quiero un rol SRE con Kubernetes, observabilidad y SLOs.',
                'years_experience' => 6,
                'current_role' => 'Linux Systems Engineer',
                'location' => 'Amsterdam, Netherlands',
                'work_authorization' => 'EU citizen',
                'links' => ['github' => 'https://github.com/example', 'linkedin' => 'https://linkedin.com/in/example'],
                'weekly_hours_available' => 10,
                'preferred_study_days' => ['tuesday', 'thursday', 'saturday'],
                'languages' => [['code' => 'es', 'level' => 'native'], ['code' => 'en', 'level' => 'c1']],
                'cv_text' => 'Demo CV text. Replace it with your real CV.',
            ],
        );

        $skills = $this->skills();
        $this->userSkills($user, $skills);

        $target = Target::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'company_name' => 'Northwind Reliability',
                'role_title' => 'Senior Site Reliability Engineer',
            ],
            [
                'candidate_profile_id' => $profile->id,
                'company_website' => 'https://northwind.example',
                'role_family' => RoleFamily::Sre,
                'seniority' => Seniority::Senior,
                'location' => 'Amsterdam, Netherlands',
                'work_mode' => WorkMode::Hybrid,
                'job_posting_url' => 'https://northwind.example/jobs/sre',
                'job_description' => "# Senior Site Reliability Engineer\n\nNorthwind Reliability runs a multi-tenant platform for logistics customers. The team owns Kubernetes, Terraform, Prometheus, SLOs and incident response.\n\nYou will: design reliable services, improve observability, reduce toil and lead incident reviews. You must have strong Linux fundamentals, production Kubernetes, Terraform, Prometheus and on-call experience.",
                'salary_range' => 'EUR 80,000 - 95,000',
                'source' => 'Company careers page',
                'process_language' => 'en',
                'application_deadline' => now()->addWeeks(4)->toDateString(),
                'target_ready_date' => now()->addWeeks(6)->toDateString(),
                'priority' => 5,
                'status' => TargetStatus::Preparing,
                'template_key' => 'sre-devops-platform',
                'known_company_notes' => 'Referral from a former colleague in the platform team.',
            ],
        );

        if (! $target->wasRecentlyCreated) {
            return;
        }

        $topics = $this->examTopics();
        $requirements = $this->requirements($target, $skills, $topics);
        app(GapCalculator::class)->sync($target);
        $readiness = app(ReadinessIndex::class)->calculate($target);
        $target->update(['readiness_index' => $readiness->index]);

        $plan = $this->plan($target, $user, $requirements);
        $this->stories($user, $requirements);
        $this->research($target);
        $this->examData($user, $topics);
        $this->application($user, $target);
        $this->verdicts($target, $user, $plan);
    }

    protected function demoUser(): User
    {
        $email = (string) (config('admin.email') ?: 'demo@gmtj.local');

        return User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => config('admin.name') ?: 'Demo Candidate',
                'password' => Hash::make(config('admin.password') ?: 'DemoPassword-2026!'),
                'locale' => 'es',
                'email_verified_at' => now(),
            ],
        );
    }

    /** @return array<string, Skill> */
    protected function skills(): array
    {
        $definitions = [
            'linux' => ['Linux', 'Domain', ['gnu/linux'], SkillCategory::Domain],
            'linux.troubleshooting' => ['Linux troubleshooting', 'Troubleshooting de Linux', ['troubleshooting linux'], SkillCategory::Practice],
            'kubernetes' => ['Kubernetes', 'Kubernetes', ['k8s'], SkillCategory::Tool],
            'terraform' => ['Terraform', 'Terraform', ['opentofu'], SkillCategory::Tool],
            'prometheus' => ['Prometheus', 'Prometheus', ['promql'], SkillCategory::Tool],
            'grafana' => ['Grafana', 'Grafana', [], SkillCategory::Tool],
            'slo' => ['SLOs and error budgets', 'SLOs y error budgets', ['slo', 'sli', 'error budget'], SkillCategory::Concept],
            'incidents' => ['Incident response', 'Respuesta a incidentes', ['on-call', 'incident commander'], SkillCategory::Practice],
            'python' => ['Python', 'Python', [], SkillCategory::Tool],
            'git' => ['Git', 'Git', [], SkillCategory::Tool],
            'ansible' => ['Ansible', 'Ansible', [], SkillCategory::Tool],
            'aws' => ['AWS', 'AWS', [], SkillCategory::Tool],
        ];

        $skills = [];

        foreach ($definitions as $slug => [$en, $es, $aliases, $category]) {
            $skills[$slug] = Skill::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => ['en' => $en, 'es' => $es],
                    'category' => $category,
                    'aliases' => $aliases,
                ],
            );
        }

        return $skills;
    }

    /** @param array<string, Skill> $skills */
    protected function userSkills(User $user, array $skills): void
    {
        $levels = [
            'linux' => 3,
            'linux.troubleshooting' => 3,
            'kubernetes' => 1,
            'terraform' => 2,
            'prometheus' => 2,
            'grafana' => 2,
            'slo' => 1,
            'incidents' => 3,
            'python' => 3,
            'git' => 4,
            'ansible' => 3,
            'aws' => 1,
        ];

        foreach ($levels as $slug => $level) {
            UserSkill::query()->updateOrCreate(
                ['user_id' => $user->id, 'skill_id' => $skills[$slug]->id],
                [
                    'level' => $level,
                    'last_assessed_on' => now()->subWeek()->toDateString(),
                    'source' => 'self',
                    'evidence' => $level >= 3 ? 'Production experience described in the profile.' : null,
                ],
            );
        }
    }

    /** @return array<string, ExamTopic> */
    protected function examTopics(): array
    {
        $definitions = [
            'linux.advanced' => ['Linux advanced', 'Linux avanzado'],
            'kubernetes' => ['Kubernetes', 'Kubernetes'],
            'terraform' => ['Terraform', 'Terraform'],
            'observability' => ['Observability', 'Observabilidad'],
            'sre.practices' => ['SRE practices', 'Prácticas SRE'],
        ];

        $topics = [];

        foreach ($definitions as $slug => [$en, $es]) {
            $topics[$slug] = ExamTopic::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => ['en' => $en, 'es' => $es]],
            );
        }

        return $topics;
    }

    /**
     * @param  array<string, Skill>  $skills
     * @param  array<string, ExamTopic>  $topics
     * @return array<int, Requirement>
     */
    protected function requirements(Target $target, array $skills, array $topics): array
    {
        $rows = [
            ['Producción de Linux, systemd y troubleshooting avanzado', 'linux', 3, 4, 'must_have', 1.5, 'Strong Linux fundamentals are required.', ['linux.advanced']],
            ['Kubernetes en producción: workloads, red, storage y troubleshooting', 'kubernetes', 3, 1, 'must_have', 2.0, 'Production Kubernetes experience.', ['kubernetes']],
            ['Terraform para infraestructura reproducible', 'terraform', 2, 1, 'must_have', 1.5, 'Terraform and CI-driven infrastructure.', ['terraform']],
            ['Prometheus y PromQL para alertas fiables', 'prometheus', 2, 1, 'must_have', 1.5, 'Prometheus and alerting experience.', ['observability']],
            ['Diseñar SLI/SLO y gestionar error budgets', 'slo', 2, 0, 'must_have', 1.5, 'Define and operate SLOs with product teams.', ['sre.practices']],
            ['Liderar respuesta a incidentes y postmortems', 'incidents', 2, 2, 'must_have', 1.5, 'Lead incident reviews without blame.', ['sre.practices']],
            ['Automatizar toil con Python', 'python', 3, 2, 'nice_to_have', 1.0, 'Scripting and automation.', []],
            ['Git y revisión de cambios', 'git', 2, 3, 'implicit', 0.5, 'Collaborative engineering.', []],
            ['Ansible para configuración', 'ansible', 1, 0, 'nice_to_have', 0.8, 'Configuration management.', []],
            ['Fundamentos de AWS (IAM, red, cómputo)', 'aws', 2, 0, 'nice_to_have', 1.0, 'Cloud platform experience.', []],
            ['Diseño de sistemas distribuidos y trade-offs', null, 3, 1, 'must_have', 1.2, 'Design reliable distributed systems.', []],
            ['Comunicación escrita de incidentes y decisiones', null, 3, 2, 'must_have', 1.2, 'Write clear incident reviews and ADRs.', []],
            ['Experiencia real de on-call', 'incidents', 2, 1, 'implicit', 1.0, 'Participate in an on-call rotation.', ['sre.practices']],
            ['Inglés profesional para un equipo distribuido', null, 3, 2, 'implicit', 0.8, 'Work in a distributed team.', []],
            ['Bases de datos PostgreSQL en producción', null, 1, 0, 'nice_to_have', 0.8, 'PostgreSQL operations are a plus.', []],
            ['Certificación CKA valorable', null, 2, 0, 'nice_to_have', 0.5, 'CKA is a plus.', ['kubernetes']],
        ];

        $requirements = [];

        foreach ($rows as $index => [$description, $skillKey, $targetLevel, $currentLevel, $type, $weight, $quote, $topicKeys]) {
            $requirement = Requirement::query()->create([
                'target_id' => $target->id,
                'skill_id' => $skillKey !== null ? $skills[$skillKey]->id : null,
                'description' => $description,
                'type' => $type,
                'origin' => RequirementOrigin::JobDescription,
                'evidence_quote' => $quote,
                'target_level' => $targetLevel,
                'weight' => $weight,
                'status' => RequirementStatus::Accepted,
                'current_level' => $currentLevel,
                'current_level_source' => 'self',
                'assessed_at' => now(),
            ]);

            foreach ($topicKeys as $topicKey) {
                $requirement->examTopics()->syncWithoutDetaching([$topics[$topicKey]->id]);
            }

            $requirements[] = $requirement;
        }

        return $requirements;
    }

    /** @param array<int, Requirement> $requirements */
    protected function plan(Target $target, User $user, array $requirements): PrepPlan
    {
        $plan = PrepPlan::query()->create([
            'target_id' => $target->id,
            'user_id' => $user->id,
            'version' => 1,
            'status' => PlanStatus::Committed,
            'weekly_hours' => 10,
            'start_date' => now()->subWeek()->toDateString(),
            'target_ready_date' => now()->addWeeks(5)->toDateString(),
            'committed_at' => now()->subWeek(),
            'focus' => ['must_haves_first' => true, 'format' => ['docs', 'labs']],
        ]);

        $phaseRows = [
            ['Diagnóstico', 1, 0, 7, 'Investigar, validar requisitos y medir la distancia real.', ['Investigación revisada', 'Requisitos aceptados', 'Plan v1 comprometido']],
            ['Fundamentos', 2, 7, 14, 'Cerrar Linux, Kubernetes y Terraform hasta nivel 2.', ['Todos los imprescindibles ≥ 1', '50 % en nivel ≥ 2']],
            ['Práctica', 3, 14, 32, 'Laboratorios y proyecto de portfolio publicable.', ['Proyecto publicado', 'Cobertura de 3 imprescindibles']],
            ['Entrevistas', 4, 28, 40, 'Historias, simulacros y exámenes de los temas débiles.', ['3 simulacros ≥ 3,5/5', 'Dominio ≥ 70 %']],
            ['Candidatura', 5, 38, 45, 'Materiales adaptados, aplicación y seguimiento.', ['CV adaptado', 'Aplicación enviada']],
        ];

        $phases = [];

        foreach ($phaseRows as [$name, $order, $startOffset, $endOffset, $focus, $exit]) {
            $phases[] = PrepPhase::query()->create([
                'prep_plan_id' => $plan->id,
                'name' => $name,
                'order' => $order,
                'start_date' => now()->subWeek()->addDays($startOffset)->toDateString(),
                'end_date' => now()->subWeek()->addDays($endOffset)->toDateString(),
                'focus' => $focus,
                'exit_criteria' => $exit,
            ]);
        }

        $taskRows = [
            [0, 'Revisar la investigación de la empresa', PrepTaskType::Research, 2, 0, PrepTaskStatus::Done],
            [0, 'Aceptar y priorizar los requisitos', PrepTaskType::Research, 1, 0, PrepTaskStatus::Done],
            [1, 'Curso intensivo de Kubernetes: arquitectura y objetos', PrepTaskType::Learn, 6, 10, PrepTaskStatus::InProgress],
            [1, 'Repasar cgroups, namespaces y systemd', PrepTaskType::Learn, 4, 12, PrepTaskStatus::Committed],
            [1, 'Módulo de Terraform con VPC y CI', PrepTaskType::Lab, 8, 18, PrepTaskStatus::Committed],
            [2, 'Clúster k3d con Prometheus, Grafana y alertas', PrepTaskType::Lab, 10, 26, PrepTaskStatus::Committed],
            [2, 'Definir SLOs y dashboard de error budget', PrepTaskType::Project, 6, 30, PrepTaskStatus::Proposed],
            [2, 'Simulacro de incidente y postmortem', PrepTaskType::Lab, 4, 34, PrepTaskStatus::Proposed],
            [3, 'Escribir 3 historias STAR de incidentes', PrepTaskType::Story, 3, 32, PrepTaskStatus::Proposed],
            [3, 'Primer simulacro técnico de 20 minutos', PrepTaskType::MockInterview, 2, 35, PrepTaskStatus::Proposed],
            [4, 'Adaptar CV al puesto con cobertura de palabras clave', PrepTaskType::ApplicationMaterial, 3, 41, PrepTaskStatus::Proposed],
            [4, 'Preparar pitch de 60 segundos', PrepTaskType::ApplicationMaterial, 1, 42, PrepTaskStatus::Proposed],
        ];

        foreach ($taskRows as [$phaseIndex, $title, $type, $hours, $dueOffset, $status]) {
            PrepTask::query()->create([
                'prep_phase_id' => $phases[$phaseIndex]->id,
                'user_id' => $user->id,
                'target_id' => $target->id,
                'requirement_id' => isset($requirements[$phaseIndex]) ? $requirements[$phaseIndex]->id : null,
                'type' => $type,
                'title' => $title,
                'description' => 'Tarea demo con criterio de éxito verificable.',
                'estimated_hours' => $hours,
                'actual_hours' => $status === PrepTaskStatus::Done ? $hours : 0,
                'due_date' => now()->subWeek()->addDays($dueOffset)->toDateString(),
                'status' => $status,
                'source' => 'ai',
            ]);
        }

        PlanVersion::query()->create([
            'prep_plan_id' => $plan->id,
            'version' => 1,
            'snapshot' => [
                'weekly_hours' => 10,
                'target_ready_date' => $plan->target_ready_date?->toDateString(),
                'phases' => array_map(fn (PrepPhase $phase): array => ['name' => $phase->name, 'order' => $phase->order], $phases),
            ],
            'reason' => 'Versión inicial comprometida',
            'created_by' => $user->id,
        ]);

        return $plan;
    }

    /** @param array<int, Requirement> $requirements */
    protected function stories(User $user, array $requirements): void
    {
        $story = Story::query()->create([
            'user_id' => $user->id,
            'title' => 'Incidente de disco lleno en producción',
            'situation' => 'Un servidor de base de datos se quedó sin espacio durante un pico de tráfico.',
            'task' => 'Recuperar el servicio sin perder datos y evitar que se repitiera.',
            'action' => 'Identifiqué el montaje, encontré logs sin rotación, liberé espacio de forma segura y añadí una alerta de inodos y espacio.',
            'result' => 'Servicio recuperado en 25 minutos; alerta añadida y rotación corregida.',
            'metric' => 'MTTR 25 min; cero recurrencias en 6 meses',
            'strength' => 4,
            'company_values' => ['ownership', 'customer focus'],
        ]);

        $story->requirements()->attach([$requirements[0]->id, $requirements[5]->id]);

        $second = Story::query()->create([
            'user_id' => $user->id,
            'title' => 'Automatización de backups verificados',
            'situation' => 'Los backups se comprobaban a mano y fallaban en silencio.',
            'task' => 'Diseñar un proceso verificable y alertable.',
            'action' => 'Automaticé el backup, añadí restauración de prueba semanal y alertas de fallo.',
            'result' => 'Cobertura de backups verificada semanalmente.',
            'metric' => '100 % de semanas con restauración verificada',
            'strength' => 4,
        ]);

        $second->requirements()->attach([$requirements[6]->id, $requirements[12]->id]);
    }

    protected function research(Target $target): void
    {
        $run = AiRun::query()->create([
            'user_id' => $target->user_id,
            'target_id' => $target->id,
            'task' => 'CompanyResearcher',
            'model' => 'demo/fake-model',
            'prompt_version' => 'v1',
            'status' => 'completed',
            'cost_usd' => 0.012,
            'duration_ms' => 4200,
        ]);

        $report = ResearchReport::query()->create([
            'target_id' => $target->id,
            'kind' => ResearchKind::Company,
            'ai_run_id' => $run->id,
            'summary' => 'Northwind Reliability opera una plataforma logística multi-tenant y publica postmortems trimestrales.',
            'generated_at' => now()->subDays(2),
            'status' => ResearchReportStatus::Reviewed,
        ]);

        ResearchFinding::query()->create([
            'research_report_id' => $report->id,
            'statement' => 'El equipo publica postmortems públicos y usa SLOs en producción.',
            'category' => 'engineering culture',
            'confidence' => Confidence::High,
            'user_verdict' => FindingVerdict::Confirmed,
            'relevance' => 5,
        ]);
    }

    /** @param array<string, ExamTopic> $topics */
    protected function examData(User $user, array $topics): void
    {
        $questions = [
            ['linux.advanced', '¿Qué miras primero cuando un servidor tiene load alto pero CPU baja?', Difficulty::Advanced, ['iowait', 'procesos bloqueados', 'I/O', 'tools']],
            ['kubernetes', '¿Cómo diagnosticas un pod en CrashLoopBackOff?', Difficulty::Intermediate, ['logs', 'eventos', 'probes', 'recursos']],
            ['observability', '¿Qué diferencia hay entre una alerta basada en síntoma y una basada en causa?', Difficulty::Advanced, ['SLO', 'síntoma', 'fatiga']],
        ];

        $session = ExamSession::query()->create([
            'user_id' => $user->id,
            'mode' => ExamMode::Adaptive,
            'difficulty_min' => 1,
            'difficulty_max' => 4,
            'language' => 'es',
            'question_count' => 3,
            'started_at' => now()->subMinutes(25),
            'finished_at' => now()->subMinutes(5),
            'score' => 73.3,
            'ai_used' => false,
        ]);

        foreach ($questions as $index => [$topicKey, $prompt, $difficulty, $points]) {
            $question = BankQuestion::query()->create([
                'difficulty' => $difficulty,
                'type' => QuestionType::Open,
                'language' => 'es',
                'prompt' => $prompt,
                'key_points' => $points,
                'answer_origin' => AnswerOrigin::AiGenerated,
                'status' => QuestionStatus::Active,
                'content_hash' => hash('sha256', 'demo-'.$prompt),
            ]);
            $question->topics()->attach($topics[$topicKey]);

            ExamAnswer::query()->create([
                'exam_session_id' => $session->id,
                'bank_question_id' => $question->id,
                'answer' => 'Respuesta demo del candidato.',
                'ai_score' => [4, 3.5, 4][$index],
                'difficulty_at_time' => $difficulty->value,
                'time_spent_seconds' => 180,
            ]);
        }

        app(MasteryCalculator::class)->recalculate($user);
    }

    protected function application(User $user, Target $target): void
    {
        $interviewQuestion = InterviewQuestion::query()->create([
            'target_id' => $target->id,
            'category' => QuestionCategory::Technical,
            'question' => '¿Cómo mejorarías la fiabilidad de un servicio con un SLO de 99,9 %?',
            'expected_points' => ['SLI', 'error budget', 'alertas', 'capacidad', 'postmortems'],
            'difficulty' => Difficulty::Advanced,
            'source' => 'ai',
            'language' => 'es',
        ]);

        Application::query()->create([
            'target_id' => $target->id,
            'user_id' => $user->id,
            'applied_on' => null,
            'channel' => 'Referral',
            'status' => ApplicationStatus::Draft,
        ]);

        ApplicationMaterial::query()->create([
            'target_id' => $target->id,
            'user_id' => $user->id,
            'type' => MaterialType::ElevatorPitch,
            'language' => 'en',
            'content' => 'I am a Linux systems engineer moving into SRE. I have kept production systems alive for six years and I am building the Kubernetes and observability evidence to do it at platform scale.',
            'version' => 1,
            'status' => 'draft',
        ]);

        PortfolioProject::query()->firstOrCreate(
            ['user_id' => $user->id, 'title' => 'k3d observability lab'],
            [
                'description' => 'Clúster local con una app, Prometheus, Grafana y alertas.',
                'repo_url' => 'https://github.com/example/k3d-observability',
                'status' => PortfolioProjectStatus::Building,
            ],
        );
    }

    protected function verdicts(Target $target, User $user, PrepPlan $plan): void
    {
        $engine = app(VerdictEngine::class);
        $today = now()->startOfDay();
        $yesterday = $today->copy()->subDay();
        $target->refresh();

        // Yesterday: 2 of 3 commitments passed.
        $yesterdayCommitments = [];

        foreach ([
            ['Terminar el módulo 3 de Kubernetes', CriterionType::Checklist, CriterionResult::Pass, 100, 100, 60],
            ['Documentar cgroups y namespaces', CriterionType::BinaryEvidence, CriterionResult::Pass, null, null, null],
            ['Simulacro de troubleshooting', CriterionType::NumericThreshold, CriterionResult::Fail, 55, 80, 60],
        ] as $order => [$title, $type, $result, $measured, $targetValue, $partial]) {
            $commitment = DailyCommitment::query()->create([
                'user_id' => $user->id,
                'target_id' => $target->id,
                'commit_date' => $yesterday->toDateString(),
                'title' => $title,
                'order' => $order + 1,
                'weight' => 1,
            ]);

            $criterion = $commitment->successCriteria()->create([
                'user_id' => $user->id,
                'target_id' => $target->id,
                'description' => $title,
                'type' => $type,
                'result' => $result,
                'weight' => 1,
                'measured_value' => $measured,
                'target_value' => $targetValue,
                'partial_value' => $partial,
            ]);

            if ($type === CriterionType::BinaryEvidence) {
                $criterion->evidence()->create([
                    'type' => CriterionEvidenceType::Note,
                    'value' => 'Notas y capturas en ./data/storage/evidence/demo-cgroups.md',
                    'attached_at' => now(),
                ]);
            }

            $yesterdayCommitments[] = $commitment;
        }

        $yesterdayOutcome = $engine->evaluateItems($yesterdayCommitments, EvaluationContext::make($user, $target, now: $yesterday));
        PeriodVerdict::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'target_id' => $target->id,
                'period_type' => 'day',
                'period_key' => $yesterday->toDateString(),
            ],
            [
                'score' => $yesterdayOutcome->score,
                'verdict' => $yesterdayOutcome->verdict,
                'breakdown' => $yesterdayOutcome->toArray(),
                'closed_at' => $yesterday->copy()->endOfDay(),
                'closed_by' => 'user',
            ],
        );

        // Today: two commitments, one still pending.
        foreach ([
            ['Clúster k3d con Prometheus', CriterionType::Checklist, CriterionResult::Pass, 85, 100, 60],
            ['Escribir la historia del incidente de disco', CriterionType::BinaryEvidence, CriterionResult::Pending, null, null, null],
        ] as $order => [$title, $type, $result, $measured, $targetValue, $partial]) {
            $commitment = DailyCommitment::query()->create([
                'user_id' => $user->id,
                'target_id' => $target->id,
                'commit_date' => $today->toDateString(),
                'title' => $title,
                'order' => $order + 1,
                'weight' => 1,
                'locked_at' => $today->copy()->addHours(8),
            ]);

            $commitment->successCriteria()->create([
                'user_id' => $user->id,
                'target_id' => $target->id,
                'description' => $title,
                'type' => $type,
                'result' => $result,
                'weight' => 1,
                'measured_value' => $measured,
                'target_value' => $targetValue,
                'partial_value' => $partial,
            ]);
        }

        DailyLog::query()->firstOrCreate(
            ['user_id' => $user->id, 'log_date' => $today->toDateString()],
            [
                'target_id' => $target->id,
                'hours_spent' => 1.5,
                'learned' => 'Repasé cgroups y límites de memoria.',
                'blockers' => 'El clúster local consume mucha RAM.',
                'energy' => 4,
            ],
        );

        // Week: three objectives, one passed, one partial, one failed.
        $weekStart = $today->copy()->startOfWeek();
        $weekObjectives = [];

        foreach ([
            ['Completar el módulo de Kubernetes', CriterionType::Checklist, CriterionResult::Partial, 70, 100, 60],
            ['Publicar el repo del módulo de Terraform', CriterionType::BinaryEvidence, CriterionResult::Pass, null, null, null],
            ['Aprobar el autoexamen de Linux avanzado', CriterionType::ExamScore, CriterionResult::Fail, null, 75, 60],
        ] as $order => [$title, $type, $result, $measured, $targetValue, $partial]) {
            $objective = WeeklyObjective::query()->create([
                'user_id' => $user->id,
                'target_id' => $target->id,
                'week_start' => $weekStart->toDateString(),
                'title' => $title,
                'order' => $order + 1,
                'weight' => 1,
                'locked_at' => $weekStart->copy()->addDay(),
            ]);

            $attributes = [
                'user_id' => $user->id,
                'target_id' => $target->id,
                'description' => $title,
                'type' => $type,
                'result' => $result,
                'weight' => 1,
            ];

            if ($type === CriterionType::ExamScore) {
                $attributes['target_value'] = $targetValue;
                $attributes['partial_value'] = $partial;
                $attributes['count_query'] = ['topic_ids' => $target->requirements()->whereHas('examTopics')->first()?->examTopics()->pluck('exam_topics.id')->all() ?? [], 'aggregate' => 'avg'];
            } else {
                $attributes['measured_value'] = $measured;
                $attributes['target_value'] = $targetValue;
                $attributes['partial_value'] = $partial;
            }

            $criterion = $objective->successCriteria()->create($attributes);

            if ($type === CriterionType::BinaryEvidence) {
                $criterion->evidence()->create([
                    'type' => CriterionEvidenceType::Url,
                    'value' => 'https://github.com/example/terraform-module',
                    'attached_at' => now(),
                ]);
            }

            $weekObjectives[] = $objective;
        }

        $weekOutcome = $engine->evaluateItems($weekObjectives, EvaluationContext::make(
            $user,
            $target,
            now: $today,
            periodStart: $weekStart,
            periodEnd: $weekStart->copy()->endOfWeek(),
        ));

        PeriodVerdict::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'target_id' => $target->id,
                'period_type' => 'week',
                'period_key' => $weekStart->toDateString(),
            ],
            [
                'score' => $weekOutcome->score,
                'verdict' => $weekOutcome->verdict,
                'breakdown' => $weekOutcome->toArray(),
                'closed_at' => $today->copy()->endOfDay(),
                'closed_by' => 'user',
            ],
        );

        WeeklyReview::query()->updateOrCreate(
            ['user_id' => $user->id, 'week_start' => $weekStart->toDateString()],
            [
                'target_id' => $target->id,
                'summary' => 'Semana de fundamentos: buen avance en Terraform, Kubernetes aún parcial.',
                'what_worked' => 'Laboratorios cortos y repaso diario.',
                'what_didnt' => 'El autoexamen de Linux avanzado salió peor de lo esperado.',
                'cause_analysis' => ['exam_score' => 'Faltó práctica de comandos bajo tiempo.'],
                'adjustments' => 'Añadir dos exámenes de Linux y repasar storage.',
                'next_week_top3' => ['Kubernetes workloads', 'PromQL', 'Examen de Linux'],
            ],
        );
    }
}

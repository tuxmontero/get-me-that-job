<?php

namespace Database\Seeders;

use App\Enums\AnswerOrigin;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Models\BankQuestion;
use App\Models\ExamTopic;
use App\Models\QuestionSource;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OriginalQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $source = QuestionSource::query()->firstOrCreate(
            ['slug' => 'original'],
            [
                'name' => 'Get Me That Job — original seed',
                'url' => null,
                'license' => 'CC BY 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
                'attribution_text' => 'Contenido original de Get Me That Job.',
                'redistributable' => true,
                'allows_derivatives' => true,
                'enabled' => true,
            ],
        );

        foreach ($this->terms() as $item) {
            foreach (['en' => $item['term_en'], 'es' => $item['term_es']] as $language => $term) {
                $this->createQuestion($source, [
                    'topic' => $item['topic'],
                    'difficulty' => $item['difficulty'],
                    'type' => QuestionType::Open->value,
                    'language' => $language,
                    'prompt' => $term,
                    'reference_answer' => $language === 'en' ? $item['definition_en'] : $item['definition_es'],
                    'key_points' => $language === 'en' ? $item['points_en'] : $item['points_es'],
                    'explanation' => $language === 'en' ? $item['why_en'] : $item['why_es'],
                    'tags' => $item['tags'] ?? [],
                ]);
            }
        }

        foreach ($this->objectives() as $item) {
            foreach (['en', 'es'] as $language) {
                $this->createQuestion($source, [
                    'topic' => $item['topic'],
                    'difficulty' => $item['difficulty'],
                    'type' => $item['type'],
                    'language' => $language,
                    'prompt' => $item['prompt_'.$language],
                    'options' => $item['options_'.$language],
                    'correct' => $item['correct'],
                    'reference_answer' => $item['answer_'.$language],
                    'key_points' => $item['points_'.$language],
                    'explanation' => $item['explanation_'.$language],
                    'tags' => $item['tags'] ?? [],
                ]);
            }
        }
    }

    /** @param array<string, mixed> $data */
    protected function createQuestion(QuestionSource $source, array $data): void
    {
        $topic = $this->topic($data['topic']);
        $type = $data['type'];
        $questionType = QuestionType::tryFrom((string) $type);
        $isObjective = in_array($questionType, [QuestionType::MultipleChoice, QuestionType::MultiSelect, QuestionType::TrueFalse, QuestionType::Command, QuestionType::Ordering], true);
        $correct = $data['correct'] ?? [];

        $prompt = (string) $data['prompt'];
        $hash = hash('sha256', Str::lower($data['language'].'|'.$prompt.'|'.$source->slug));

        $question = BankQuestion::query()->updateOrCreate(
            ['content_hash' => $hash],
            [
                'question_source_id' => $source->id,
                'difficulty' => $data['difficulty'],
                'type' => $questionType ?? QuestionType::Open,
                'language' => $data['language'],
                'prompt' => $prompt,
                'options' => $data['options'] ?? null,
                'correct_answer' => $isObjective ? (is_array($correct) ? ['correct' => $correct] : ['correct' => $correct]) : null,
                'reference_answer' => $data['reference_answer'] ?? null,
                'key_points' => $data['key_points'] ?? null,
                'explanation' => $data['explanation'] ?? null,
                'answer_origin' => AnswerOrigin::User,
                'status' => QuestionStatus::Active,
            ],
        );

        $question->topics()->syncWithoutDetaching([$topic->id]);
    }

    protected function topic(string $slug): ExamTopic
    {
        return ExamTopic::query()->firstOrCreate(
            ['slug' => 'skill.'.$slug],
            [
                'name' => ['es' => Str::headline($slug), 'en' => Str::headline($slug)],
                'description' => ['es' => 'Tema del seed original.', 'en' => 'Original seed topic.'],
            ],
        );
    }

    /** @return array<int, array<string, mixed>> */
    protected function terms(): array
    {
        return [
            ['topic' => 'linux.processes', 'difficulty' => 2, 'term_en' => 'Zombie process', 'term_es' => 'Proceso zombi', 'definition_en' => 'A process that has finished but still has an entry because its parent has not reaped its exit status.', 'definition_es' => 'Proceso terminado que conserva su entrada porque el padre no ha recogido su estado de salida.', 'points_en' => ['finished', 'awaiting reaping', 'parent responsibility'], 'points_es' => ['terminado', 'espera ser recogido', 'responsabilidad del padre'], 'why_en' => 'Interviewers use it to test process lifecycle and troubleshooting.', 'why_es' => 'Se usa para comprobar el ciclo de vida y el troubleshooting de procesos.'],
            ['topic' => 'linux.processes', 'difficulty' => 2, 'term_en' => 'Load average', 'term_es' => 'Load average', 'definition_en' => 'The average number of runnable or uninterruptible tasks over 1, 5 and 15 minutes.', 'definition_es' => 'Media de tareas ejecutables o en espera ininterrumpible en 1, 5 y 15 minutos.', 'points_en' => ['runnable', 'uninterruptible', 'time windows'], 'points_es' => ['ejecutables', 'ininterrumpibles', 'ventanas de tiempo'], 'why_en' => 'A load can be high with low CPU because of I/O waits.', 'why_es' => 'La carga puede ser alta con poca CPU por esperas de I/O.'],
            ['topic' => 'linux.storage', 'difficulty' => 2, 'term_en' => 'Inode', 'term_es' => 'Inodo', 'definition_en' => 'A filesystem metadata structure that describes a file independently of its name.', 'definition_es' => 'Estructura de metadatos del sistema de archivos que describe un archivo independientemente de su nombre.', 'points_en' => ['metadata', 'permissions', 'ownership', 'not the filename'], 'points_es' => ['metadatos', 'permisos', 'propietario', 'no es el nombre'], 'why_en' => 'A full inode table can break writes even with free disk space.', 'why_es' => 'Una tabla de inodos llena puede impedir escrituras aunque haya espacio.'],
            ['topic' => 'linux.storage', 'difficulty' => 2, 'term_en' => 'LVM thin provisioning', 'term_es' => 'Aprovisionamiento fino con LVM', 'definition_en' => 'Allocating logical volumes from a shared pool so space is consumed only when data is written.', 'definition_es' => 'Asignar volúmenes lógicos desde un pool compartido para consumir espacio solo al escribir datos.', 'points_en' => ['shared pool', 'overcommit', 'monitoring'], 'points_es' => ['pool compartido', 'sobreasignación', 'monitorización'], 'why_en' => 'It can fail when the pool is exhausted.', 'why_es' => 'Puede fallar cuando el pool se agota.'],
            ['topic' => 'linux.systemd', 'difficulty' => 2, 'term_en' => 'Unit dependency', 'term_es' => 'Dependencia de unidad', 'definition_en' => 'A relationship that controls the order and requirement between systemd units.', 'definition_es' => 'Relación que controla el orden y la obligación entre unidades de systemd.', 'points_en' => ['Wants vs Requires', 'ordering', 'After/Before'], 'points_es' => ['Wants vs Requires', 'orden', 'After/Before'], 'why_en' => 'Explains why a service starts too early or not at all.', 'why_es' => 'Explica por qué un servicio arranca demasiado pronto o no arranca.'],
            ['topic' => 'networking.dns', 'difficulty' => 2, 'term_en' => 'Resolver recursion', 'term_es' => 'Recursión del resolver', 'definition_en' => 'The resolver follows referrals until it obtains an authoritative answer.', 'definition_es' => 'El resolver sigue referencias hasta obtener una respuesta autoritativa.', 'points_en' => ['root', 'TLD', 'authoritative', 'caching'], 'points_es' => ['root', 'TLD', 'autoritativo', 'caché'], 'why_en' => 'Separates client resolution from server-side DNS debugging.', 'why_es' => 'Separa la resolución del cliente del diagnóstico del servidor DNS.'],
            ['topic' => 'networking.tcp', 'difficulty' => 2, 'term_en' => 'TCP three-way handshake', 'term_es' => 'Handshake de tres vías TCP', 'definition_en' => 'The SYN, SYN-ACK and ACK exchange that establishes a TCP connection.', 'definition_es' => 'Intercambio SYN, SYN-ACK y ACK que establece una conexión TCP.', 'points_en' => ['SYN', 'SYN-ACK', 'ACK'], 'points_es' => ['SYN', 'SYN-ACK', 'ACK'], 'why_en' => 'It is the first thing to inspect when a connection fails.', 'why_es' => 'Es lo primero que se inspecciona cuando falla una conexión.'],
            ['topic' => 'containers.kubernetes', 'difficulty' => 2, 'term_en' => 'Readiness probe', 'term_es' => 'Sonda de readiness', 'definition_en' => 'A check that decides whether a pod should receive traffic.', 'definition_es' => 'Comprobación que decide si un pod debe recibir tráfico.', 'points_en' => ['traffic readiness', 'not restart', 'endpoints'], 'points_es' => ['listo para tráfico', 'no reinicia', 'endpoints'], 'why_en' => 'Liveness and readiness solve different problems.', 'why_es' => 'Liveness y readiness resuelven problemas distintos.'],
            ['topic' => 'containers.kubernetes', 'difficulty' => 3, 'term_en' => 'CrashLoopBackOff', 'term_es' => 'CrashLoopBackOff', 'definition_en' => 'A pod repeatedly exits and Kubernetes backs off before restarting it.', 'definition_es' => 'Un pod termina repetidamente y Kubernetes espera antes de reiniciarlo.', 'points_en' => ['exit', 'backoff', 'logs', 'events'], 'points_es' => ['salida', 'backoff', 'logs', 'eventos'], 'why_en' => 'It is a symptom, not a root cause.', 'why_es' => 'Es un síntoma, no una causa raíz.'],
            ['topic' => 'iac.terraform', 'difficulty' => 2, 'term_en' => 'State drift', 'term_es' => 'Deriva de estado', 'definition_en' => 'The difference between real infrastructure and the last Terraform state.', 'definition_es' => 'Diferencia entre la infraestructura real y el último estado de Terraform.', 'points_en' => ['real resources', 'state', 'plan'], 'points_es' => ['recursos reales', 'estado', 'plan'], 'why_en' => 'Explains why plan shows unexpected changes.', 'why_es' => 'Explica cambios inesperados en el plan.'],
            ['topic' => 'iac.terraform', 'difficulty' => 3, 'term_en' => 'Remote state locking', 'term_es' => 'Bloqueo de estado remoto', 'definition_en' => 'A mechanism that prevents concurrent writes to the same Terraform state.', 'definition_es' => 'Mecanismo que evita escrituras concurrentes al mismo estado de Terraform.', 'points_en' => ['concurrency', 'backend', 'lock'], 'points_es' => ['concurrencia', 'backend', 'lock'], 'why_en' => 'Prevents lost updates in team pipelines.', 'why_es' => 'Evita actualizaciones perdidas en pipelines de equipo.'],
            ['topic' => 'observability.prometheus', 'difficulty' => 2, 'term_en' => 'Pull-based metrics', 'term_es' => 'Métricas por pull', 'definition_en' => 'The monitoring system scrapes a metrics endpoint at a fixed interval.', 'definition_es' => 'El sistema de monitorización consulta un endpoint de métricas a intervalos fijos.', 'points_en' => ['scrape', 'endpoint', 'interval'], 'points_es' => ['scrape', 'endpoint', 'intervalo'], 'why_en' => 'It affects discovery and failure detection.', 'why_es' => 'Afecta el descubrimiento y la detección de fallos.'],
            ['topic' => 'observability.prometheus', 'difficulty' => 3, 'term_en' => 'Cardinality explosion', 'term_es' => 'Explosión de cardinalidad', 'definition_en' => 'Too many unique label combinations make a metrics store expensive or unstable.', 'definition_es' => 'Demasiadas combinaciones únicas de etiquetas encarecen o desestabilizan el almacén de métricas.', 'points_en' => ['labels', 'unique series', 'resource cost'], 'points_es' => ['etiquetas', 'series únicas', 'coste'], 'why_en' => 'A common production Prometheus failure mode.', 'why_es' => 'Un fallo habitual de Prometheus en producción.'],
            ['topic' => 'sre.slo', 'difficulty' => 2, 'term_en' => 'Error budget', 'term_es' => 'Presupuesto de error', 'definition_en' => 'The allowed amount of unreliability derived from an SLO over a period.', 'definition_es' => 'Cantidad de falta de fiabilidad permitida por un SLO en un periodo.', 'points_en' => ['SLO', 'period', 'remaining budget'], 'points_es' => ['SLO', 'periodo', 'presupuesto restante'], 'why_en' => 'It turns reliability into a product trade-off.', 'why_es' => 'Convierte la fiabilidad en una decisión de producto.'],
            ['topic' => 'sre.incidents', 'difficulty' => 2, 'term_en' => 'Blameless postmortem', 'term_es' => 'Postmortem sin culpa', 'definition_en' => 'A review focused on systems and decisions, not on punishing individuals.', 'definition_es' => 'Revisión centrada en sistemas y decisiones, no en castigar a personas.', 'points_en' => ['timeline', 'causes', 'actions', 'no blame'], 'points_es' => ['línea temporal', 'causas', 'acciones', 'sin culpa'], 'why_en' => 'It reveals systemic risks instead of hiding them.', 'why_es' => 'Revela riesgos sistémicos en vez de ocultarlos.'],
            ['topic' => 'cloud.aws', 'difficulty' => 2, 'term_en' => 'IAM role assumption', 'term_es' => 'Asunción de rol IAM', 'definition_en' => 'A trusted principal obtains temporary credentials for a role.', 'definition_es' => 'Un principal de confianza obtiene credenciales temporales para un rol.', 'points_en' => ['STS', 'trust policy', 'temporary credentials'], 'points_es' => ['STS', 'trust policy', 'credenciales temporales'], 'why_en' => 'It avoids long-lived access keys.', 'why_es' => 'Evita claves de acceso permanentes.'],
            ['topic' => 'databases.postgres', 'difficulty' => 2, 'term_en' => 'MVCC', 'term_es' => 'MVCC', 'definition_en' => 'Multi-version concurrency control keeps row versions so readers do not block writers.', 'definition_es' => 'El control de concurrencia multiversión conserva versiones de fila para que lectores y escritores no se bloqueen.', 'points_en' => ['row versions', 'snapshot', 'vacuum'], 'points_es' => ['versiones', 'snapshot', 'vacuum'], 'why_en' => 'Explains bloat and long-running transactions.', 'why_es' => 'Explica la hinchazón y las transacciones largas.'],
            ['topic' => 'iac.git', 'difficulty' => 1, 'term_en' => 'Fast-forward merge', 'term_es' => 'Merge fast-forward', 'definition_en' => 'A merge that moves the branch pointer without creating a merge commit.', 'definition_es' => 'Merge que mueve el puntero de rama sin crear un commit de merge.', 'points_en' => ['linear history', 'no merge commit'], 'points_es' => ['historial lineal', 'sin commit de merge'], 'why_en' => 'It clarifies history and review.', 'why_es' => 'Aclara el historial y la revisión.'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    protected function objectives(): array
    {
        return [
            ['topic' => 'linux.processes', 'difficulty' => 2, 'type' => 'multiple_choice', 'prompt_en' => 'Which signal asks a process to terminate gracefully?', 'prompt_es' => '¿Qué señal pide a un proceso que termine de forma ordenada?', 'options_en' => ['SIGKILL', 'SIGTERM', 'SIGSTOP', 'SIGHUP'], 'options_es' => ['SIGKILL', 'SIGTERM', 'SIGSTOP', 'SIGHUP'], 'correct' => [1], 'answer_en' => 'SIGTERM.', 'answer_es' => 'SIGTERM.', 'points_en' => ['SIGTERM can be handled', 'SIGKILL cannot'], 'points_es' => ['SIGTERM se puede manejar', 'SIGKILL no'], 'explanation_en' => 'SIGTERM can be caught to clean up; SIGKILL cannot.', 'explanation_es' => 'SIGTERM puede capturarse para limpiar; SIGKILL no.', 'tags' => ['signals']],
            ['topic' => 'linux.storage', 'difficulty' => 3, 'type' => 'command', 'prompt_en' => 'Write a command to show filesystem disk usage in human units.', 'prompt_es' => 'Escribe un comando para mostrar el uso de disco por sistema de archivos en unidades legibles.', 'options_en' => [], 'options_es' => [], 'correct' => ['df -h', 'df -hT', 'df -h --output=source,size,used,avail,pcent,target'], 'answer_en' => 'df -h', 'answer_es' => 'df -h', 'points_en' => ['df'], 'points_es' => ['df'], 'explanation_en' => 'df reports filesystem-level usage; du reports directory usage.', 'explanation_es' => 'df informa el uso por sistema de archivos; du por directorio.', 'tags' => ['storage']],
            ['topic' => 'containers.kubernetes', 'difficulty' => 3, 'type' => 'multiple_choice', 'prompt_en' => 'A pod is running but receives no traffic. Which object is most likely misconfigured?', 'prompt_es' => 'Un pod está running pero no recibe tráfico. ¿Qué objeto es más probable que esté mal configurado?', 'options_en' => ['Liveness probe', 'Readiness probe', 'Resource request', 'Image pull policy'], 'options_es' => ['Sonda de liveness', 'Sonda de readiness', 'Request de recursos', 'Política de pull'], 'correct' => [1], 'answer_en' => 'Readiness probe.', 'answer_es' => 'Sonda de readiness.', 'points_en' => ['readiness controls endpoints'], 'points_es' => ['readiness controla endpoints'], 'explanation_en' => 'A failing readiness probe removes the pod from service endpoints.', 'explanation_es' => 'Una sonda de readiness fallida saca el pod de los endpoints del servicio.', 'tags' => ['kubernetes', 'probes']],
            ['topic' => 'iac.terraform', 'difficulty' => 3, 'type' => 'true_false', 'prompt_en' => 'Terraform plan applies changes to real infrastructure immediately.', 'prompt_es' => 'Terraform plan aplica cambios a la infraestructura real inmediatamente.', 'options_en' => ['True', 'False'], 'options_es' => ['Verdadero', 'Falso'], 'correct' => false, 'answer_en' => 'False. Plan only previews.', 'answer_es' => 'Falso. Plan solo previsualiza.', 'points_en' => ['plan is read-only'], 'points_es' => ['plan es de solo lectura'], 'explanation_en' => 'Only apply changes resources after plan.', 'explanation_es' => 'Solo apply cambia recursos después del plan.', 'tags' => ['terraform']],
            ['topic' => 'sre.slo', 'difficulty' => 2, 'type' => 'multiple_choice', 'prompt_en' => 'What does an error budget allow a team to do?', 'prompt_es' => '¿Para qué sirve un presupuesto de error?', 'options_en' => ['Ignore incidents', 'Balance reliability and delivery', 'Remove SLOs', 'Increase latency'], 'options_es' => ['Ignorar incidentes', 'Equilibrar fiabilidad y entrega', 'Eliminar SLOs', 'Aumentar latencia'], 'correct' => [1], 'answer_en' => 'Balance reliability and delivery.', 'answer_es' => 'Equilibrar fiabilidad y entrega.', 'points_en' => ['trade-off'], 'points_es' => ['trade-off'], 'explanation_en' => 'It quantifies how much risk is acceptable.', 'explanation_es' => 'Cuantifica cuánto riesgo es aceptable.', 'tags' => ['sre']],
            ['topic' => 'networking.dns', 'difficulty' => 2, 'type' => 'command', 'prompt_en' => 'Write a command to query the A records of example.com using dig.', 'prompt_es' => 'Escribe un comando para consultar los registros A de example.com con dig.', 'options_en' => [], 'options_es' => [], 'correct' => ['dig example.com A', 'dig A example.com', 'dig +short example.com A'], 'answer_en' => 'dig example.com A', 'answer_es' => 'dig example.com A', 'points_en' => ['dig', 'A record'], 'points_es' => ['dig', 'registro A'], 'explanation_en' => 'Specify the name and record type.', 'explanation_es' => 'Especifica el nombre y el tipo de registro.', 'tags' => ['dns']],
            ['topic' => 'observability.prometheus', 'difficulty' => 3, 'type' => 'multiple_choice', 'prompt_en' => 'Which is a common cause of a Prometheus cardinality explosion?', 'prompt_es' => '¿Cuál es una causa habitual de explosión de cardinalidad en Prometheus?', 'options_en' => ['Fixed labels', 'User IDs or request IDs as labels', 'Fewer metrics', 'Scrape interval'], 'options_es' => ['Etiquetas fijas', 'IDs de usuario o petición como etiquetas', 'Menos métricas', 'Intervalo de scrape'], 'correct' => [1], 'answer_en' => 'High-cardinality labels such as user or request IDs.', 'answer_es' => 'Etiquetas de alta cardinalidad como IDs de usuario o petición.', 'points_en' => ['labels', 'series'], 'points_es' => ['etiquetas', 'series'], 'explanation_en' => 'Each unique combination creates a time series.', 'explanation_es' => 'Cada combinación única crea una serie temporal.', 'tags' => ['prometheus']],
            ['topic' => 'iac.git', 'difficulty' => 1, 'type' => 'true_false', 'prompt_en' => 'git rebase rewrites commit history.', 'prompt_es' => 'git rebase reescribe el historial de commits.', 'options_en' => ['True', 'False'], 'options_es' => ['Verdadero', 'Falso'], 'correct' => true, 'answer_en' => 'True.', 'answer_es' => 'Verdadero.', 'points_en' => ['rewrites history'], 'points_es' => ['reescribe historial'], 'explanation_en' => 'Rebase creates new commits with new hashes.', 'explanation_es' => 'Rebase crea commits nuevos con hashes nuevos.', 'tags' => ['git']],
            ['topic' => 'cloud.aws', 'difficulty' => 2, 'type' => 'multiple_choice', 'prompt_en' => 'Which AWS service issues temporary credentials for a role?', 'prompt_es' => '¿Qué servicio de AWS emite credenciales temporales para un rol?', 'options_en' => ['IAM', 'STS', 'S3', 'CloudWatch'], 'options_es' => ['IAM', 'STS', 'S3', 'CloudWatch'], 'correct' => [1], 'answer_en' => 'STS.', 'answer_es' => 'STS.', 'points_en' => ['Security Token Service'], 'points_es' => ['Security Token Service'], 'explanation_en' => 'STS assumes roles and returns temporary tokens.', 'explanation_es' => 'STS asume roles y devuelve tokens temporales.', 'tags' => ['aws']],
        ];
    }
}

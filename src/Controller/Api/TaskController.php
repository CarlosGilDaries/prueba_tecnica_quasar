<?php

namespace App\Controller\Api;

use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\TaskStatus;
use App\Repository\TaskRepository;
use App\Repository\UserRepository;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/tasks')]
class TaskController extends AbstractController
{
    private $taskRepository;
    private $userRepository;
    private $projectRepository;
    private $em;
    private $serializer;
    private $validator;

    public function __construct(TaskRepository $taskRepository, UserRepository $userRepository, ProjectRepository $projectRepository, EntityManagerInterface $em, SerializerInterface $serializer, ValidatorInterface $validator) 
    {
        $this->taskRepository = $taskRepository;
        $this->userRepository = $userRepository;
        $this->projectRepository = $projectRepository;
        $this->em = $em;
        $this->serializer = $serializer;
        $this->validator = $validator;
    }

    #[Route('', name: 'task_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $taskRepository = $this->taskRepository;

        $allTasks = $taskRepository->findAll();

        if (!$allTasks) {
            return $this->json([
                'success' => false,
                'message' => 'No existe ninguna tarea actualmente.'
            ], 404);
        }

        $criteria = [
            'status'   => $request->query->get('status'),
            'project'  => $request->query->get('project'),
            'employee' => $request->query->get('employee'),
        ];

        $tasks = $taskRepository->findByCriteria($criteria);

        $json = $this->serializer->serialize([
            'success' => true,
            'tasks' => $tasks
        ], 'json', ['groups' => 'task:read']);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/{id}', name: 'task_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $repo = $this->taskRepository;
        $serializer = $this->serializer;

        $task = $repo->find($id);

        if (!$task) {
            return $this->json([
                'success' => false,
                'message' => 'No existe la tearea con el id requerido.'
            ], 404);
        }

        $json = $serializer->serialize([
            'success' => true,
            'task' => $task
        ], 'json', ['groups' => 'task:read']);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/create', name: 'task_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse 
    {
        $userRepository = $this->userRepository;
        $projectRepo = $this->projectRepository;
        $em = $this->em;
        $serializer = $this->serializer;
        $validator = $this->validator;

        $data = json_decode($request->getContent(), true);

        $task = new Task();
        $task->setTitle($data['title']);
        $task->setDescription($data['description']);

        $task->setStatus(TaskStatus::Pendiente);

        $task->setCreatedAt(new \DateTimeImmutable());
        $task->setDueDate(new \DateTimeImmutable($data['due_date']));

        if (!empty($data['employee_id'])) {
            $employee = $userRepository->find($data['employee_id']);
            if ($employee) {
                $task->setAssignee($employee);
            }
        }

        if (!empty($data['project_id'])) {
            $project = $projectRepo->find($data['project_id']);
            if ($project) {
                $task->setProject($project);
            }
        }

        $errors = $validator->validate($task);
        if(count($errors)>0){
            $err = [];
            foreach($errors as $e) $err[] = $e->getMessage();

            return $this->json([
                'success' => false,
                'errors' => $err
            ], 400);
        }

        if (isset($data['employee_id'])) {
            $employee = $userRepository->find($data['employee_id']);
            $actualProject = $task->getProject();
            $this->assignUserToProjectIfNotExists($employee, $actualProject, $em);
        }

        $em->persist($task);
        $em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Tarea creada con éxito',
            'task' => $task,
        ], 'json', ['groups' => 'task:read']);
        return new JsonResponse($json, 201, [], true);
    }

    #[Route('/edit/{id}', name: 'task_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, int $id): JsonResponse 
    {
        $userRepository = $this->userRepository;
        $projectRepo = $this->projectRepository;
        $taskRepo = $this->taskRepository;
        $em = $this->em;
        $serializer = $this->serializer;
        $validator = $this->validator;

        $task = $taskRepo->find($id);

        if (!$task) {
            return $this->json([
                'success' => false,
                'message' => 'No existe la tearea con el id requerido.'
            ], 404);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['title'])) $task->setTitle($data['title']);
        if (isset($data['description'])) $task->setDescription($data['description']);

        if (isset($data['status'])) {
            $status = $data['status'];
            if (!in_array($status, ['Pendiente', 'En Progreso', 'Completada'])) {
                return new JsonResponse(['error' => 'Invalid status'], 400);
            } else {
                if ($status == 'Pendiente') {
                    $enum = TaskStatus::Pendiente;
                } else if ($status == 'En Progreso') {
                    $enum = TaskStatus::EnProgreso;
                } else {
                    $enum = TaskStatus::Completada;
                }
            }
            $task->setStatus($enum);
        }

        if (isset($data['due_date'])) {
            $task->setDueDate(new \DateTimeImmutable($data['due_date']));
        }

        if (isset($data['employee_id'])) {
            $employee = $userRepository->find($data['employee_id']);
            $task->setAssignee($employee);
        }

        if (isset($data['project_id'])) {
            $project = $projectRepo->find($data['project_id']);
            $task->setProject($project);
        }

        $errors = $validator->validate($task);
        if(count($errors)>0){
            $err = [];
            foreach($errors as $e) $err[] = $e->getMessage();

            return $this->json([
                'success' => false,
                'errors' => $err
            ], 400);
        }

        if (isset($data['employee_id'])) {
            $employee = $userRepository->find($data['employee_id']);
            $actualProject = $task->getProject();
            $this->assignUserToProjectIfNotExists($employee, $actualProject, $em);
        }

        $em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Tarea actualizada con éxito',
            'task' => $task
        ], 'json', ['groups' => 'task:read']);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/delete/{id}', name: 'task_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $taskRepo = $this->taskRepository;
        $em = $this->em;

        $task = $taskRepo->find($id);

        if (!$task) {
            return $this->json([
                'success' => false,
                'message' => 'No existe la tarea con el id requerido.'
            ], 404);
        }

        $em->remove($task);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Tarea eliminada con éxito.'
        ]);
    }

    private function assignUserToProjectIfNotExists(User $user, Project $project, EntityManagerInterface $em): void
    {
        // Comprueba si el empleado ya está en el proyecto
        if (!$project->getEmployees()->contains($user)) {
            $project->addEmployee($user);
            $em->persist($project);
        }
    }
}

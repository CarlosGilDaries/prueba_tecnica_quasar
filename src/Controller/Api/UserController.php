<?php

namespace App\Controller\Api;

use App\Entity\Project;
use App\Entity\User;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/users')]
class UserController extends AbstractController
{
    private $taskRepository;
    private $userRepository;
    private $projectRepository;
    private $em;
    private $serializer;
    private $validator;
    private $userPasswordHasher;

    public function __construct(UserRepository $userRepository, UserPasswordHasherInterface $userPasswordHasher, TaskRepository $taskRepository, ProjectRepository $projectRepository, EntityManagerInterface $em, SerializerInterface $serializer, ValidatorInterface $validator) 
    {
        $this->taskRepository = $taskRepository;
        $this->userRepository = $userRepository;
        $this->projectRepository = $projectRepository;
        $this->em = $em;
        $this->serializer = $serializer;
        $this->validator = $validator;
        $this->userPasswordHasher = $userPasswordHasher;
    }

    #[Route('', name: 'user_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $userRepository = $this->userRepository;
        $serializer = $this->serializer;

        $users = $userRepository->findAll();

        $json = $serializer->serialize([
            'success' => true,
            'users' => $users
        ], 'json', ['groups' => 'user:read']);
        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/{id}', name: 'user_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $userRepository = $this->userRepository;
        $serializer = $this->serializer;

        $user = $userRepository->find($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'No existe el usuario con el id requerido.'
            ], 404);
        }

        $json = $serializer->serialize([
            'success' => true,
            'user' => $user
        ], 'json', ['groups' => 'user:read']);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/create', name: 'user_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $hasher = $this->userPasswordHasher;
        $em = $this->em;
        $serializer = $this->serializer;
        $validator = $this->validator;

        $data = json_decode($request->getContent(), true);

        $user = new User();
        $user->setEmail($data['email']);
        $user->setFullName($data['fullName']);
        $user->setPosition($data['position']);
        $user->setRoles($data['roles'] ?? ['ROLE_EMPLOYEE']);
        $hashedPassword = $hasher->hashPassword($user, $data['password']);
        $user->setPassword($hashedPassword);

        // Asociar proyectos
        if (!empty($data['project_ids']) && is_array($data['project_ids'])) {
            foreach ($data['project_ids'] as $projectId) {
                $project = $this->projectRepository->find($projectId);
                if ($project) {
                    $user->addProject($project);
                }
            }
        }

        // Asociar tareas
        if (!empty($data['task_ids']) && is_array($data['task_ids'])) {
            foreach ($data['task_ids'] as $taskId) {
                $task = $this->taskRepository->find($taskId);
                if ($task) {
                    $user->addTask($task);
                }
            }
        }

        $errors = $validator->validate($user);
        if(count($errors)>0){
            $err = [];
            foreach($errors as $e) $err[] = $e->getMessage();

            return $this->json([
                'success' => false,
                'errors' => $err
            ], 400);
        }

        $em->persist($user);
        $em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Usuario creado con éxito.',
            'user' => $user
        ], 'json', ['groups' => 'user:read']);

        return new JsonResponse($json, 201, [], true);
    }

    #[Route('/edit/{id}', name: 'user_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, int $id): JsonResponse 
    {
        $hasher = $this->userPasswordHasher;
        $em = $this->em;
        $serializer = $this->serializer;
        $validator = $this->validator;
        $userRepository = $this->userRepository;

        $user = $userRepository->find($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'No existe el usuario con el id requerido.'
            ], 404);
        }

        $data = json_decode($request->getContent(), true);

        if (isset($data['fullName'])) $user->setFullName($data['fullName']);
        if (isset($data['email'])) $user->setEmail($data['email']);
        if (isset($data['roles'])) $user->setRoles($data['roles']);
        if (isset($data['position'])) $user->setPosition(($data['position']));

        if (isset($data['password'])) {
            $hashedPassword = $hasher->hashPassword($user, $data['password']);
            $user->setPassword($hashedPassword);
        }

        // Actualizar proyectos
        if (isset($data['project_ids']) && is_array($data['project_ids'])) {
            foreach ($user->getProjects() as $proj) $user->removeProject($proj);
            foreach ($data['project_ids'] as $projectId) {
                $project = $this->projectRepository->find($projectId);
                if ($project) $user->addProject($project);
            }
        }

        // Actualizar tareas
        if (isset($data['task_ids']) && is_array($data['task_ids'])) {
            foreach ($user->getTasks() as $task) $user->removeTask($task);
            foreach ($data['task_ids'] as $taskId) {
                $task = $this->taskRepository->find($taskId);
                if ($task) $user->addTask($task);
            }
        }

        $errors = $validator->validate($user);
        if(count($errors) > 0){
            $err = [];
            foreach($errors as $e) $err[] = $e->getMessage();

            return $this->json([
                'success' => false, 
                'errors' => $err
            ], 400);
        }

        if (isset($data['task_ids']) && is_array($data['task_ids'])) {
            foreach ($data['task_ids'] as $taskId) {
                $task = $this->taskRepository->find($taskId);
                $actualProject = $task->getProject();
                $this->assignUserToProjectIfNotExists($user, $actualProject, $em);
            }
        }

        $em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Usuario actualizado con éxito.',
            'user' => $user
        ], 'json', ['groups' => 'user:read']);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/delete/{id}', name: 'user_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $userRepository = $this->userRepository;
        $em = $this->em;

        $user = $userRepository->find($id);

        if (!$user) {
            return $this->json([
                'success' => false,
                'message' => 'No existe el usuario con el id requerido.'
            ], 404);
        }

        $em->remove($user);
        $em->flush();

        $json = [
            'success' => true,
            'message' => 'Usuario eliminado'
        ];

        return new JsonResponse($json, 200);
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


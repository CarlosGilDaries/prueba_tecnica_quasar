<?php

namespace App\Controller\Api;

use App\Entity\Project;
use App\Entity\User;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/projects', name: 'api_projects_')]
class ProjectController extends AbstractController
{
    private $projectRepository;
    private $em;
    private $serializer;
    private $validator;

    public function __construct(ProjectRepository $projectRepository, EntityManagerInterface $em, SerializerInterface $serializer, ValidatorInterface $validator)
    {
        $this->projectRepository = $projectRepository;
        $this->em = $em;
        $this->serializer = $serializer;
        $this->validator = $validator;
    }

    #[Route('', name: 'project_index', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $repos = $this->projectRepository;
        $serializer = $this->serializer;

        $projects = $repos->findAll();

        if (!$projects) {
            return $this->json([
                'success' => false,
                'message' => 'No existe ningún proyecto actualmente.'
            ], 404);
        }

        $json = $serializer->serialize([
            'success' => true,
            'projects' => $projects
        ], 'json', ['groups' => ['project:read']]);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/{id}', name: 'project_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $repo = $this->projectRepository;
        $project = $repo->find($id);

        if (!$project) {
            return $this->json([
                'success' => false,
                'message' => 'No existe el proyecto con el id requerido.'
            ], 404);
        }

        $json = $this->serializer->serialize([
            'success' => true,
            'project' => $project
        ], 'json', ['groups'=>['project:read']]);

        return new JsonResponse($json, 200, [], true);
    }

    #[Route('/create', name: 'project_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $em = $this->em;
        $serializer = $this->serializer;
        $validator = $this->validator;

        $data = json_decode($request->getContent(), true);
        $project = new Project();
        $project->setName($data['name']);
        $project->setDescription($data['description']);
        if(!empty($data['startDate'])) $project->setStartDate(new \DateTime($data['startDate']));
        if(!empty($data['endDate'])) $project->setEndDate(new \DateTime($data['endDate']));

        // Asigna empleados (array de ids)
        if(!empty($data['employees']) && is_array($data['employees'])) {
            foreach($data['employees'] as $uid) {
                $user = $em->getRepository(User::class)->find($uid);
                if($user) {
                    $project->addEmployee($user);
                }
            }
        }

        $errors = $validator->validate($project);
        if(count($errors)>0){
            $err = [];
            foreach($errors as $e) $err[] = $e->getMessage();

            return $this->json([
                'success' => false,
                'errors' => $err
            ], 400);
        }

        $em->persist($project);
        $em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Proyecto creado con éxito',
            'project' => $project
        ], 'json', ['groups'=>['project:read']]);
        
        return new JsonResponse($json, 201, [], true);
    }

    #[Route('/edit/{id}', name: 'project_update', methods: ['PUT','PATCH'])]
    public function update(Request $request, int $id): JsonResponse
    {
        $repo = $this->projectRepository;
        $em = $this->em;
        $serializer = $this->serializer;
        $validator = $this->validator;

        $project = $repo->find($id);

        if (!$project) {
            return $this->json([
                'success' => false,
                'message' => 'No existe el proyecto con el id requerido.'
            ], 404);
        }

        $data = json_decode($request->getContent(), true);
        if(isset($data['name'])) $project->setName($data['name']);
        if(isset($data['description'])) $project->setDescription($data['description']);
        if(isset($data['startDate'])) $project->setStartDate(new \DateTime($data['startDate']));
        if(isset($data['endDate'])) $project->setEndDate(new \DateTime($data['endDate']));

        if(isset($data['employees']) && is_array($data['employees'])){
            foreach($project->getEmployees() as $e) $project->removeEmployee($e);
            foreach($data['employees'] as $uid){
                $user = $em->getRepository(User::class)->find($uid);
                if($user) {
                    $project->addEmployee($user);
                }
            }
        }

        $errors = $validator->validate($project);
        if(count($errors)>0){
            $err = [];
            foreach($errors as $e) $err[] = $e->getMessage();

            return $this->json([
                'success' => false,
                'errors'=>$err
            ], 400);
        }

        $this->em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Proyecto actualizado con éxito',
            'project' => $project
        ], 'json', ['groups'=>['project:read']]);

        return new JsonResponse($json, 201, [], true);
    }

    #[Route('/delete/{id}', name: 'project_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $repo = $this->projectRepository;
        $em = $this->em;

        $project = $repo->find($id);

        if (!$project) {
            return $this->json([
                'success' => false,
                'message' => 'No existe el proyecto con el id requerido.'
            ], 404);
        }

        $em->remove($project);
        $em->flush();

        return $this->json([
            'success' => true,
            'message' => 'Proyecto eliminado con éxito.'
        ]);
    }
}


<?php

namespace App\Controller\Api;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api', name: 'api_')]
class AuthController extends AbstractController
{
    #[Route('/register', name: 'register', methods: ['POST'])]
    public function register(Request $request, UserPasswordHasherInterface $passwordHasher, EntityManagerInterface $em, ValidatorInterface $validator, SerializerInterface $serializer): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $user = new User();
        $user->setEmail($data['email']);
        $user->setFullName($data['fullName']);
        $user->setPosition($data['position']);
        $user->setRoles(['ROLE_EMPLOYEE']);
        $plain = $data['password'];

        $errors = $validator->validate($user);

        if (count($errors) > 0) {
            $err = [];
            foreach($errors as $e) { 
                $err[] = $e->getMessage(); 
            }

            return $this->json([
                'success' => false,
                'errors' => $err
            ], 400);
        }

        $hashed = $passwordHasher->hashPassword($user, $plain);
        $user->setPassword($hashed);

        $em->persist($user);
        $em->flush();

        $json = $serializer->serialize([
            'success' => true,
            'message' => 'Usuario creado con éxito',
            'user' => $user
        ], 'json', ['groups' => ['user:read']]);

        return new JsonResponse($json, 201, [], true);
    }

    #[Route('/login', name: 'login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        // El proceso real de autenticación lo maneja LexikJWTAuthenticationBundle.
        // Si llega aquí significa que el firewall json_login ya validó las credenciales.
        $user = $this->getUser();

        return $this->json([
            'message' => 'Login successful',
            'user' => $user ? $user->getUserIdentifier() : null,
        ]);
    }
}


<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class RegistrationController extends AbstractController
{
    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        ValidatorInterface $validator,
    ): Response {
        // Redirect already-authenticated users
        if ($this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        if ($request->isMethod('POST')) {
            // Validate CSRF token
            $token = $request->request->get('_csrf_token');
            if (!$this->isCsrfTokenValid('register', $token)) {
                $this->addFlash('error', 'Invalid CSRF token.');

                return $this->redirectToRoute('app_register');
            }

            $user = new User();
            $user->setEmail((string) $request->request->get('email', ''));
            $user->setFirstName((string) $request->request->get('first_name', ''));
            $user->setLastName((string) $request->request->get('last_name', ''));

            // Validate entity constraints
            $errors = $validator->validate($user);
            if (\count($errors) > 0) {
                return $this->render('registration/register.html.twig', [
                    'errors' => $errors,
                ]);
            }

            $plainPassword = (string) $request->request->get('password', '');
            if (\strlen($plainPassword) < 8) {
                $this->addFlash('error', 'Password must be at least 8 characters.');

                return $this->render('registration/register.html.twig');
            }

            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword),
            );

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Account created! Please log in.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig');
    }
}

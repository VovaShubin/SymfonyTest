<?php

namespace App\Controller;

use App\Dto\FeedbackRequest;
use App\Dto\RegisterRequest;
use App\Entity\FeedbackMessage;
use App\Entity\RegisteredUser;
use App\Repository\FeedbackMessageRepository;
use App\Repository\RegisteredUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class FormsController extends AbstractController
{
    #[Route('/forms', name: 'forms_page', methods: ['GET'])]
    public function index(
        Request $request,
        RegisteredUserRepository $users,
        FeedbackMessageRepository $feedback
    ): Response {
        $session = $request->getSession();
        $registeredUserId = $session->get('registered_user_id');

        return $this->render('forms/index.html.twig', [
            'registeredUserId' => $registeredUserId,
            'users' => $users->findLatest(10),
            'feedback' => $feedback->findLatest(10),
        ]);
    }

    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function register(
        Request $request,
        CsrfTokenManagerInterface $csrf,
        ValidatorInterface $validator,
        RegisteredUserRepository $users,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $passwordHasher
    ): JsonResponse {
        if (!$csrf->isTokenValid(new CsrfToken('register', (string) $request->request->get('_token')))) {
            return $this->json(['ok' => false, 'message' => 'CSRF token is invalid'], 419);
        }

        $dto = new RegisterRequest();
        $dto->name = trim((string) $request->request->get('name', ''));
        $dto->email = strtolower(trim((string) $request->request->get('email', '')));
        $dto->phone = trim((string) $request->request->get('phone', ''));
        $dto->password = (string) $request->request->get('password', '');
        $dto->passwordRepeat = (string) $request->request->get('passwordRepeat', '');

        $errors = $this->violationsToFieldErrors($validator->validate($dto));

        if (!isset($errors['email']) && $dto->email !== '' && $users->findOneBy(['email' => $dto->email]) !== null) {
            $errors['email'][] = 'Этот email уже зарегистрирован';
        }

        if ($errors !== []) {
            return $this->json(['ok' => false, 'errors' => $errors], 422);
        }

        $user = (new RegisteredUser())
            ->setName($dto->name)
            ->setEmail($dto->email)
            ->setPhone($dto->phone);

        $user->setPassword($passwordHasher->hashPassword($user, $dto->password));

        $em->persist($user);
        $em->flush();

        $request->getSession()->set('registered_user_id', $user->getId());

        return $this->json([
            'ok' => true,
            'user' => [
                'id' => $user->getId(),
                'name' => $user->getName(),
                'email' => $user->getEmail(),
                'phone' => $user->getPhone(),
            ],
        ]);
    }

    #[Route('/api/feedback', name: 'api_feedback', methods: ['POST'])]
    public function feedback(
        Request $request,
        CsrfTokenManagerInterface $csrf,
        ValidatorInterface $validator,
        RegisteredUserRepository $users,
        EntityManagerInterface $em
    ): JsonResponse {
        if (!$csrf->isTokenValid(new CsrfToken('feedback', (string) $request->request->get('_token')))) {
            return $this->json(['ok' => false, 'message' => 'CSRF token is invalid'], 419);
        }

        $dto = new FeedbackRequest();
        $dto->email = strtolower(trim((string) $request->request->get('email', '')));
        $dto->message = trim((string) $request->request->get('message', ''));

        $errors = $this->violationsToFieldErrors($validator->validate($dto));

        if ($errors !== []) {
            return $this->json(['ok' => false, 'errors' => $errors], 422);
        }

        $feedback = (new FeedbackMessage())
            ->setEmail($dto->email)
            ->setMessage($dto->message);

        // Business rule:
        // bind feedback to user ONLY by entered email (no session usage).
        $user = $users->findOneBy(['email' => $dto->email]);
        if ($user) {
            $feedback->setUser($user);
        }

        $em->persist($feedback);
        $em->flush();

        $author = $feedback->getUser()?->getName() ?? $feedback->getEmail();

        return $this->json([
            'ok' => true,
            'feedback' => [
                'id' => $feedback->getId(),
                'author' => $author,
                'message' => $feedback->getMessage(),
                'createdAt' => $feedback->getCreatedAt()->format('Y-m-d H:i:s'),
            ],
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function violationsToFieldErrors(\Traversable $violations): array
    {
        $errors = [];
        foreach ($violations as $violation) {
            $field = $violation->getPropertyPath() ?: 'form';
            $errors[$field][] = $violation->getMessage();
        }

        return $errors;
    }
}


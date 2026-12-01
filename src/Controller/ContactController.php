<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\User;
use App\Form\ContactType;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class ContactController extends AbstractController
{
    #[Route('/contact', name: 'app_contact', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        MailerInterface $mailer,
        LoggerInterface $logger,
        #[Autowire('%env(MAILER_FROM)%')] string $fromAddress
    ): Response {
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            $recipient = $data['recipient'];

            $isAdministrator = $recipient instanceof User
                && (
                    in_array('ROLE_ADMIN', $recipient->getRoles(), true)
                    || in_array('ROLE_SUPER_ADMIN', $recipient->getRoles(), true)
                );

            if (!$isAdministrator || $recipient->isDisabled()) {
                $this->addFlash('error', 'Cet administrateur n’est plus disponible.');
            } else {
                $email = (new Email())
                    ->from(new Address($fromAddress, 'CyberAcademy'))
                    ->to($recipient->getEmail())
                    ->replyTo($data['email'])
                    ->subject('CyberAcademy - ' . $data['subject'])
                    ->text(sprintf(
                        "Nouveau message de contact\n\nNom : %s\nEmail : %s\nSujet : %s\n\nMessage :\n%s",
                        $data['name'],
                        $data['email'],
                        $data['subject'],
                        $data['message']
                    ));

                try {
                    $mailer->send($email);

                    $this->addFlash('success', 'Votre message a bien été envoyé.');

                    return $this->redirectToRoute('app_contact');
                } catch (TransportExceptionInterface $exception) {
                    $logger->error('Échec de l’envoi du formulaire de contact.', [
                        'exception' => $exception,
                    ]);

                    $this->addFlash('error', 'Impossible d’envoyer le message actuellement.');
                }
            }
        }

        return $this->render('contact/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}

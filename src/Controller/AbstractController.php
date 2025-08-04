<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController as SymfonyAbstractController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base controller class with common functionality.
 * 
 * This controller extends Symfony's AbstractController and adds additional
 * helper methods for rendering templates with common variables.
 */
class AbstractController extends SymfonyAbstractController
{
    /**
     * Render a template with common variables.
     * 
     * @param string $view The view name
     * @param array $parameters Parameters to pass to the view
     * @param Response|null $response A response instance
     * @return Response The rendered response
     */
    protected function renderWithCommon(string $view, array $parameters = [], Response $response = null): Response
    {
        // Add common parameters for all templates
        $commonParameters = [
            'app_name' => 'Content Library',
            'current_year' => date('Y'),
            'current_route' => $this->container->get('request_stack')->getCurrentRequest()->attributes->get('_route'),
        ];
        
        // Merge common parameters with specific parameters
        $mergedParameters = array_merge($commonParameters, $parameters);
        
        return $this->render($view, $mergedParameters, $response);
    }
    
    /**
     * Add a flash message.
     * 
     * @param string $type The type of the message (success, error, warning, info)
     * @param string $message The message
     */
    protected function addFlashMessage(string $type, string $message): void
    {
        $this->addFlash($type, $message);
    }
    
    /**
     * Add a success flash message.
     * 
     * @param string $message The message
     */
    protected function addSuccessMessage(string $message): void
    {
        $this->addFlashMessage('success', $message);
    }
    
    /**
     * Add an error flash message.
     * 
     * @param string $message The message
     */
    protected function addErrorMessage(string $message): void
    {
        $this->addFlashMessage('error', $message);
    }
    
    /**
     * Add a warning flash message.
     * 
     * @param string $message The message
     */
    protected function addWarningMessage(string $message): void
    {
        $this->addFlashMessage('warning', $message);
    }
    
    /**
     * Add an info flash message.
     * 
     * @param string $message The message
     */
    protected function addInfoMessage(string $message): void
    {
        $this->addFlashMessage('info', $message);
    }
}
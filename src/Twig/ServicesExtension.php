<?php
namespace App\Twig;

use App\Service\ServiceManager;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class ServicesExtension extends AbstractExtension
{
    private ServiceManager $serviceManager;

    public function __construct(ServiceManager $serviceManager)
    {
        $this->serviceManager = $serviceManager;
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('service_pages', [$this, 'getServices']),
        ];
    }

    public function getServices(): array
    {
        return $this->serviceManager->getServices();
    }
}

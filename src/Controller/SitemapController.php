<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpKernel\Attribute\Cache;

#[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
#[Cache(public: true, maxage: 600, smaxage: 600)]
final class SitemapController extends AbstractController
{
    public function __invoke(): Response
    {
        $locales = ['fr', 'en'];
        $urls = [];
        foreach ($locales as $locale) {
            $urls[] = $this->generateUrl('app_home', ['_locale' => $locale], 0);
            $urls[] = $this->generateUrl('app_gallery', ['_locale' => $locale], 0);
        }
        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $url) {
            $xml .= '<url><loc>' . htmlspecialchars($url, ENT_XML1) . '</loc></url>';
        }
        $xml .= '</urlset>';
        return new Response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}

<?php
/**
 * Controlador das rotas públicas Server-Side Rendered (SSR) e SEO.
 */

class PublicController
{
    private CatalogRepository $repo;
    private array $config;

    public function __construct(CatalogRepository $repo, array $config)
    {
        $this->repo = $repo;
        $this->config = $config;
    }

    public function renderHome(): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $featured = $this->resolveFeaturedProduct($data);
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'       => 'ETK Equipamentos — Catálogo Profissional de Cozinhas & Refrigeração',
            'description' => 'Catálogo profissional da ETK Equipamentos: fritadeiras abertas com filtragem integrada, máquinas de gelo em aço inox 304, lava-louças, fornos combinados e refrigeração comercial.',
            'canonical'   => $baseUrl . '/',
            'ogImage'     => $featured['imageUrl'] ?? ($data['logoUrl'] ?? ''),
            'productJsonLd' => $featured ? $this->buildProductJsonLd($featured, $baseUrl) : null,
        ];

        $this->renderView('home', [
            'data'     => $data,
            'featured' => $featured,
            'seo'      => $seo,
            'viewName' => 'home',
        ]);
    }

    public function renderCategory(string $slug): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $category = null;
        foreach ($data['categories'] as $cat) {
            if ($cat['slug'] === $slug || $cat['id'] === $slug) {
                $category = $cat;
                break;
            }
        }

        if (!$category) {
            $this->renderNotFound($data, 'Categoria não encontrada');
            return;
        }

        $items = array_values(array_filter($data['products'], fn($p) => $p['categoryId'] === $category['id']));
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'       => $category['name'] . ' | ETK Equipamentos',
            'description' => $category['description'] ?: ('Conheça a linha profissional de ' . $category['name'] . ' da ETK Equipamentos.'),
            'canonical'   => $baseUrl . '/categorias/' . $category['slug'],
            'ogImage'     => $items[0]['imageUrl'] ?? ($data['logoUrl'] ?? ''),
            'productJsonLd' => null,
        ];

        $this->renderView('category', [
            'data'     => $data,
            'category' => $category,
            'items'    => $items,
            'seo'      => $seo,
            'viewName' => 'category',
        ]);
    }

    public function renderProduct(string $slug): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $product = null;
        foreach ($data['products'] as $p) {
            if ($p['slug'] === $slug || $p['id'] === $slug) {
                $product = $p;
                break;
            }
        }

        if (!$product) {
            $this->renderNotFound($data, 'Equipamento não encontrado');
            return;
        }

        $category = null;
        foreach ($data['categories'] as $c) {
            if ($c['id'] === $product['categoryId']) {
                $category = $c;
                break;
            }
        }

        $related = array_values(array_filter(
            $data['products'],
            fn($p) => $p['categoryId'] === $product['categoryId'] && $p['id'] !== $product['id']
        ));
        $related = array_slice($related, 0, 4);

        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'         => $product['name'] . ' (' . $product['code'] . ') | ETK Equipamentos',
            'description'   => $product['shortDescription'] ?: $product['name'],
            'canonical'     => $baseUrl . '/produtos/' . $product['slug'],
            'ogImage'       => $product['imageUrl'] ?: ($data['logoUrl'] ?? ''),
            'productJsonLd' => $this->buildProductJsonLd($product, $baseUrl),
        ];

        $this->renderView('product', [
            'data'     => $data,
            'product'  => $product,
            'category' => $category,
            'related'  => $related,
            'seo'      => $seo,
            'viewName' => 'product',
        ]);
    }

    public function renderPieces(): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'       => 'Solicitação de Peças | ETK Equipamentos',
            'description' => 'Solicite peças de reposição originais vinculadas ao seu equipamento ETK Equipamentos.',
            'canonical'   => $baseUrl . '/pecas',
            'ogImage'     => $data['logoUrl'] ?? '',
            'productJsonLd' => null,
        ];

        $this->renderView('pieces', [
            'data'     => $data,
            'seo'      => $seo,
            'viewName' => 'pieces',
        ]);
    }

    public function renderSupport(): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'       => 'Assistência Técnica | ETK Equipamentos',
            'description' => 'Canais de suporte técnico, manutenção preventiva e atendimento especializado ETK Equipamentos.',
            'canonical'   => $baseUrl . '/assistencia-tecnica',
            'ogImage'     => $data['logoUrl'] ?? '',
            'productJsonLd' => null,
        ];

        $this->renderView('support', [
            'data'     => $data,
            'seo'      => $seo,
            'viewName' => 'support',
        ]);
    }

    public function renderContact(): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'       => 'Fale Conosco | ETK Equipamentos',
            'description' => 'Entre em contato com a equipe comercial da ETK Equipamentos via WhatsApp, telefone ou e-mail.',
            'canonical'   => $baseUrl . '/contato',
            'ogImage'     => $data['logoUrl'] ?? '',
            'productJsonLd' => null,
        ];

        $this->renderView('contact', [
            'data'     => $data,
            'seo'      => $seo,
            'viewName' => 'contact',
        ]);
    }

    public function renderRepresentatives(): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $representatives = $this->repo->listRepresentatives(true);
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $seo = [
            'title'       => 'Representantes | ETK Equipamentos',
            'description' => 'Encontre representantes comerciais autorizados da ETK Equipamentos por região ou candidate-se para representar nossa linha.',
            'canonical'   => $baseUrl . '/representantes',
            'ogImage'     => $data['logoUrl'] ?? '',
            'productJsonLd' => null,
        ];

        $this->renderView('representatives', [
            'data'            => $data,
            'representatives' => $representatives,
            'seo'             => $seo,
            'viewName'        => 'representatives',
        ]);
    }

    public function apiApplyRepresentative(): void
    {
        $body = Security::readJsonBody();
        $res = $this->repo->submitRepresentativeApplication($body);
        if (!$res['ok']) {
            Security::jsonResponse(['ok' => false, 'error' => $res['error'] ?? 'Não foi possível enviar sua candidatura.'], (int) ($res['status'] ?? 422));
        }
        Security::jsonResponse(['ok' => true, 'id' => $res['id']]);
    }

    public function searchApi(): void
    {
        $q = (string) ($_GET['q'] ?? '');
        $res = $this->repo->searchActiveCatalog($q);
        Security::jsonResponse(['ok' => true, 'categories' => $res['categories'], 'products' => $res['products']]);
    }

    public function renderSitemapXml(): void
    {
        $data = $this->repo->getFullCatalogState(false);
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        header('Content-Type: application/xml; charset=utf-8');
        echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";

        $staticPaths = ['/', '/pecas', '/assistencia-tecnica', '/representantes', '/contato'];
        foreach ($staticPaths as $path) {
            echo "  <url><loc>" . Security::e($baseUrl . $path) . "</loc></url>\n";
        }
        foreach ($data['categories'] as $cat) {
            echo "  <url><loc>" . Security::e($baseUrl . '/categorias/' . $cat['slug']) . "</loc></url>\n";
        }
        foreach ($data['products'] as $prod) {
            echo "  <url><loc>" . Security::e($baseUrl . '/produtos/' . $prod['slug']) . "</loc></url>\n";
        }

        echo "</urlset>";
        exit;
    }

    public function renderRobotsTxt(): void
    {
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /api/\n";
        echo "Sitemap: {$baseUrl}/sitemap.xml\n";
        exit;
    }

    public function renderNotFound(?array $data = null, string $message = 'Página não encontrada'): void
    {
        http_response_code(404);
        if ($data === null) {
            $data = $this->repo->getFullCatalogState(false);
        }
        $baseUrl = rtrim((string) ($this->config['app_url'] ?? 'https://www.etkequipamentos.com.br'), '/');

        $this->renderView('not-found', [
            'data'     => $data,
            'message'  => $message,
            'seo'      => [
                'title'       => $message . ' | ETK Equipamentos',
                'description' => 'ETK Equipamentos — Catálogo profissional.',
                'canonical'   => $baseUrl . '/',
                'ogImage'     => $data['logoUrl'] ?? '',
                'productJsonLd' => null,
            ],
            'viewName' => '404',
        ]);
    }

    public static function buildWhatsAppUrl(string $whatsappNumber, string $message): string
    {
        $digits = preg_replace('/\D+/', '', $whatsappNumber);
        if ($digits === '') {
            $digits = '5511999999999';
        }
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    private function resolveFeaturedProduct(array $data): ?array
    {
        $featuredId = $data['featuredProductId'] ?? '';
        foreach ($data['products'] as $p) {
            if ($p['id'] === $featuredId) {
                return $p;
            }
        }
        return $data['products'][0] ?? null;
    }

    private function buildProductJsonLd(array $product, string $baseUrl): array
    {
        return [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $product['name'],
            'sku'         => $product['code'],
            'image'       => $product['imageUrl'],
            'description' => $product['shortDescription'],
            'url'         => $baseUrl . '/produtos/' . $product['slug'],
            'brand'       => [
                '@type' => 'Brand',
                'name'  => 'ETK Equipamentos',
            ],
        ];
    }

    private function renderView(string $template, array $vars): void
    {
        extract($vars, EXTR_SKIP);
        $viewFile = ETK_APP_ROOT . '/views/' . $template . '.php';
        ob_start();
        require $viewFile;
        $contentHtml = (string) ob_get_clean();

        require ETK_APP_ROOT . '/views/layout.php';
    }
}

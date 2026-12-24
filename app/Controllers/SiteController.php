<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Company;
use App\Models\TeamMember;

final class SiteController extends Controller
{
    private Company $companyModel;
    private TeamMember $teamModel;

    public function __construct()
    {
        $this->companyModel = new Company();
        $this->teamModel = new TeamMember();
    }

    public function home(): void
    {
        // Carregar apenas os dados institucionais publicados.
        $company = $this->companyModel->getPublicInfo();

        // Carregar equipa publicada associada à instituição.
        $team = $company
            ? $this->teamModel->getPublished((int) $company['id'])
            : [];

        $this->view('site/home', [
            'title'     => $company['name'] ?? 'Início',
            'bodyClass' => 'index-page',
            'company'   => $company,
            'team'      => $team,
        ], 'public');
    }

    public function sobre(): void
    {
        $company = $this->companyModel->getPublicInfo();

        $team = $company
            ? $this->teamModel->getPublished((int) $company['id'])
            : [];

        $this->view('site/sobre', [
            'title'   => 'Sobre Nós',
            'company' => $company,
            'team'    => $team,
        ], 'public');
    }
}

<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\TeamMember;

final class InstitutionalController extends Controller
{
    private Company $companyModel;
    private TeamMember $teamModel;
    private ActivityLog $activityLog;

    public function __construct()
    {
        $this->companyModel = new Company();
        $this->teamModel = new TeamMember();
        $this->activityLog = new ActivityLog();
    }

    public function show(): void
    {
        $company = $this->companyModel->getPublicInfo();
        $this->view('institucional/show', ['company' => $company, 'team' => $company ? $this->teamModel->getPublished((int)$company['id']) : []], null);
    }

    public function index(): void
    {
        $this->authorize('institutional.consultar');
        $company = $this->companyModel->getInstitutionalInfo();
        $this->view('admin/institucional/index', ['company'=>$company, 'history'=>$company ? $this->activityLog->getByEntity('company',(int)$company['id']) : []]);
    }

    public function edit(): void
    {
        $this->authorize('institutional.editar');
        $this->view('admin/institucional/form', ['company'=>$this->companyModel->getInstitutionalInfo(), 'errors'=>\App\Core\Session::flashed('errors', []), 'old'=>\App\Core\Session::flashed('old', [])]);
    }

    public function update(): void
    {
        $this->authorize('institutional.editar');
        $input = $this->only(['name','email','phone','presentation','history','mission','vision','values_text','differentiators','status','publish']);
        $input['publish'] = isset($_POST['publish']) ? '1' : '';
        $errors=[];
        if (trim((string)$input['name'])==='') $errors['name']='O nome da empresa é obrigatório.';
        if ($input['email'] && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) $errors['email']='Indique um email válido.';
        if (!in_array($input['status'], ['rascunho','ativo','inativo'], true)) $errors['status']='Estado inválido.';
        if ($errors) $this->withErrors('/admin/institutional/edit',$errors,$input);
        $input['updated_by']=Auth::id();
        $existing=$this->companyModel->getInstitutionalInfo();
        if ($existing) { $id=(int)$existing['id']; $this->companyModel->update($id,$input); $action='institutional.updated'; }
        else { $id=$this->companyModel->create($input); $action='institutional.created'; }
        $this->activityLog->record(Auth::id(),$action,'company',$id,['status'=>$input['status']]);
        $this->redirect('/admin/institutional','success','Informações institucionais guardadas com sucesso.');
    }

    public function publish(): void { $this->authorize('institutional.publicar'); $id=(int)($_POST['id']??0); if(!$id || !$this->companyModel->publish($id,Auth::id())) abort(404); $this->activityLog->record(Auth::id(),'institutional.published','company',$id); $this->redirect('/admin/institutional','success','Conteúdo institucional publicado.'); }
    public function unpublish(): void { $this->authorize('institutional.publicar'); $id=(int)($_POST['id']??0); if(!$id || !$this->companyModel->unpublish($id,Auth::id())) abort(404); $this->activityLog->record(Auth::id(),'institutional.unpublished','company',$id); $this->redirect('/admin/institutional','warning','Conteúdo institucional ocultado da área pública.'); }
}

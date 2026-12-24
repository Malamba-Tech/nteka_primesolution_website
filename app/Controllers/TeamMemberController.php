<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ActivityLog;
use App\Models\TeamMember;

final class TeamMemberController extends Controller
{
    private TeamMember $teamModel;
    private ActivityLog $activityLog;
    public function __construct(){ 
        $this->teamModel=new TeamMember(); 
        $this->activityLog=new ActivityLog(); 
    }
    public function index(): void { 
        $this->authorize('team.consultar'); 
        $filters=['status'=>$_GET['status']??'','search'=>trim((string)($_GET['search']??''))]; 
        $this->view('admin/team/index',['members'=>$this->teamModel->all($filters),'filters'=>$filters]); 
    }
    public function create(): void { $this->authorize('team.criar'); $this->view('admin/team/form',['member'=>null,'errors'=>[],'old'=>[]]); }
    public function store(): void { $this->authorize('team.criar'); $input=$this->payload(); $errors=$this->validateMember($input); if($errors)$this->withErrors('/admin/team/create',$errors,$input); $id=$this->teamModel->create($input); $this->activityLog->record(Auth::id(),'team.created','team_members',$id); $this->redirect('/admin/team','success','Membro registado com sucesso.'); }
    public function edit(int $id): void { $this->authorize('team.editar'); $member=$this->teamModel->find($id); if(!$member)abort(404); $this->view('admin/team/form',['member'=>$member,'errors'=>\App\Core\Session::flashed('errors',[]),'old'=>\App\Core\Session::flashed('old',[])]); }
    public function update(int $id): void { $this->authorize('team.editar'); if(!$this->teamModel->find($id))abort(404); $input=$this->payload(); $errors=$this->validateMember($input); if($errors)$this->withErrors("/admin/team/{$id}/edit",$errors,$input); $this->teamModel->update($id,$input); $this->activityLog->record(Auth::id(),'team.updated','team_members',$id); $this->redirect('/admin/team','success','Membro atualizado com sucesso.'); }
    public function changeStatus(int $id): void { $this->authorize('team.activar'); $status=(string)($_POST['status']??''); if(!in_array($status,['ativo','inativo'],true))abort(400); if(!$this->teamModel->setStatus($id,$status))abort(404); $this->activityLog->record(Auth::id(),'team.status_changed','team_members',$id,['status'=>$status]); $this->redirect('/admin/team','success','Estado do membro atualizado.'); }
    public function reorder(): void { $this->authorize('team.editar'); $ids=$_POST['ordered_ids']??[]; if(!is_array($ids))abort(400); $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($v)=>$v>0))); if(!$this->teamModel->reorder($ids))$this->redirect('/admin/team','warning','Nenhuma alteração de ordenação foi aplicada.'); $this->redirect('/admin/team','success','Ordenação atualizada.'); }
    private function payload(): array { $data = $this->only(['name','position','biography','photo','display_order','status','media_id']); return $data; }
    private function validateMember(array $d): array { $e=[]; if(trim((string)$d['name'])==='')$e['name']='O nome é obrigatório.'; if(trim((string)$d['position'])==='')$e['position']='A função/cargo é obrigatória.'; if(!in_array($d['status'],['ativo','inativo'],true))$e['status']='Estado inválido.'; if($d['photo']!=='' && !filter_var($d['photo'],FILTER_VALIDATE_URL) && !str_starts_with($d['photo'],'/'))$e['photo']='Indique um URL válido ou caminho local.'; if(!is_numeric($d['display_order']) || (int)$d['display_order']<0)$e['display_order']='A ordem deve ser um número igual ou superior a zero.'; return $e; }
}

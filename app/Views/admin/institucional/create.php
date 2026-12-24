<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="h4 mb-0 fw-bold text-dark">Cadastrar Informações Institucionais</h2>
        <a href="./dashboard.php?requisicao_view=ver_informacao" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Voltar à Lista
        </a>
    </div>

    <div class="container bg-light card shadow border-primary border-2">
        <div class="card-body p-4">
            <form action="./api/action.php?action=cadastrar_about" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="cadastrar_about">

                <div class="row g-3">
                    <!-- Nome da Empresa -->
                    <div class="col-md-8">
                        <label for="company_name" class="form-label fw-bold">Nome da Empresa <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="company_name" name="company_name" placeholder="Ex: Oracle corportion" required>
                    </div>

                    <!-- Estado / Status -->
                    <div class="col-md-4">
                        <label for="estado" class="form-label fw-bold">Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="estado" name="estado" required>
                            <option value="ativo" selected>Ativo</option>
                            <option value="inativo">Inativo</option>
                        </select>
                    </div>

                    <!-- Descrição Curta -->
                    <div class="col-12">
                        <label for="short_description" class="form-label fw-bold">Descrição Curta <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="short_description" name="short_description" maxlength="255" placeholder="Resumo institucional para exibições rápidas" required>
                    </div>

                    <!-- Descrição Completa (About Text) -->
                    <div class="col-12">
                        <label for="about_text" class="form-label fw-bold">História / Sobre a Empresa</label>
                        <textarea class="form-control" id="about_text" name="about_text" rows="5" placeholder="Escreva a descrição institucional completa..."></textarea>
                    </div>

                    <!-- Link do Vídeo -->
                    <div class="col-md-6">
                        <label for="video_link" class="form-label fw-bold">Link do Vídeo Institucional</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-youtube"></i></span>
                            <input type="url" class="form-control" id="video_link" name="video_link" placeholder="https://www.youtube.com/watch?v=...">
                        </div>
                    </div>

                    <!-- Imagem / Logo / Banner -->
                    <div class="col-md-6">
                        <label for="imagem" class="form-label fw-bold">Imagem Institucional</label>
                        <input type="file" class="form-control" id="imagem" name="imagem" accept="image/*">
                    </div>

                    <hr class="my-4 border-primary border-2">

                    <div class="col-md-4">
                        <label for="about_missao" class="form-label fw-bold">Missão</label>
                        <textarea class="form-control" id="about_missao" name="about-mission" rows="4" placeholder="Escreva a Missão institucional completa..."></textarea>
                    </div>
    
                    <div class="col-md-4">
                        <label for="about_valores" class="form-label fw-bold">Valores</label>
                        <textarea class="form-control" id="about_valores" name="about-valores" rows="4" placeholder="Escreva os Valores institucional completa..."></textarea>
                    </div>
    
                    <div class="col-md-4">
                        <label for="about_visao" class="form-label fw-bold">Visão</label>
                        <textarea class="form-control" id="about_visao" name="about-vision" rows="4" placeholder="Escreva a visão institucional completa..."></textarea>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">
                    <a href="./dashboard.php?requisicao_view=ver_informacao" class="btn btn-light border">Cancelar</a>
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-check-lg me-1"></i> Cadastrar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>